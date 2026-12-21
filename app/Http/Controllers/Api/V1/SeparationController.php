<?php

namespace App\Http\Controllers\Api\V1;

use App\Jobs\SeparateStems;
use App\Models\JobProgress;
use App\Models\Separation;
use App\Services\Audio\ServerAudio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Stem separation for the apps: upload a song, follow the progress, download the stems.
 * The heavy work runs in the queue (App\Jobs\SeparateStems).
 */
class SeparationController extends ApiController
{
    /** Songs per user waiting or being separated at once. */
    protected const MAX_ACTIVE = 2;

    public function index(Request $request)
    {
        $list = Separation::where('user_id', $request->user()->id)->latest()->paginate(30);

        return $this->paged($list, fn (Separation $s) => $s->toApi());
    }

    /**
     * Upload a song. Two ways, same answer:
     *  - multipart/form-data with `file`, `stems`, `title` (the usual way);
     *  - the raw audio as the body (Content-Type audio/* or application/octet-stream), with
     *    `stems` and `title` in the query string and the file name in X-Filename (or `filename`).
     *    Some hosts' firewalls refuse every multipart file upload; a raw body gets through.
     */
    public function store(Request $request, ServerAudio $audio)
    {
        // Refuse before reading the song: a host without Demucs would leave it queued forever.
        $status = $audio->status();
        if (!$status['separation']) {
            return $this->fail(
                ($status['reason'] ? $status['reason'] . ' ' : '') . 'Split the song on your device instead.',
                503,
                'separation_unavailable',
            );
        }

        $this->takeRawUpload($request);

        $data = $request->validate([
            'file'  => 'required|file|max:61440|mimes:mp3,wav,m4a,aac,flac,ogg,aif,aiff,mpga,mp4',
            'stems' => 'nullable|in:2,4,6',
            'title' => 'nullable|string|max:191',
        ], [
            'file.max'   => 'The song is too big (60 MB at most).',
            'file.mimes' => 'Send an audio file: MP3, WAV, M4A, FLAC or OGG.',
        ]);

        $user = $request->user();
        $active = Separation::where('user_id', $user->id)->whereIn('status', [Separation::QUEUED, Separation::RUNNING])->count();
        if ($active >= self::MAX_ACTIVE) {
            return $this->fail('Two songs are already being separated. Please wait for one to finish.', 429, 'too_many_separations');
        }

        $file = $request->file('file');
        $job = JobProgress::start($user->id, 'separation');
        $sep = Separation::create([
            'user_id'     => $user->id,
            'title'       => $data['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'source_path' => '',
            'stem_count'  => (int) ($data['stems'] ?? 4),
            'status'      => Separation::QUEUED,
            'job_id'      => $job->job_id,
        ]);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        $sep->update(['source_path' => $file->storeAs($sep->folder(), 'source.' . $ext, 'local')]);

        SeparateStems::dispatch($sep->id);

        return $this->ok($sep->fresh()->toApi(), 'Uploaded. Separating…', 201);
    }

    public function show(Request $request, Separation $separation)
    {
        $this->own($request, $separation);

        return $this->ok($separation->toApi());
    }

    /** Streams one stem file. */
    public function stem(Request $request, Separation $separation, string $name)
    {
        $this->own($request, $separation);
        $stem = collect($separation->stems ?? [])->firstWhere('name', $name);
        abort_unless($stem && Storage::disk('local')->exists($stem['path']), 404);

        return Storage::disk('local')->download($stem['path'], $separation->title . ' - ' . $name . '.' . ($stem['format'] ?? 'mp3'));
    }

    /**
     * A song split on the player's own computer, to keep its stems in the cloud.
     * Then PUT each stem to /separations/{id}/stems/{name} and POST /separations/{id}/finish.
     */
    public function storeFromDevice(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:191',
            'stems'       => 'nullable|in:2,4,6',
            'bpm'         => 'nullable|numeric|min:20|max:400',
            'key'         => 'nullable|string|max:20',
            'duration_ms' => 'nullable|integer|min:0|max:86400000',
            'chords'      => 'nullable|array|max:5000',
            'chords.*'    => 'array|size:3',
        ]);

        $user = $request->user();
        $kept = Separation::where('user_id', $user->id)->where('origin', Separation::ORIGIN_DEVICE)->count();
        $max = (int) config('qsounds.max_cloud_songs', 50);
        if ($kept >= $max) {
            return $this->fail("Your cloud holds {$max} songs at most. Delete one to make room.", 429, 'cloud_full');
        }

        $sep = Separation::create([
            'user_id'     => $user->id,
            'title'       => $data['title'],
            'source_path' => '',
            'stem_count'  => (int) ($data['stems'] ?? 4),
            'origin'      => Separation::ORIGIN_DEVICE,
            'status'      => Separation::UPLOADING,
            'bpm'         => $data['bpm'] ?? null,
            'song_key'    => $data['key'] ?? null,
            'duration_ms' => (int) ($data['duration_ms'] ?? 0),
            'chords'      => $this->cleanChords($data['chords'] ?? []),
            'stems'       => [],
        ]);

