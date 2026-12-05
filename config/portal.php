<?php

return [
    'email' => env('PORTAL_ACCESS_EMAIL', 'owner@codemiritexpert.online'),
    'password' => env('PORTAL_ACCESS_PASSWORD', 'Codemir@2026!'),
    'password_hash' => env('PORTAL_ACCESS_PASSWORD_HASH', null),

    'leads_file' => storage_path('app/private/portal/leads.json'),
    'tokens_file' => storage_path('app/private/portal/tokens.json'),
    'token_ttl_minutes' => (int) env('PORTAL_TOKEN_TTL', 120),
];
