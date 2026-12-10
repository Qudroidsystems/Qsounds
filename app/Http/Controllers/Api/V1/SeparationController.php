<?php

namespace App\Http\Controllers\Api\V1;

use App\Jobs\SeparateStems;
use App\Models\JobProgress;
use App\Models\Separation;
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

    public function store(Request $request)
    {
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

    public function destroy(Request $request, Separation $separation)
    {
        $this->own($request, $separation);
        $separation->deleteFiles();
        $separation->delete();

        return $this->ok(null, 'Deleted.');
    }

    protected function own(Request $request, Separation $s): void
    {
        abort_unless((int) $s->user_id === (int) $request->user()->id, 404);
    }
}
