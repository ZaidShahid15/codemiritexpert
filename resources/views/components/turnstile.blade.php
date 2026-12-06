@php
    $siteKey = config('services.turnstile.site_key');
@endphp

@if(!empty($siteKey))
<div class="pt-1">
    <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-theme="dark"></div>
    @error('cf-turnstile-response')
        <p class="text-red-400 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>

@once
    @push('scripts')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endonce
@endif
