<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PortalTokenService
{
    private string $filePath;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?? config('portal.tokens_file', storage_path('app/private/portal/tokens.json'));
    }

    /**
     * Issue a cryptographically random, never-before-generated hash token
     * bound to the authenticated session and stored in private JSON.
     */
    public function issueToken(string $email, Request $request): string
    {
        $sessionId = $request->session()->getId();
        $ttl = (int) config('portal.token_ttl_minutes', 120);
        $now = Carbon::now();

        $hash = $this->mutateData(function (array $data) use ($email, $sessionId, $request, $ttl, $now) {
            // Invalidate any still-unused active tokens for this session
            foreach ($data['tokens'] as $existingHash => &$meta) {
                if (($meta['session_id'] ?? '') === $sessionId && ($meta['used_at'] ?? null) === null) {
                    $meta['used_at'] = $now->toIso8601String();
                }
            }
            unset($meta);

            // Guarantee the generated hash has NEVER been generated before
            do {
                $candidate = bin2hex(random_bytes(24));
            } while (isset($data['tokens'][$candidate]) || isset($data['used_hashes'][$candidate]));

            $data['used_hashes'][$candidate] = $now->toIso8601String();
            $data['tokens'][$candidate] = [
                'email'      => $email,
                'session_id' => $sessionId,
                'ip_address' => $request->ip(),
                'used_at'    => null,
                'expires_at' => $now->copy()->addMinutes($ttl)->toIso8601String(),
                'created_at' => $now->toIso8601String(),
            ];

            return [$data, $candidate];
        });

        $request->session()->put('portal_active_token', $hash);
        $request->session()->put('portal_authenticated', true);
        $request->session()->put('portal_email', $email);

        return $hash;
    }

    /**
     * Verify a one-time token and consume it atomically.
     */
    public function verifyAndConsume(string $token, Request $request): bool
    {
        $email = (string) $request->session()->get('portal_email', '');
        $now = Carbon::now();

        return $this->mutateData(function (array $data) use ($token, $email, $now) {
            $meta = $data['tokens'][$token] ?? null;
            if (!$meta) {
                return [$data, false];
            }

            if ($email === '' || !hash_equals(strtolower((string) ($meta['email'] ?? '')), strtolower($email))) {
                return [$data, false];
            }

            if (($meta['used_at'] ?? null) !== null) {
                return [$data, false];
            }

            if (!empty($meta['expires_at']) && Carbon::parse($meta['expires_at'])->isPast()) {
                $data['tokens'][$token]['used_at'] = $now->toIso8601String();
                return [$data, false];
            }

            $data['tokens'][$token]['used_at'] = $now->toIso8601String();

            return [$data, true];
        });
    }

    /**
     * Revoke all active tokens for the current session.
     */
    public function revokeSessionTokens(Request $request): void
    {
        $sessionId = $request->session()->getId();
        $now = Carbon::now()->toIso8601String();

        $this->mutateData(function (array $data) use ($sessionId, $now) {
            foreach ($data['tokens'] as &$meta) {
                if (($meta['session_id'] ?? '') === $sessionId && ($meta['used_at'] ?? null) === null) {
                    $meta['used_at'] = $now;
                }
            }
            unset($meta);

            return [$data, true];
        });

        $request->session()->forget(['portal_active_token', 'portal_authenticated', 'portal_email']);
    }

    private function ensureFile(): void
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!file_exists($this->filePath)) {
            file_put_contents(
                $this->filePath,
                json_encode(['used_hashes' => [], 'tokens' => []], JSON_PRETTY_PRINT),
                LOCK_EX
            );
        }
    }

    private function mutateData(callable $callback)
    {
        $this->ensureFile();

        $handle = fopen($this->filePath, 'c+b');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open portal tokens JSON store.');
        }

        try {
            flock($handle, LOCK_EX);
            $contents = stream_get_contents($handle);
            $decoded = json_decode($contents ?: '', true);
            $data = is_array($decoded)
                ? array_merge(['used_hashes' => [], 'tokens' => []], $decoded)
                : ['used_hashes' => [], 'tokens' => []];

            [$newData, $result] = $callback($data);

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode($newData, JSON_PRETTY_PRINT));
            fflush($handle);

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
