<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * A thin client for the Anthropic Messages API (Claude), used by the AI features.
 * Set ANTHROPIC_API_KEY (and optionally ANTHROPIC_MODEL) in .env.
 */
class Claude
{
    public function configured(): bool
    {
        return (bool) config('services.anthropic.key');
    }

    /** One request: a system prompt and a user message. Returns the text of the answer. */
    public function ask(string $system, string $user, int $maxTokens = 1500, float $temperature = 0.7): string
    {
        if (!$this->configured()) {
            throw new \RuntimeException('AI is not set up on this server (ANTHROPIC_API_KEY).');
        }

        $res = Http::withHeaders([
            'x-api-key'         => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])->acceptJson()->timeout(90)->post('https://api.anthropic.com/v1/messages', [
            'model'       => config('services.anthropic.model'),
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
            'system'      => $system,
            'messages'    => [['role' => 'user', 'content' => $user]],
        ]);

        if (!$res->successful()) {
            Log::warning('Claude request failed', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);
            throw new \RuntimeException('The AI service did not answer. Please try again.');
        }

        return collect($res->json('content', []))->where('type', 'text')->pluck('text')->implode("\n");
    }

    /** The first JSON object in a text (models sometimes wrap it in a sentence or a code fence). */
    public static function json(string $text): ?array
    {
        if (preg_match('/\{.*\}/s', $text, $m)) {
            $j = json_decode($m[0], true);
            return is_array($j) ? $j : null;
        }
        return null;
    }
}
