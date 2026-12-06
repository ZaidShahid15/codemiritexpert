<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Maximum Allowed URLs in a Message
    |--------------------------------------------------------------------------
    */
    'max_urls' => 1,

    /*
    |--------------------------------------------------------------------------
    | Spam Regex Patterns
    |--------------------------------------------------------------------------
    | Add or edit regex patterns here to block spam content.
    */
    'patterns' => [
        '/\bcrypto\b/i',
        '/\bbitcoin\b/i',
        '/\bbtc\b/i',
        '/\bethereum\b/i',
        '/\busdt\b/i',
        '/\bearn\s*\$/i',
        '/\bearn\s+money\b/i',
        '/\bpassive\s+income\b/i',
        '/\$\s?\d{1,3}(?:,\d{3}){2,}/',       // Large comma-formatted amounts like $50,000,000
        '/\$\s?\d{5,}/',                      // Large unformatted amounts like $50000
        '/telegra\.ph/i',
        '/bit\.ly/i',
        '/tinyurl\.com/i',
        '/t\.me\//i',
        '/\bcasino\b/i',
        '/\bgambling\b/i',
        '/\bseo\s+service/i',
        '/\bbacklinks\b/i',
    ],

    /*
    |--------------------------------------------------------------------------
    | Disposable / Temporary Email Domains
    |--------------------------------------------------------------------------
    */
    'disposable_domains' => [
        'mailinator.com',
        'tempmail.com',
        'temp-mail.org',
        'guerrillamail.com',
        'guerrillamail.info',
        '10minutemail.com',
        'yopmail.com',
        'trashmail.com',
        'sharklasers.com',
        'getnada.com',
        'dispostable.com',
        'maildrop.cc',
        'fakeinbox.com',
        'throwawaymail.com',
        'mintemail.com',
        'mytemp.email',
        'mailnesia.com',
        'mohmal.com',
    ],
];
