<?php

namespace App\Services\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Checks the sign-in tokens the apps get from Google and Apple, so the server knows who it is.
 * Returns ['sub' => ..., 'email' => ..., 'email_verified' => bool, 'name' => ?] or throws.
 */
class SocialTokens
{
    public function google(string $idToken): array
    {
        // Google checks the signature and expiry for us.
        $res = Http::timeout(15)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        if (!$res->successful()) throw new \RuntimeException('The Google sign-in could not be checked.');
        $t = $res->json();

        $allowed = array_filter(array_map('trim', explode(',', (string) config('services.google.client_ids'))));
        if (!$allowed || !in_array($t['aud'] ?? '', $allowed, true)) throw new \RuntimeException('This Google sign-in was not made for QsoundsXpro.');
        if (!in_array($t['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) throw new \RuntimeException('Unexpected Google token issuer.');

        return [
            'sub'            => (string) $t['sub'],
            'email'          => $t['email'] ?? null,
            'email_verified' => ($t['email_verified'] ?? 'false') === 'true' || ($t['email_verified'] ?? false) === true,
            'name'           => $t['name'] ?? null,
        ];
    }

    public function apple(string $idToken): array
    {
        $jwks = Cache::remember('apple_jwks', now()->addHours(12), function () {
            $r = Http::timeout(15)->get('https://appleid.apple.com/auth/keys');
            if (!$r->successful()) throw new \RuntimeException('Apple sign-in keys could not be fetched.');
            return $r->json();
        });

        JWT::$leeway = 60;
        $t = (array) JWT::decode($idToken, JWK::parseKeySet($jwks)); // checks signature and expiry

        $allowed = array_filter(array_map('trim', explode(',', (string) config('services.apple.client_ids'))));
        if (($t['iss'] ?? '') !== 'https://appleid.apple.com') throw new \RuntimeException('Unexpected Apple token issuer.');
        if (!$allowed || !in_array($t['aud'] ?? '', $allowed, true)) throw new \RuntimeException('This Apple sign-in was not made for QsoundsXpro.');

        return [
            'sub'            => (string) $t['sub'],
            'email'          => $t['email'] ?? null,
            'email_verified' => in_array($t['email_verified'] ?? false, [true, 'true'], true),
            'name'           => null, // Apple sends the name to the app only, the first time
        ];
    }
}
