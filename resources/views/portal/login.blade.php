<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Secure Access Gate | Codemir</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-brand-black text-white font-inter min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-brand-card border border-white/10 rounded-3xl p-8 sm:p-10 shadow-2xl">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-brand-blue/15 border border-brand-blue/30 flex items-center justify-center text-brand-blue">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <div>
                <h1 class="font-playfair text-2xl font-bold text-white">Secure Workspace</h1>
                <p class="text-xs text-brand-muted font-grotesk uppercase tracking-wider">Session-Verified One-Time URL</p>
            </div>
        </div>

        @if(session('error'))
        <div class="mb-5 bg-red-500/10 border border-red-500/30 text-red-400 rounded-xl px-4 py-3 text-sm">
            {{ session('error') }}
        </div>
        @endif

        @if(session('status'))
        <div class="mb-5 bg-green-500/10 border border-green-500/30 text-green-400 rounded-xl px-4 py-3 text-sm">
            {{ session('status') }}
        </div>
        @endif

        <form action="{{ route('portal.login.submit') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label class="font-grotesk text-xs uppercase tracking-wider text-brand-muted block mb-2">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="owner@codemiritexpert.online"
                       class="w-full bg-brand-black border border-white/10 focus:border-brand-blue rounded-xl px-4 py-3 text-white text-sm outline-none transition">
                @error('email')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="font-grotesk text-xs uppercase tracking-wider text-brand-muted block mb-2">Password</label>
                <input type="password" name="password" required
                       placeholder="••••••••"
                       class="w-full bg-brand-black border border-white/10 focus:border-brand-blue rounded-xl px-4 py-3 text-white text-sm outline-none transition">
                @error('password')<p class="text-red-400 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <button type="submit"
                    class="w-full bg-brand-blue hover:bg-brand-blue-hover text-white font-semibold py-3.5 rounded-xl transition shadow-lg shadow-brand-blue/20 text-sm">
                Verify &amp; Generate Access Hash →
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-brand-muted">
            Every page load issues a unique, never-repeated session hash URL.
        </p>
    </div>
</body>
</html>
