<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Ai\Claude;
use Illuminate\Http\Request;

/**
 * AI features for the apps:
 *  - groove: a description ("laid-back Afrobeat with ghost notes") → a drum pattern for the sequencer;
 *  - coach:  a timing report from the recorder → short, practical practice advice.
 */
class AiController extends ApiController
{
    /** Kit pieces the app knows (DrumVoice codes). */
    protected const VOICES = ['kick', 'snare', 'side_stick', 'clap', 'hihat_closed', 'hihat_open', 'hihat_pedal', 'ride', 'ride_bell',
        'crash', 'tom_high', 'tom_mid', 'tom_floor', 'shaker', 'cowbell', 'talking_drum', 'conga'];

    public function groove(Request $request, Claude $ai)
    {
        $d = $request->validate([
            'prompt' => 'required|string|min:3|max:500',
            'bpm'    => 'nullable|numeric|between:40,250',
            'meter'  => 'nullable|string|max:20',
            'bars'   => 'nullable|integer|in:1,2,4',
        ]);
        if (!$ai->configured()) return $this->fail('AI is not set up on this server yet.', 503, 'ai_unavailable');

        $bars = (int) ($d['bars'] ?? 2);
        $voices = implode(', ', self::VOICES);
        $system = <<<TXT
You are a professional session drummer who writes drum patterns for a step sequencer, with deep knowledge of
African and Nigerian styles (Afrobeat, highlife, jùjú, fuji, amapiano, gospel/praise) as well as rock, funk, jazz, Latin and pop.
Answer with ONE JSON object and nothing else, in this format:
{"name": string, "genre": string, "bpm": number, "beats_per_bar": int, "beat_unit": 4 or 8, "steps_per_beat": 4 (16ths) or 3 (triplets / 12/8),
 "bars": int, "swing": number 0-0.6, "notes": string (one or two sentences on how to play it),
 "tracks": {voice: [[step, velocity], ...]}}
Steps count from 0 across all bars (a 4/4 bar of 16ths has steps 0-15; bar 2 starts at 16).
Velocity 1-127: ghost notes 30-45, normal 80-100, accents 115-127.
Use only these voices: {$voices}.
Make it musical and idiomatic for the style: real grooves a drummer would play, with variation in the last bar if there are several.
TXT;
        $user = 'Write a ' . $bars . '-bar drum pattern: ' . $d['prompt']
            . (isset($d['bpm']) ? ' Tempo about ' . round($d['bpm']) . ' BPM.' : '')
            . (isset($d['meter']) ? ' Meter: ' . $d['meter'] . '.' : '');

        try {
            $j = Claude::json($ai->ask($system, $user, 2500, 0.8));
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage(), 502, 'ai_failed');
        }
        if (!$j || empty($j['tracks']) || !is_array($j['tracks'])) {
            return $this->fail('The AI did not return a usable pattern. Try describing it differently.', 422, 'ai_bad_pattern');
        }

        return $this->ok(['pattern' => $this->cleanPattern($j, $bars), 'notes' => (string) ($j['notes'] ?? '')]);
    }

    public function coach(Request $request, Claude $ai)
    {
        $d = $request->validate([
            'report'     => 'required|array',
            'instrument' => 'nullable|string|max:40',
            'goal'       => 'nullable|string|max:300',
        ]);
        if (!$ai->configured()) return $this->fail('AI is not set up on this server yet.', 503, 'ai_unavailable');

        $system = <<<TXT
You are a warm, expert music teacher who coaches timing and groove. You read a timing report from a practice
recording (offsets in milliseconds from the grid: negative = early/rushing, positive = late/dragging) and give
short, practical advice: what went well, the one or two main things to fix, and 2-3 concrete exercises with
tempos (e.g. "with the click at 70 BPM, 4 minutes"). Plain language, no jargon without explaining it,
under 180 words, no markdown headings.
TXT;
        $user = 'Instrument: ' . ($d['instrument'] ?? 'drums') . "\n"
            . (isset($d['goal']) ? 'Goal: ' . $d['goal'] . "\n" : '')
            . 'Timing report (JSON): ' . json_encode($d['report']);

        try {
            $advice = trim($ai->ask($system, $user, 700, 0.6));
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage(), 502, 'ai_failed');
        }

        return $this->ok(['advice' => $advice]);
    }

    /** Keeps only what a pattern holds, with sane limits (same format as synced patterns). */
    protected function cleanPattern(array $j, int $bars): array
    {
        $spb = (int) ($j['steps_per_beat'] ?? 4);
        if (!in_array($spb, [2, 3, 4], true)) $spb = 4;
        $unit = (int) ($j['beat_unit'] ?? 4);
        if (!in_array($unit, [4, 8], true)) $unit = 4;
        $beats = max(1, min(12, (int) ($j['beats_per_bar'] ?? 4)));
        $bars = max(1, min(4, (int) ($j['bars'] ?? $bars)));
        $total = $beats * $spb * $bars;

        $tracks = [];
        foreach ((array) ($j['tracks'] ?? []) as $voice => $hits) {
            if (!in_array($voice, self::VOICES, true) || !is_array($hits)) continue;
            $row = [];
            foreach ($hits as $h) {
                if (is_array($h) && count($h) >= 2 && is_numeric($h[0]) && is_numeric($h[1]) && $h[0] >= 0 && $h[0] < $total) {
                    $row[(int) $h[0]] = [(int) $h[0], max(1, min(127, (int) $h[1]))];
                }
            }
            if ($row) {
                ksort($row);
                $tracks[$voice] = array_values($row);
            }
        }

        return [
            'name'           => mb_substr((string) ($j['name'] ?? 'AI groove'), 0, 80),
            'genre'          => mb_substr((string) ($j['genre'] ?? ''), 0, 40),
            'bpm'            => max(40, min(250, (float) ($j['bpm'] ?? 100))),
            'beats_per_bar'  => $beats,
            'beat_unit'      => $unit,
            'steps_per_beat' => $spb,
            'bars'           => $bars,
            'swing'          => max(0, min(0.6, (float) ($j['swing'] ?? 0))),
            'kit'            => 'studio',
            'tracks'         => $tracks,
        ];
    }
}
