<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Pattern;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Two-way sync of the user's patterns with the apps (offline first).
 *
 * The app sends what changed on the device since its last sync and the server time it got last
 * time ("since"); the server stores the changes and answers with everything that changed on the
 * server since then (edits from the user's other devices). When both sides changed the same
 * pattern, the newer edit (by the time it was made on the device) wins.
 */
class SyncController extends ApiController
{
    public function patterns(Request $request)
    {
        $data = $request->validate([
            'since'                => 'nullable|date',
            'changes'              => 'array|max:500',
            'changes.*.id'         => 'required|uuid',
            'changes.*.name'       => 'required|string|max:120',
            'changes.*.data'       => 'required|array',
            'changes.*.deleted'    => 'boolean',
            'changes.*.updated_at' => 'required|date',
        ]);

        $user = $request->user();
        $serverTime = now();
        $accepted = [];
        $rejected = [];

        DB::transaction(function () use ($data, $user, &$accepted, &$rejected) {
            foreach ($data['changes'] ?? [] as $c) {
                $id = Str::lower($c['id']);
                $at = Carbon::parse($c['updated_at']);
                $existing = Pattern::find($id);

                if ($existing && (int) $existing->user_id !== (int) $user->id) {
                    $rejected[] = $id; // someone else's id: never overwritten
                    continue;
                }
                if ($existing && $existing->client_updated_at->greaterThanOrEqualTo($at)) {
                    continue; // the server has the same or a newer edit; it goes back in "changes"
                }

                $pattern = $existing ?? new Pattern(['id' => $id, 'user_id' => $user->id]);
                $pattern->fill([
                    'name'              => $c['name'],
                    'data'              => $this->cleanData($c['data'], $id, $c['name']),
                    'client_updated_at' => $at,
                    'deleted_at'        => !empty($c['deleted']) ? now() : null,
                ]);
                $pattern->user_id = $user->id;
                $pattern->save();
                $accepted[] = $id;
            }
        });

        $since = !empty($data['since']) ? Carbon::parse($data['since']) : null;
        $changes = Pattern::where('user_id', $user->id)
            ->when($since, fn ($q) => $q->where('updated_at', '>', $since))
            ->when(!$since, fn ($q) => $q->whereNull('deleted_at')) // first sync: no need for old deletions
            ->orderBy('updated_at')
            ->limit(2000)
            ->get()
            ->map(fn (Pattern $p) => $p->toSync())
            ->values();

        return $this->ok([
            'server_time' => $serverTime->toIso8601ZuluString('millisecond'),
            'accepted'    => $accepted,
            'rejected'    => $rejected,
            'changes'     => $changes,
        ]);
    }

    /** Keeps only what a pattern holds, with sane limits (the app's JSON format). */
    protected function cleanData(array $d, string $id, string $name): array
    {
        $tracks = [];
        foreach ((array) ($d['tracks'] ?? []) as $voice => $hits) {
            if (!is_string($voice) || strlen($voice) > 40 || !is_array($hits)) continue;
            $row = [];
            foreach (array_slice($hits, 0, 512) as $h) {
                if (is_array($h) && count($h) >= 2 && is_numeric($h[0]) && is_numeric($h[1])) {
                    $row[] = [max(0, min(1023, (int) $h[0])), max(1, min(127, (int) $h[1]))];
                }
            }
            $tracks[$voice] = $row;
        }

        return [
            'id'             => $id,
            'name'           => $name,
            'bpm'            => max(30, min(300, (float) ($d['bpm'] ?? 100))),
            'beats_per_bar'  => max(1, min(16, (int) ($d['beats_per_bar'] ?? 4))),
            'beat_unit'      => in_array((int) ($d['beat_unit'] ?? 4), [2, 4, 8, 16], true) ? (int) $d['beat_unit'] : 4,
            'steps_per_beat' => max(1, min(8, (int) ($d['steps_per_beat'] ?? 4))),
            'bars'           => max(1, min(16, (int) ($d['bars'] ?? 1))),
            'swing'          => max(0, min(0.75, (float) ($d['swing'] ?? 0))),
            'kit'            => substr((string) ($d['kit'] ?? 'studio'), 0, 40),
            'genre'          => substr((string) ($d['genre'] ?? ''), 0, 60),
            'tracks'         => $tracks,
        ];
    }
}
