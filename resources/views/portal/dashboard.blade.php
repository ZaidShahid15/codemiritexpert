<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Email &amp; Lead Management | Codemir</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-brand-black text-white font-inter min-h-screen antialiased" x-data="{ selectedLead: null }">

    {{-- Rotate browser URL immediately to the newly issued one-time session hash --}}
    <script>
        (function () {
            if (window.history && window.history.replaceState) {
                const nextUrl = @json(route('portal.dashboard', ['token' => $nextToken])) + window.location.search;
                window.history.replaceState(null, '', nextUrl);
            }
        })();
    </script>

    {{-- TOP BAR --}}
    <header class="border-b border-white/10 bg-brand-dark/80 backdrop-blur sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-brand-blue flex items-center justify-center font-grotesk font-bold text-white">
                    C
                </div>
                <div>
                    <h1 class="font-playfair text-xl font-bold text-white leading-tight">Email &amp; Lead Management</h1>
                    <p class="text-xs text-brand-muted">All website form inquiries &amp; audit requests</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="hidden md:flex items-center gap-2 bg-brand-black/80 border border-emerald-500/30 text-emerald-400 px-3 py-1.5 rounded-lg text-xs font-grotesk"
                     title="Current active one-time session hash (rotates on every reload)">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Hash: {{ substr($nextToken, 0, 12) }}…</span>
                </div>

                <a href="{{ route('portal.leads.export', ['token' => $nextToken]) }}"
                   class="bg-brand-card hover:bg-white/10 border border-white/10 text-white text-xs font-medium px-3.5 py-2 rounded-lg transition">
                    Export CSV
                </a>

                <form action="{{ route('portal.logout', ['token' => $nextToken]) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 text-red-400 text-xs font-medium px-3.5 py-2 rounded-lg transition">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">

        @if(session('success'))
        <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-xl px-5 py-3.5 text-sm">
            {{ session('success') }}
        </div>
        @endif

        {{-- STATS CARDS --}}
        <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-brand-card border border-white/10 rounded-2xl p-4">
                <p class="font-grotesk text-xs uppercase tracking-wider text-brand-muted">Total Emails</p>
                <p class="font-playfair text-3xl font-bold text-white mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-brand-card border border-brand-blue/30 rounded-2xl p-4">
                <p class="font-grotesk text-xs uppercase tracking-wider text-brand-blue">New</p>
                <p class="font-playfair text-3xl font-bold text-white mt-1">{{ $stats['new'] }}</p>
            </div>
            <div class="bg-brand-card border border-orange-500/30 rounded-2xl p-4">
                <p class="font-grotesk text-xs uppercase tracking-wider text-orange-400">Hot Leads</p>
                <p class="font-playfair text-3xl font-bold text-white mt-1">{{ $stats['hot'] }}</p>
            </div>
            <div class="bg-brand-card border border-cyan-500/30 rounded-2xl p-4">
                <p class="font-grotesk text-xs uppercase tracking-wider text-cyan-400">Cold Leads</p>
                <p class="font-playfair text-3xl font-bold text-white mt-1">{{ $stats['cold'] }}</p>
            </div>
            <div class="bg-brand-card border border-emerald-500/30 rounded-2xl p-4">
                <p class="font-grotesk text-xs uppercase tracking-wider text-emerald-400">Converted</p>
                <p class="font-playfair text-3xl font-bold text-white mt-1">{{ $stats['converted'] }}</p>
            </div>
            <div class="bg-brand-card border border-red-500/30 rounded-2xl p-4">
                <p class="font-grotesk text-xs uppercase tracking-wider text-red-400">Lost</p>
                <p class="font-playfair text-3xl font-bold text-white mt-1">{{ $stats['lost'] }}</p>
            </div>
        </section>

        {{-- FORM SOURCES BREAKDOWN --}}
        @if($formSources->isNotEmpty())
        <section class="bg-brand-dark border border-white/10 rounded-2xl p-5">
            <h2 class="font-grotesk text-xs uppercase tracking-wider text-brand-muted mb-3">Leads By Form Source</h2>
            <div class="flex flex-wrap gap-2.5">
                @foreach($formSources as $src)
                <a href="{{ route('portal.dashboard', ['token' => $nextToken, 'form_source' => $src->form_source]) }}"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs border transition {{ $filters['form_source'] === $src->form_source ? 'bg-brand-blue border-brand-blue text-white' : 'bg-brand-card border-white/10 text-gray-300 hover:border-brand-blue/50' }}">
                    <span>{{ $src->form_source }}</span>
                    <span class="bg-black/30 px-1.5 py-0.5 rounded font-semibold">{{ $src->total }}</span>
                </a>
                @endforeach
                @if($filters['form_source'] !== '' || $filters['search'] !== '' || $filters['status'] !== '' || $filters['stage'] !== '')
                <a href="{{ route('portal.dashboard', ['token' => $nextToken]) }}"
                   class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 text-brand-muted hover:text-white transition">
                    Clear Filters ✕
                </a>
                @endif
            </div>
        </section>
        @endif

        {{-- SEARCH & FILTER BAR --}}
        <section class="bg-brand-card border border-white/10 rounded-2xl p-5">
            <form action="{{ route('portal.dashboard', ['token' => $nextToken]) }}" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ $filters['search'] }}"
                       placeholder="Search name, email, phone, form, or message..."
                       class="md:col-span-2 bg-brand-black border border-white/10 focus:border-brand-blue rounded-xl px-4 py-2.5 text-sm text-white outline-none">

                <select name="form_source" class="bg-brand-black border border-white/10 focus:border-brand-blue rounded-xl px-4 py-2.5 text-sm text-white outline-none">
                    <option value="">All Form Sources</option>
                    @foreach($formSources as $src)
                    <option value="{{ $src->form_source }}" {{ $filters['form_source'] === $src->form_source ? 'selected' : '' }}>
                        {{ $src->form_source }} ({{ $src->total }})
                    </option>
                    @endforeach
                </select>

                <select name="stage" class="bg-brand-black border border-white/10 focus:border-brand-blue rounded-xl px-4 py-2.5 text-sm text-white outline-none">
                    <option value="">All Stages</option>
                    @foreach(['new' => 'New', 'hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold', 'follow_up' => 'Follow-Up', 'converted' => 'Converted', 'lost' => 'Lost'] as $key => $label)
                    <option value="{{ $key }}" {{ $filters['stage'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <select name="status" class="w-full bg-brand-black border border-white/10 focus:border-brand-blue rounded-xl px-4 py-2.5 text-sm text-white outline-none">
                        <option value="">All Statuses</option>
                        @foreach(['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'] as $key => $label)
                        <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bg-brand-blue hover:bg-brand-blue-hover text-white text-sm font-medium px-5 py-2.5 rounded-xl transition shrink-0">
                        Filter
                    </button>
                </div>
            </form>
        </section>

        {{-- EMAIL MANAGEMENT LIST (RESPONSIVE CARDS ON MOBILE + TABLE ON DESKTOP) --}}
        <section class="bg-brand-card border border-white/10 rounded-2xl overflow-hidden shadow-xl">
            {{-- Mobile / Tablet Card View --}}
            <div class="lg:hidden divide-y divide-white/10">
                @forelse($leads as $lead)
                @php
                    $leadStatus = $lead['status'] ?? 'new';
                    $leadStage = $lead['lead_stage'] ?? 'new';
                    $statusColors = [
                        'new'      => 'bg-brand-blue/15 text-brand-blue border-brand-blue/30',
                        'read'     => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                        'replied'  => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                        'archived' => 'bg-white/5 text-brand-muted border-white/10',
                    ];
                    $stageColors = [
                        'new'       => 'bg-brand-blue/15 text-brand-blue border-brand-blue/40',
                        'hot'       => 'bg-orange-500/15 text-orange-400 border-orange-500/40',
                        'warm'      => 'bg-amber-500/15 text-amber-300 border-amber-500/40',
                        'cold'      => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/40',
                        'follow_up' => 'bg-purple-500/15 text-purple-300 border-purple-500/40',
                        'converted' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/40',
                        'lost'      => 'bg-red-500/15 text-red-400 border-red-500/40',
                    ];
                    $badgeClass = $statusColors[$leadStatus] ?? $statusColors['new'];
                    $stageClass = $stageColors[$leadStage] ?? $stageColors['warm'];
                    $followupEnabled = array_key_exists('followup_enabled', $lead) ? (bool) $lead['followup_enabled'] : true;
                    $followupInterval = (int) ($lead['followup_interval_minutes'] ?? 2880);
                    $followupCount = (int) ($lead['followup_count'] ?? 0);
                    $nextFollowup = !empty($lead['next_followup_at']) ? \Illuminate\Support\Carbon::parse($lead['next_followup_at']) : null;
                    $timerOptions = [
                        1     => '1 Min',
                        5     => '5 Mins',
                        15    => '15 Mins',
                        60    => '1 Hour',
                        360   => '6 Hours',
                        1440  => '1 Day',
                        2880  => '2 Days',
                        4320  => '3 Days',
                        10080 => '7 Days',
                    ];
                    $createdAtFormatted = !empty($lead['created_at']) ? \Illuminate\Support\Carbon::parse($lead['created_at']) : null;
                    $leadPayload = [
                        'id'            => $lead['id'],
                        'name'          => $lead['name'] ?? '',
                        'email'         => $lead['email'] ?? '',
                        'phone'         => $lead['phone'] ?? null,
                        'form_source'   => $lead['form_source'] ?? 'Website Form',
                        'form_type'     => $lead['form_type'] ?? 'contact',
                        'source_url'    => $lead['source_url'] ?? null,
                        'service'       => $lead['service'] ?? null,
                        'budget'        => $lead['budget'] ?? null,
                        'website_url'   => $lead['website_url'] ?? null,
                        'business_type' => $lead['business_type'] ?? null,
                        'message'       => $lead['message'] ?? null,
                        'status'        => $leadStatus,
                        'notes'         => $lead['notes'] ?? null,
                        'ip_address'    => $lead['ip_address'] ?? null,
                        'created_at'    => $createdAtFormatted?->format('M d, Y h:i A'),
                    ];
                @endphp
                <div class="p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-white text-base">{{ $lead['name'] ?? '' }}</div>
                            <a href="mailto:{{ $lead['email'] ?? '' }}" class="text-brand-blue hover:underline text-xs block">{{ $lead['email'] ?? '' }}</a>
                            @if(!empty($lead['phone']))
                            <div class="text-xs text-brand-muted">{{ $lead['phone'] }}</div>
                            @endif
                        </div>
                        <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-medium bg-brand-gold/15 text-brand-gold border border-brand-gold/30">
                            {{ $lead['form_source'] ?? 'Website Form' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @if(!empty($lead['service']))
                        <span class="px-2 py-0.5 rounded bg-white/5 text-gray-300 text-xs">{{ $lead['service'] }}</span>
                        @endif
                        @if(!empty($lead['budget']))
                        <span class="px-2 py-0.5 rounded bg-white/5 text-gray-300 text-xs">{{ $lead['budget'] }}</span>
                        @endif
                        @if(!empty($lead['business_type']))
                        <span class="px-2 py-0.5 rounded bg-white/5 text-gray-300 text-xs">{{ $lead['business_type'] }}</span>
                        @endif
                    </div>

                    @if(!empty($lead['message']))
                    <p class="text-xs text-gray-300 line-clamp-2">{{ $lead['message'] }}</p>
                    @endif

                    <div class="grid grid-cols-2 gap-2">
                        <form action="{{ route('portal.leads.stage', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <select name="lead_stage" onchange="this.form.submit()"
                                    class="w-full text-xs font-semibold rounded-lg px-2.5 py-2 border outline-none bg-brand-black {{ $stageClass }}">
                                <option value="new" {{ $leadStage === 'new' ? 'selected' : '' }}>New</option>
                                <option value="hot" {{ $leadStage === 'hot' ? 'selected' : '' }}>Hot</option>
                                <option value="warm" {{ $leadStage === 'warm' ? 'selected' : '' }}>Warm</option>
                                <option value="cold" {{ $leadStage === 'cold' ? 'selected' : '' }}>Cold</option>
                                <option value="follow_up" {{ $leadStage === 'follow_up' ? 'selected' : '' }}>Follow-Up</option>
                                <option value="converted" {{ $leadStage === 'converted' ? 'selected' : '' }}>Converted</option>
                                <option value="lost" {{ $leadStage === 'lost' ? 'selected' : '' }}>Lost</option>
                            </select>
                        </form>
                        <form action="{{ route('portal.leads.status', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <select name="status" onchange="this.form.submit()"
                                    class="w-full text-xs font-medium rounded-lg px-2.5 py-2 border outline-none bg-brand-black {{ $badgeClass }}">
                                @foreach(['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'] as $key => $label)
                                <option value="{{ $key }}" {{ $leadStatus === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex items-center gap-1.5">
                            <form action="{{ route('portal.leads.followup.toggle', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="px-2.5 py-1.5 rounded-lg border text-xs font-medium {{ $followupEnabled ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' : 'bg-white/5 border-white/10 text-brand-muted' }}">
                                    {{ $followupEnabled ? 'Auto: ON' : 'Paused' }} ({{ $followupCount }})
                                </button>
                            </form>
                            <form action="{{ route('portal.leads.followup.timer', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <select name="followup_interval_minutes" onchange="this.form.submit()"
                                        class="text-xs rounded-lg px-2 py-1.5 border border-white/10 bg-brand-black text-white outline-none">
                                    @foreach($timerOptions as $mins => $optLabel)
                                    <option value="{{ $mins }}" {{ $followupInterval === $mins ? 'selected' : '' }}>Every {{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                        <span class="text-[11px] text-brand-muted">{{ $createdAtFormatted?->format('M d, Y h:i A') }}</span>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button"
                                @click='selectedLead = @json($leadPayload)'
                                class="flex-1 px-3 py-2 rounded-lg bg-brand-blue/15 text-brand-blue text-xs font-medium text-center">
                            View
                        </button>
                        <form action="{{ route('portal.leads.followup.send', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full px-3 py-2 rounded-lg bg-purple-500/15 text-purple-300 text-xs font-medium">
                                Follow-Up Reminder
                            </button>
                        </form>
                        <form action="{{ route('portal.leads.destroy', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST"
                              onsubmit="return confirm('Remove this lead permanently?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-2 rounded-lg bg-red-500/10 text-red-400 text-xs font-medium">
                                Remove
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="py-12 px-4 text-center text-brand-muted text-sm">
                    No form submissions found yet. When any visitor submits a form on your website, it will appear here automatically.
                </div>
                @endforelse
            </div>

            {{-- Desktop Table View --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-white/10 bg-brand-dark/80 text-brand-muted font-grotesk text-xs uppercase tracking-wider">
                            <th class="py-3.5 px-4">Person</th>
                            <th class="py-3.5 px-4">Form Source</th>
                            <th class="py-3.5 px-4">Inquiry Details</th>
                            <th class="py-3.5 px-4">Stage / Status</th>
                            <th class="py-3.5 px-4">Follow-Up Timer</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 text-sm">
                        @forelse($leads as $lead)
                        @php
                            $leadStatus = $lead['status'] ?? 'new';
                            $statusColors = [
                                'new'      => 'bg-brand-blue/15 text-brand-blue border-brand-blue/30',
                                'read'     => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                                'replied'  => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                                'archived' => 'bg-white/5 text-brand-muted border-white/10',
                            ];
                            $badgeClass = $statusColors[$leadStatus] ?? $statusColors['new'];
                            $createdAtFormatted = !empty($lead['created_at']) ? \Illuminate\Support\Carbon::parse($lead['created_at']) : null;
                            $leadPayload = [
                                'id'            => $lead['id'],
                                'name'          => $lead['name'] ?? '',
                                'email'         => $lead['email'] ?? '',
                                'phone'         => $lead['phone'] ?? null,
                                'form_source'   => $lead['form_source'] ?? 'Website Form',
                                'form_type'     => $lead['form_type'] ?? 'contact',
                                'source_url'    => $lead['source_url'] ?? null,
                                'service'       => $lead['service'] ?? null,
                                'budget'        => $lead['budget'] ?? null,
                                'website_url'   => $lead['website_url'] ?? null,
                                'business_type' => $lead['business_type'] ?? null,
                                'message'       => $lead['message'] ?? null,
                                'status'        => $leadStatus,
                                'notes'         => $lead['notes'] ?? null,
                                'ip_address'    => $lead['ip_address'] ?? null,
                                'created_at'    => $createdAtFormatted?->format('M d, Y h:i A'),
                            ];
                        @endphp
                        <tr class="hover:bg-white/[0.02] transition">
                            <td class="py-4 px-4 align-top">
                                <div class="font-semibold text-white">{{ $lead['name'] ?? '' }}</div>
                                <a href="mailto:{{ $lead['email'] ?? '' }}" class="text-brand-blue hover:underline text-xs block mt-0.5">{{ $lead['email'] ?? '' }}</a>
                                @if(!empty($lead['phone']))
                                <div class="text-xs text-brand-muted mt-0.5">{{ $lead['phone'] }}</div>
                                @endif
                            </td>
                            <td class="py-4 px-4 align-top">
                                <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-medium bg-brand-gold/15 text-brand-gold border border-brand-gold/30">
                                    {{ $lead['form_source'] ?? 'Website Form' }}
                                </span>
                                <div class="text-[11px] text-brand-muted uppercase tracking-wider mt-1">
                                    Type: {{ $lead['form_type'] ?? 'contact' }}
                                </div>
                            </td>
                            <td class="py-4 px-4 align-top max-w-sm">
                                <div class="flex flex-wrap gap-1.5 mb-1.5">
                                    @if(!empty($lead['service']))
                                    <span class="px-2 py-0.5 rounded bg-white/5 text-gray-300 text-xs">{{ $lead['service'] }}</span>
                                    @endif
                                    @if(!empty($lead['budget']))
                                    <span class="px-2 py-0.5 rounded bg-white/5 text-gray-300 text-xs">{{ $lead['budget'] }}</span>
                                    @endif
                                    @if(!empty($lead['business_type']))
                                    <span class="px-2 py-0.5 rounded bg-white/5 text-gray-300 text-xs">{{ $lead['business_type'] }}</span>
                                    @endif
                                </div>
                                @if(!empty($lead['website_url']))
                                <a href="{{ $lead['website_url'] }}" target="_blank" rel="noopener noreferrer" class="text-xs text-brand-blue hover:underline block mb-1 truncate">
                                    {{ $lead['website_url'] }}
                                </a>
                                @endif
                                <p class="text-xs text-gray-300 line-clamp-2">{{ $lead['message'] ?? '' }}</p>
                            </td>
                            @php
                                $leadStage = $lead['lead_stage'] ?? 'new';
                                $stageColors = [
                                    'new'       => 'bg-brand-blue/15 text-brand-blue border-brand-blue/40',
                                    'hot'       => 'bg-orange-500/15 text-orange-400 border-orange-500/40',
                                    'warm'      => 'bg-amber-500/15 text-amber-300 border-amber-500/40',
                                    'cold'      => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/40',
                                    'follow_up' => 'bg-purple-500/15 text-purple-300 border-purple-500/40',
                                    'converted' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/40',
                                    'lost'      => 'bg-red-500/15 text-red-400 border-red-500/40',
                                ];
                                $stageClass = $stageColors[$leadStage] ?? $stageColors['warm'];
                                $followupEnabled = array_key_exists('followup_enabled', $lead) ? (bool) $lead['followup_enabled'] : true;
                                $followupInterval = (int) ($lead['followup_interval_minutes'] ?? 2880);
                                $followupCount = (int) ($lead['followup_count'] ?? 0);
                                $nextFollowup = !empty($lead['next_followup_at']) ? \Illuminate\Support\Carbon::parse($lead['next_followup_at']) : null;
                                $timerOptions = [
                                    1     => '1 Min',
                                    5     => '5 Mins',
                                    15    => '15 Mins',
                                    60    => '1 Hour',
                                    360   => '6 Hours',
                                    1440  => '1 Day',
                                    2880  => '2 Days',
                                    4320  => '3 Days',
                                    10080 => '7 Days',
                                ];
                            @endphp
                            <td class="py-4 px-4 align-top space-y-2">
                                <form action="{{ route('portal.leads.stage', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select name="lead_stage" onchange="this.form.submit()"
                                            class="w-full text-xs font-semibold rounded-lg px-2.5 py-1.5 border outline-none cursor-pointer bg-brand-black {{ $stageClass }}">
                                        <option value="new" {{ $leadStage === 'new' ? 'selected' : '' }}>New</option>
                                        <option value="hot" {{ $leadStage === 'hot' ? 'selected' : '' }}>Hot</option>
                                        <option value="warm" {{ $leadStage === 'warm' ? 'selected' : '' }}>Warm</option>
                                        <option value="cold" {{ $leadStage === 'cold' ? 'selected' : '' }}>Cold</option>
                                        <option value="follow_up" {{ $leadStage === 'follow_up' ? 'selected' : '' }}>Follow-Up</option>
                                        <option value="converted" {{ $leadStage === 'converted' ? 'selected' : '' }}>Converted</option>
                                        <option value="lost" {{ $leadStage === 'lost' ? 'selected' : '' }}>Lost</option>
                                    </select>
                                </form>
                                <form action="{{ route('portal.leads.status', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()"
                                            class="w-full text-xs font-medium rounded-lg px-2.5 py-1.5 border outline-none cursor-pointer bg-brand-black {{ $badgeClass }}">
                                        @foreach(['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'] as $key => $label)
                                        <option value="{{ $key }}" {{ $leadStatus === $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="py-4 px-4 align-top text-xs whitespace-nowrap space-y-1.5">
                                <div class="flex items-center gap-1.5">
                                    <form action="{{ route('portal.leads.followup.toggle', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                class="px-2 py-1 rounded-lg border text-xs font-medium transition {{ $followupEnabled ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400 hover:bg-emerald-500/25' : 'bg-white/5 border-white/10 text-brand-muted hover:text-white' }}">
                                            {{ $followupEnabled ? 'ON' : 'PAUSED' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('portal.leads.followup.timer', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <select name="followup_interval_minutes" onchange="this.form.submit()"
                                                class="text-xs rounded-lg px-2 py-1 border border-white/10 bg-brand-black text-white outline-none cursor-pointer">
                                            @foreach($timerOptions as $mins => $optLabel)
                                            <option value="{{ $mins }}" {{ $followupInterval === $mins ? 'selected' : '' }}>Every {{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                                <div class="text-[11px] text-brand-muted">
                                    Sent: <span class="text-white font-medium">{{ $followupCount }}</span>
                                    @if($followupEnabled && $nextFollowup)
                                        &middot; Next: {{ $nextFollowup->format('M d, h:i A') }}
                                    @endif
                                </div>
                                <div class="text-[11px] text-brand-muted">
                                    Rcvd: {{ $createdAtFormatted?->format('M d, h:i A') }}
                                </div>
                            </td>
                            <td class="py-4 px-4 align-top text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click='selectedLead = @json($leadPayload)'
                                            class="px-2.5 py-1.5 rounded-lg bg-brand-blue/15 hover:bg-brand-blue/25 text-brand-blue text-xs font-medium transition">
                                        View
                                    </button>
                                    <form action="{{ route('portal.leads.followup.send', ['token' => $nextToken, 'lead' => $lead['id']]) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-purple-500/15 hover:bg-purple-500/25 text-purple-300 text-xs font-medium transition"
                                                title="Send Follow-Up Reminder Now">
                                            Follow-Up Reminder
                                        </button>
                                    </form>
                                    <form action="{{ route('portal.leads.destroy', ['token' => $nextToken, 'lead' => $lead['id']]) }}"
                                          method="POST"
                                          onsubmit="return confirm('Remove this lead permanently?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-400 text-xs font-medium transition">
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-brand-muted">
                                No form submissions found yet. When any visitor submits a form on your website, it will appear here automatically.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($leads->hasPages())
            <div class="px-5 py-4 border-t border-white/10">
                {{ $leads->links() }}
            </div>
            @endif
        </section>
    </main>

    {{-- LEAD DETAIL MODAL --}}
    <div x-show="selectedLead" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4"
         @keydown.escape.window="selectedLead = null">
        <div class="bg-brand-card border border-white/15 rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl max-h-[90vh] overflow-y-auto"
             @click.away="selectedLead = null">
            <div class="flex items-start justify-between gap-4 border-b border-white/10 pb-4 mb-5">
                <div>
                    <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-medium bg-brand-gold/15 text-brand-gold border border-brand-gold/30 mb-2"
                          x-text="selectedLead?.form_source"></span>
                    <h3 class="font-playfair text-2xl font-bold text-white" x-text="selectedLead?.name"></h3>
                    <p class="text-sm text-brand-blue" x-text="selectedLead?.email"></p>
                </div>
                <button type="button" @click="selectedLead = null" class="text-brand-muted hover:text-white text-xl leading-none">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm mb-5">
                <div class="bg-brand-black/60 rounded-xl p-3.5 border border-white/5">
                    <p class="text-xs text-brand-muted uppercase font-grotesk">Phone</p>
                    <p class="text-white mt-0.5" x-text="selectedLead?.phone || 'Not provided'"></p>
                </div>
                <div class="bg-brand-black/60 rounded-xl p-3.5 border border-white/5">
                    <p class="text-xs text-brand-muted uppercase font-grotesk">Submitted At</p>
                    <p class="text-white mt-0.5" x-text="selectedLead?.created_at"></p>
                </div>
                <template x-if="selectedLead?.service">
                    <div class="bg-brand-black/60 rounded-xl p-3.5 border border-white/5">
                        <p class="text-xs text-brand-muted uppercase font-grotesk">Service</p>
                        <p class="text-white mt-0.5" x-text="selectedLead.service"></p>
                    </div>
                </template>
                <template x-if="selectedLead?.budget">
                    <div class="bg-brand-black/60 rounded-xl p-3.5 border border-white/5">
                        <p class="text-xs text-brand-muted uppercase font-grotesk">Budget</p>
                        <p class="text-white mt-0.5" x-text="selectedLead.budget"></p>
                    </div>
                </template>
                <template x-if="selectedLead?.business_type">
                    <div class="bg-brand-black/60 rounded-xl p-3.5 border border-white/5">
                        <p class="text-xs text-brand-muted uppercase font-grotesk">Business Type</p>
                        <p class="text-white mt-0.5" x-text="selectedLead.business_type"></p>
                    </div>
                </template>
                <template x-if="selectedLead?.website_url">
                    <div class="bg-brand-black/60 rounded-xl p-3.5 border border-white/5">
                        <p class="text-xs text-brand-muted uppercase font-grotesk">Website URL</p>
                        <a :href="selectedLead.website_url" target="_blank" class="text-brand-blue hover:underline mt-0.5 block truncate" x-text="selectedLead.website_url"></a>
                    </div>
                </template>
            </div>

            <div class="bg-brand-black/60 rounded-xl p-4 border border-white/5 mb-5">
                <p class="text-xs text-brand-muted uppercase font-grotesk mb-1.5">Message / Query</p>
                <p class="text-sm text-gray-200 whitespace-pre-line" x-text="selectedLead?.message || 'No message provided.'"></p>
            </div>

            <div class="text-xs text-brand-muted flex flex-wrap justify-between gap-2 mb-5">
                <span>Source URL: <span class="text-gray-300" x-text="selectedLead?.source_url || 'N/A'"></span></span>
                <span>IP: <span class="text-gray-300" x-text="selectedLead?.ip_address || 'N/A'"></span></span>
            </div>

            <form :action="'{{ url('/desk/' . $nextToken . '/leads') }}/' + selectedLead?.id + '/status'" method="POST" class="space-y-3 border-t border-white/10 pt-4">
                @csrf
                @method('PATCH')
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select name="status" :value="selectedLead?.status"
                            class="bg-brand-black border border-white/10 rounded-xl px-3 py-2.5 text-sm text-white outline-none">
                        <option value="new">New</option>
                        <option value="read">Read</option>
                        <option value="replied">Replied</option>
                        <option value="archived">Archived</option>
                    </select>
                    <input type="text" name="notes" :value="selectedLead?.notes || ''" placeholder="Internal note (optional)..."
                           class="sm:col-span-2 bg-brand-black border border-white/10 rounded-xl px-3 py-2.5 text-sm text-white outline-none">
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" @click="selectedLead = null" class="px-4 py-2 rounded-xl bg-white/5 text-sm text-brand-muted hover:text-white">Close</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-brand-blue hover:bg-brand-blue-hover text-sm font-semibold text-white">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
