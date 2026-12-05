<?php

namespace App\Http\Middleware;

use App\Services\PortalTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPortalSession
{
    public function __construct(private PortalTokenService $tokenService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->route('token');
        $sessionToken = (string) $request->session()->get('portal_active_token', '');
        $authenticated = (bool) $request->session()->get('portal_authenticated', false);
        $email = (string) $request->session()->get('portal_email', '');

        if (!$authenticated || $email === '' || $sessionToken === '' || $token === '' || !hash_equals($sessionToken, $token)) {
            return $this->reject($request);
        }

        if (!$this->tokenService->verifyAndConsume($token, $request)) {
            return $this->reject($request);
        }

        // Issue a brand-new never-used hash token for the next reload / action
        $nextToken = $this->tokenService->issueToken($email, $request);
        $request->attributes->set('portal_next_token', $nextToken);

        $response = $next($request);

        // Prevent browser caching so Back/Forward never serves stale one-time URLs
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }

    private function reject(Request $request): Response
    {
        $this->tokenService->revokeSessionTokens($request);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('portal.login')
            ->with('error', 'Security verification failed: one-time access URL expired or already used. Please sign in again.');
    }
}
