<?php

namespace App\Http\Controllers;

use App\Services\PortalTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PortalAuthController extends Controller
{
    public function __construct(private PortalTokenService $tokenService)
    {
    }

    public function showLogin(Request $request)
    {
        if ($request->session()->get('portal_authenticated') && $request->session()->has('portal_active_token')) {
            return redirect()->route('portal.dashboard', [
                'token' => $request->session()->get('portal_active_token'),
            ]);
        }

        return view('portal.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $expectedEmail = (string) config('portal.email');
        $passwordHash = config('portal.password_hash');
        $plainPassword = (string) config('portal.password');

        $emailValid = hash_equals(strtolower($expectedEmail), strtolower($credentials['email']));
        $passwordValid = $passwordHash
            ? Hash::check($credentials['password'], (string) $passwordHash)
            : hash_equals($plainPassword, $credentials['password']);

        if (!$emailValid || !$passwordValid) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid credentials.']);
        }

        $request->session()->regenerate();
        $token = $this->tokenService->issueToken($expectedEmail, $request);

        return redirect()->route('portal.dashboard', ['token' => $token]);
    }

    public function logout(Request $request)
    {
        $this->tokenService->revokeSessionTokens($request);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')->with('status', 'Signed out securely.');
    }
}
