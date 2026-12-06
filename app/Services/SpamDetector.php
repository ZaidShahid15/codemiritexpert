<?php

namespace App\Services;

class SpamDetector
{
    /**
     * Inspect submission fields for URL spam, keyword patterns, and disposable email domains.
     *
     * @return array{is_spam: bool, reason: ?string}
     */
    public function inspect(?string $email, ?string ...$textFields): array
    {
        if ($email !== null && $email !== '') {
            $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
            $disposable = array_map('strtolower', (array) config('spam.disposable_domains', []));

            if ($domain !== '' && in_array($domain, $disposable, true)) {
                return [
                    'is_spam' => true,
                    'reason'  => "Disposable email domain blocked: {$domain}",
                ];
            }
        }

        $combinedText = trim(implode("\n", array_filter($textFields, fn ($v) => is_string($v) && $v !== '')));
        if ($combinedText === '') {
            return ['is_spam' => false, 'reason' => null];
        }

        $maxUrls = (int) config('spam.max_urls', 1);
        preg_match_all('/(?:https?:\/\/|www\.)[^\s<>"\']+/i', $combinedText, $urlMatches);
        $urlCount = count($urlMatches[0] ?? []);

        if ($urlCount > $maxUrls) {
            return [
                'is_spam' => true,
                'reason'  => "Too many URLs ({$urlCount} > {$maxUrls})",
            ];
        }

        foreach ((array) config('spam.patterns', []) as $pattern) {
            if (@preg_match($pattern, $combinedText) === 1) {
                return [
                    'is_spam' => true,
                    'reason'  => "Matched spam pattern: {$pattern}",
                ];
            }
        }

        return ['is_spam' => false, 'reason' => null];
    }
}
