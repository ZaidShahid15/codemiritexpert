<?php

namespace App\Services;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Honeypot\SpamResponder\SpamResponder;

class LoggingHoneypotResponder implements SpamResponder
{
    public function respond(Request $request, Closure $next)
    {
        Log::channel('spam')->warning('Blocked honeypot/timing spam submission', [
            'ip'         => $request->ip(),
            'user_agent' => $request->userAgent(),
            'payload'    => $request->except(['_token', 'cf-turnstile-response']),
            'reason'     => 'Honeypot field filled or submitted too quickly',
            'created_at' => now()->toIso8601String(),
        ]);

        return response('', 200);
    }
}
