<?php

namespace App\Http\Controllers;

use App\Services\JsonLeadStore;
use App\Services\LeadFollowupService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalDashboardController extends Controller
{
    public function __construct(
        private JsonLeadStore $leadStore,
        private LeadFollowupService $followupService
    ) {
    }

    public function index(Request $request, string $token)
    {
        $nextToken = (string) $request->attributes->get('portal_next_token');
        $allLeads = $this->leadStore->all();

        $stats = [
            'total'     => count($allLeads),
            'new'       => 0,
            'hot'       => 0,
            'cold'      => 0,
            'converted' => 0,
            'lost'      => 0,
        ];

        $sourceCounts = [];
        foreach ($allLeads as $lead) {
            if (($lead['status'] ?? 'new') === 'new') {
                $stats['new']++;
            }
            $stage = $lead['lead_stage'] ?? 'warm';
            if (isset($stats[$stage])) {
                $stats[$stage]++;
            }
            $src = $lead['form_source'] ?? 'Website Form';
            $sourceCounts[$src] = ($sourceCounts[$src] ?? 0) + 1;
        }
        arsort($sourceCounts);

        $formSources = collect($sourceCounts)->map(fn ($total, $name) => (object) [
            'form_source' => $name,
            'total'       => $total,
        ])->values();

        $search = strtolower(trim((string) $request->query('search', '')));
        $formSourceFilter = trim((string) $request->query('form_source', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $stageFilter = trim((string) $request->query('stage', ''));

        $filtered = array_values(array_filter($allLeads, function (array $lead) use ($search, $formSourceFilter, $statusFilter, $stageFilter) {
            if ($formSourceFilter !== '' && ($lead['form_source'] ?? '') !== $formSourceFilter) {
                return false;
            }
            if ($statusFilter !== '' && ($lead['status'] ?? 'new') !== $statusFilter) {
                return false;
            }
            if ($stageFilter !== '' && ($lead['lead_stage'] ?? 'warm') !== $stageFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $lead['name'] ?? '',
                    $lead['email'] ?? '',
                    $lead['phone'] ?? '',
                    $lead['form_source'] ?? '',
                    $lead['message'] ?? '',
                    $lead['service'] ?? '',
                    $lead['business_type'] ?? '',
                    $lead['lead_stage'] ?? '',
                ]));
                if (!str_contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        }));

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $slice = array_slice($filtered, ($page - 1) * $perPage, $perPage);
        $leads = new LengthAwarePaginator(
            $slice,
            count($filtered),
            $perPage,
            $page,
            ['path' => route('portal.dashboard', ['token' => $nextToken]), 'query' => $request->query()]
        );

        return view('portal.dashboard', [
            'leads'       => $leads,
            'stats'       => $stats,
            'formSources' => $formSources,
            'nextToken'   => $nextToken,
            'filters'     => [
                'search'      => $request->query('search', ''),
                'form_source' => $formSourceFilter,
                'status'      => $statusFilter,
                'stage'       => $stageFilter,
            ],
        ]);
    }

    public function updateStatus(Request $request, string $token, int $lead)
    {
        $nextToken = (string) $request->attributes->get('portal_next_token');

        $validated = $request->validate([
            'status' => 'required|in:new,read,replied,archived',
            'notes'  => 'nullable|string|max:2000',
        ]);

        $existing = $this->leadStore->find($lead);
        if (!$existing) {
            return redirect()
                ->route('portal.dashboard', ['token' => $nextToken])
                ->with('success', 'Lead not found.');
        }

        $updated = $this->leadStore->update($lead, [
            'status'  => $validated['status'],
            'notes'   => array_key_exists('notes', $validated) ? $validated['notes'] : ($existing['notes'] ?? null),
            'read_at' => $existing['read_at'] ?? ($validated['status'] !== 'new' ? Carbon::now()->toIso8601String() : null),
        ]);

        return redirect()
            ->route('portal.dashboard', ['token' => $nextToken])
            ->with('success', "Lead #{$lead} (" . ($updated['name'] ?? '') . ") updated to " . strtoupper($validated['status']) . '.');
    }

    public function updateStage(Request $request, string $token, int $lead)
    {
        $nextToken = (string) $request->attributes->get('portal_next_token');

        $validated = $request->validate([
            'lead_stage' => 'required|in:new,hot,warm,cold,follow_up,converted,lost',
        ]);

        $existing = $this->leadStore->find($lead);
        if (!$existing) {
            return redirect()
                ->route('portal.dashboard', ['token' => $nextToken])
                ->with('success', 'Lead not found.');
        }

        $stage = $validated['lead_stage'];
        $followupEnabled = !in_array($stage, ['converted', 'lost'], true);

        $this->leadStore->update($lead, [
            'lead_stage'       => $stage,
            'followup_enabled' => $followupEnabled,
        ]);

        $label = ucfirst(str_replace('_', '-', $stage));

        return redirect()
            ->route('portal.dashboard', ['token' => $nextToken])
            ->with('success', "Lead #{$lead} (" . ($existing['name'] ?? '') . ") marked as {$label}.");
    }

    public function toggleFollowup(Request $request, string $token, int $lead)
    {
        $nextToken = (string) $request->attributes->get('portal_next_token');
        $existing = $this->leadStore->find($lead);

        if (!$existing) {
            return redirect()
                ->route('portal.dashboard', ['token' => $nextToken])
                ->with('success', 'Lead not found.');
        }

        $currentlyEnabled = array_key_exists('followup_enabled', $existing) ? (bool) $existing['followup_enabled'] : true;
        $newEnabled = !$currentlyEnabled;
        $minutes = max(1, (int) ($existing['followup_interval_minutes'] ?? 2880));

        $this->leadStore->update($lead, [
            'followup_enabled' => $newEnabled,
            'next_followup_at' => $newEnabled && empty($existing['next_followup_at'])
                ? Carbon::now()->addMinutes($minutes)->toIso8601String()
                : ($existing['next_followup_at'] ?? null),
        ]);

        $stateText = $newEnabled ? 'enabled' : 'paused';

        return redirect()
            ->route('portal.dashboard', ['token' => $nextToken])
            ->with('success', "Auto follow-up reminder for " . ($existing['name'] ?? 'lead') . " {$stateText}.");
    }

    public function updateFollowupTimer(Request $request, string $token, int $lead)
    {
        $nextToken = (string) $request->attributes->get('portal_next_token');

        $validated = $request->validate([
            'followup_interval_minutes' => 'required|integer|in:1,5,15,60,360,1440,2880,4320,10080',
        ]);

        $existing = $this->leadStore->find($lead);
        if (!$existing) {
            return redirect()
                ->route('portal.dashboard', ['token' => $nextToken])
                ->with('success', 'Lead not found.');
        }

        $minutes = (int) $validated['followup_interval_minutes'];
        $stage = $existing['lead_stage'] ?? 'warm';
        $enable = !in_array($stage, ['converted', 'lost'], true);

        $this->leadStore->update($lead, [
            'followup_interval_minutes' => $minutes,
            'followup_enabled'          => $enable,
            'next_followup_at'          => Carbon::now()->addMinutes($minutes)->toIso8601String(),
        ]);

        $labels = [
            1 => '1 Minute',
            5 => '5 Minutes',
            15 => '15 Minutes',
            60 => '1 Hour',
            360 => '6 Hours',
            1440 => '1 Day',
            2880 => '2 Days',
            4320 => '3 Days',
            10080 => '7 Days',
        ];
        $label = $labels[$minutes] ?? "{$minutes} Mins";

        return redirect()
            ->route('portal.dashboard', ['token' => $nextToken])
            ->with('success', "Follow-up timer for " . ($existing['name'] ?? 'lead') . " set to every {$label}.");
    }

    public function sendFollowup(Request $request, string $token, int $lead)
    {
        $nextToken = (string) $request->attributes->get('portal_next_token');
        $existing = $this->leadStore->find($lead);

        if (!$existing) {
            return redirect()
                ->route('portal.dashboard', ['token' => $nextToken])
                ->with('success', 'Lead not found.');
        }

        try {
            $updated = $this->followupService->sendForLead($existing);
            $nextTime = !empty($updated['next_followup_at'])
                ? Carbon::parse($updated['next_followup_at'])->format('M d, h:i A')
                : 'scheduled';
            $msg = "Follow-up email sent to {$existing['email']}! Next automatic reminder: {$nextTime}.";
        } catch (\Throwable $e) {
            $msg = "Could not send email via mailer ({$e->getMessage()}), please check MAIL_* settings.";
        }

        return redirect()
            ->route('portal.dashboard', ['token' => $nextToken])
            ->with('success', $msg);
    }

    public function destroy(Request $request, string $token, int $lead)
    {
        $nextToken = (string) $request->attributes->get('portal_next_token');
        $existing = $this->leadStore->find($lead);
        $name = $existing['name'] ?? 'Lead';
        $this->leadStore->delete($lead);

        return redirect()
            ->route('portal.dashboard', ['token' => $nextToken])
            ->with('success', "Lead from {$name} removed.");
    }

    public function export(Request $request, string $token): StreamedResponse
    {
        $leads = $this->leadStore->all();
        $filename = 'leads-export-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($leads) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID', 'Form Source', 'Form Type', 'Name', 'Email', 'Phone',
                'Service', 'Budget', 'Website URL', 'Business Type',
                'Message', 'Status', 'Lead Stage', 'Auto Follow-Up', 'Follow-Ups Sent',
                'Next Follow-Up', 'Notes', 'Submitted At',
            ]);

            foreach ($leads as $lead) {
                fputcsv($handle, [
                    $lead['id'] ?? '',
                    $lead['form_source'] ?? '',
                    $lead['form_type'] ?? '',
                    $lead['name'] ?? '',
                    $lead['email'] ?? '',
                    $lead['phone'] ?? '',
                    $lead['service'] ?? '',
                    $lead['budget'] ?? '',
                    $lead['website_url'] ?? '',
                    $lead['business_type'] ?? '',
                    $lead['message'] ?? '',
                    $lead['status'] ?? '',
                    $lead['lead_stage'] ?? 'warm',
                    !empty($lead['followup_enabled']) ? 'Yes (2d)' : 'Paused',
                    $lead['followup_count'] ?? 0,
                    $lead['next_followup_at'] ?? '',
                    $lead['notes'] ?? '',
                    $lead['created_at'] ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
