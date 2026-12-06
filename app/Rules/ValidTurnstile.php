<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ValidTurnstile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $secret = (string) config('services.turnstile.secret_key', '');

        if ($secret === '') {
            $fail('Security verification is not configured.');
            return;
        }

        if (!is_string($value) || trim($value) === '') {
            $fail('Please complete the security verification.');
            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => $secret,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if (!$response->successful() || $response->json('success') !== true) {
                Log::channel('spam')->warning('Turnstile verification failed', [
                    'ip'         => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'errors'     => $response->json('error-codes'),
                    'created_at' => now()->toIso8601String(),
                ]);
                $fail('Security verification failed. Please try again.');
            }
        } catch (\Throwable $e) {
            Log::channel('spam')->warning('Turnstile verification request error', [
                'ip'         => request()->ip(),
                'error'      => $e->getMessage(),
                'created_at' => now()->toIso8601String(),
            ]);
            $fail('Unable to verify security check. Please try again.');
        }
    }
}
