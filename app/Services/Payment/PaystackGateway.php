<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin Paystack client (separation credits, subscriptions).
 *
 * Keys come from .env (config/services.php → paystack): PAYSTACK_MODE picks
 * sandbox (sk_test_… keys) or live (sk_live_… keys); PAYSTACK_ACTIVE switches
 * online payment on or off.
 */
class PaystackGateway
{
    protected const BASE_URL = 'https://api.paystack.co';

    protected ?string $secretKey = null;
    protected ?string $publicKey = null;
    protected string $mode = 'sandbox';
    protected bool $active = false;

    public function __construct()
    {
        $env = (array) config('services.paystack', []);

        $this->mode   = ($env['mode'] ?? 'sandbox') === 'live' ? 'live' : 'sandbox';
        $set          = $this->mode === 'live' ? 'live' : 'test';
        $this->secretKey = $this->firstRealKey([$env[$set . '_secret_key'] ?? null], 'sk_' . $set . '_');
        $this->publicKey = $this->firstRealKey([$env[$set . '_public_key'] ?? null], 'pk_' . $set . '_');
        $this->active = filter_var($env['active'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    protected function firstRealKey(array $candidates, string $prefix): ?string
    {
        foreach ($candidates as $key) {
            $key = trim((string) $key);
            if (str_starts_with($key, $prefix) && strlen($key) >= 30 && !str_contains(strtolower($key), 'xxxx')) {
                return $key;
            }
        }
        return null;
    }

    public function key(): string { return 'paystack'; }
    public function name(): string { return 'Paystack'; }

    /** Why the gateway can't be used (for admins), or null when it's ready. */
    public function problem(): ?string
    {
        if (!$this->active) return 'Paystack is switched off (PAYSTACK_ACTIVE in .env).';
        if (!$this->secretKey) return 'No valid Paystack ' . ($this->mode === 'live' ? 'live (sk_live_…)' : 'test (sk_test_…)') . ' secret key is set in .env.';
        return null;
    }

    public function isReady(): bool
    {
        return $this->active && !empty($this->secretKey);
    }

    public function publicKey(): ?string
    {
        return $this->publicKey;
    }

    public function mode(): string
    {
        return $this->mode;
    }

    /**
     * @return array{ok: bool, authorization_url?: string, access_code?: string, message?: string}
     */
    public function initialize(string $email, int $amountKobo, string $reference, string $callbackUrl, array $metadata = []): array
    {
        if (!$this->secretKey) {
            return ['ok' => false, 'message' => 'Online payment is not configured.'];
        }
        try {
            $res = Http::withToken($this->secretKey)->acceptJson()->timeout(30)
                ->post(self::BASE_URL . '/transaction/initialize', [
                    'email'        => $email,
                    'amount'       => $amountKobo,
                    'currency'     => 'NGN',
                    'reference'    => $reference,
                    'callback_url' => $callbackUrl,
                    'metadata'     => $metadata,
                ]);

            if ($res->successful() && $res->json('status') === true) {
                return [
                    'ok'                => true,
                    'authorization_url' => $res->json('data.authorization_url'),
                    'access_code'       => $res->json('data.access_code'),
                ];
            }

            Log::warning('Paystack initialize failed', ['reference' => $reference, 'body' => $res->json()]);
            return ['ok' => false, 'message' => $res->json('message') ?: 'Could not start the payment.'];
        } catch (\Throwable $e) {
            Log::error('Paystack initialize error', ['reference' => $reference, 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'The payment service could not be reached. Please try again.'];
        }
    }

    /**
     * @return array{ok: bool, data?: array, message?: string}  ok = the API answered (not that the payment succeeded)
     */
    public function verify(string $reference): array
    {
        if (!$this->secretKey) {
            return ['ok' => false, 'message' => 'Online payment is not configured.'];
        }
        try {
            $res = Http::withToken($this->secretKey)->acceptJson()->timeout(30)
                ->get(self::BASE_URL . '/transaction/verify/' . rawurlencode($reference));

            if ($res->successful() && $res->json('status') === true) {
                return ['ok' => true, 'data' => (array) $res->json('data')];
            }

            return ['ok' => false, 'message' => $res->json('message') ?: 'Verification failed.'];
        } catch (\Throwable $e) {
            Log::error('Paystack verify error', ['reference' => $reference, 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'The payment service could not be reached.'];
        }
    }

    /** Nigerian banks (name + code), cached for a day. */
    public function banks(): array
    {
        if (!$this->secretKey) return [];
        return \Illuminate\Support\Facades\Cache::remember('paystack_banks_ng', now()->addDay(), function () {
            try {
                $res = Http::withToken($this->secretKey)->acceptJson()->timeout(30)
                    ->get(self::BASE_URL . '/bank', ['country' => 'nigeria', 'perPage' => 200]);
                if ($res->successful() && $res->json('status') === true) {
                    return collect($res->json('data'))->where('active', true)
                        ->map(fn ($b) => ['code' => (string) $b['code'], 'name' => $b['name']])->unique('code')->sortBy('name')->values()->all();
                }
            } catch (\Throwable $e) {
                Log::warning('Paystack bank list failed', ['error' => $e->getMessage()]);
            }
            return [];
        });
    }

    /** Look up the account name for an account number (checks the account exists). */
    public function resolveAccount(string $accountNumber, string $bankCode): array
    {
        if (!$this->secretKey) return ['ok' => false, 'message' => 'Paystack is not configured.'];
        try {
            $res = Http::withToken($this->secretKey)->acceptJson()->timeout(30)
                ->get(self::BASE_URL . '/bank/resolve', ['account_number' => $accountNumber, 'bank_code' => $bankCode]);
            if ($res->successful() && $res->json('status') === true) {
                return ['ok' => true, 'account_name' => (string) $res->json('data.account_name')];
            }
            return ['ok' => false, 'message' => $res->json('message') ?: 'Could not verify this account.'];
        } catch (\Throwable $e) {
            Log::warning('Paystack resolve failed', ['error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'The payment service could not be reached.'];
        }
    }

    public function validSignature(string $payload, ?string $signature): bool
    {
        if (!$signature || !$this->secretKey) {
            return false;
        }
        return hash_equals(hash_hmac('sha512', $payload, $this->secretKey), $signature);
    }
}