        return $this->ok($sep->toApi(), 'Ready for the stems.', 201);
    }

    /**
     * One stem of a device song: multipart `file` (+ optional `peaks` array), or the raw audio as the body
     * (+ optional X-Peaks header holding a JSON array). Sending a stem again replaces it.
     */
    public function uploadStem(Request $request, Separation $separation, string $name)
    {
        $this->own($request, $separation);
        if ($separation->origin !== Separation::ORIGIN_DEVICE) {
            return $this->fail('Stems of this song are made on the server.', 409, 'not_a_device_song');
        }
        $name = collect(Separation::STEM_NAMES)->first(fn ($n) => strcasecmp($n, $name) === 0);
        if (!$name) {
            return $this->fail('Unknown stem. Use one of: ' . implode(', ', Separation::STEM_NAMES) . '.', 422, 'unknown_stem');
        }

        $this->takeRawUpload($request, 'stem.mp3');
        if (!$request->has('peaks') && $request->hasHeader('X-Peaks')) {
            $request->merge(['peaks' => json_decode((string) $request->header('X-Peaks'), true)]);
        }
        $request->validate([
            'file'    => 'required|file|max:61440|mimes:mp3,wav,m4a,aac,flac,ogg,mpga,mp4',
            'peaks'   => 'nullable|array|max:2000',
            'peaks.*' => 'numeric|min:0|max:1',
        ], [
            'file.max'   => 'The stem is too big (60 MB at most).',
            'file.mimes' => 'Send an audio file: MP3, WAV, M4A, FLAC or OGG.',
        ]);

        $file = $request->file('file');
        $format = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        if ($format === 'mpga') $format = 'mp3';
        $stems = collect($separation->stems ?? [])->reject(fn ($s) => $s['name'] === $name);
        $existing = collect($separation->stems ?? [])->firstWhere('name', $name);
        if ($existing) Storage::disk('local')->delete($existing['path']);

        $path = $file->storeAs($separation->folder(), strtolower($name) . '.' . $format, 'local');
        $stems->push([
            'name'   => $name,
            'path'   => $path,
            'format' => $format,
            'peaks'  => array_map(fn ($v) => round((float) $v, 3), $request->input('peaks', [])),
        ]);
        $separation->update(['stems' => $stems->values()->all()]);

        return $this->ok($separation->fresh()->toApi(), "{$name} saved.");
    }

    /** All stems of a device song are uploaded: the song is ready on every device. */
    public function finish(Request $request, Separation $separation)
    {
        $this->own($request, $separation);
        if ($separation->origin !== Separation::ORIGIN_DEVICE) {
            return $this->fail('Only a song split on a device is finished this way.', 409, 'not_a_device_song');
        }
        if (empty($separation->stems)) {
            return $this->fail('Upload at least one stem first.', 422, 'no_stems');
        }
        $separation->update(['status' => Separation::DONE, 'error' => null]);

        return $this->ok($separation->fresh()->toApi(), 'Saved to your cloud.');
    }

    public function destroy(Request $request, Separation $separation)
    {
        $this->own($request, $separation);
        $separation->deleteFiles();
        $separation->delete();

        return $this->ok(null, 'Deleted.');
    }

    /** A raw audio body becomes the request's `file`, so validation and storage stay the same. */
    protected function takeRawUpload(Request $request, string $defaultName = 'song.mp3'): void
    {
        if ($request->files->has('file')) return; // not hasFile(): that caches the file list before we add ours
        $type = strtolower((string) $request->header('Content-Type'));
        if (!str_starts_with($type, 'audio/') && !str_starts_with($type, 'video/mp4') && !str_starts_with($type, 'application/octet-stream')) return;

        $tmp = tempnam(sys_get_temp_dir(), 'qs-upload-');
        $in = fopen('php://input', 'rb');
        $out = fopen($tmp, 'wb');
        $bytes = ($in && $out) ? stream_copy_to_stream($in, $out) : 0;
        if ($in) fclose($in);
        if ($out) fclose($out);
        if (!$bytes) {
            // php://input is empty in some test and server setups: fall back to the body Laravel kept.
            $bytes = (int) file_put_contents($tmp, $request->getContent());
        }
        if (!$bytes) {
            @unlink($tmp);
            return; // validation then answers "file is required"
        }

        app()->terminating(fn () => @unlink($tmp));

        // X-Filename may be percent-encoded (headers are ASCII only).
        $name = basename(rawurldecode((string) ($request->header('X-Filename') ?: $request->query('filename') ?: $defaultName)));
        $request->files->set('file', new \Illuminate\Http\UploadedFile($tmp, $name, null, null, true));
    }

    /** Chords as [start seconds, end seconds, name]. */
    protected function cleanChords(array $chords): array
    {
        return array_values(array_map(fn ($c) => [
            round((float) ($c[0] ?? 0), 3),
            round((float) ($c[1] ?? 0), 3),
            mb_substr((string) ($c[2] ?? ''), 0, 16),
        ], $chords));
    }

    protected function own(Request $request, Separation $s): void
    {
        abort_unless((int) $s->user_id === (int) $request->user()->id, 404);
    }
}
