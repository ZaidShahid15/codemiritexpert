<?php

namespace App\Services;

use App\Mail\LeadFollowupMail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class LeadFollowupService
{
    public function __construct(private JsonLeadStore $leadStore)
    {
    }

    /**
     * Send a follow-up email for a single lead and schedule the next one in 2 days.
     */
    public function sendForLead(array $lead): ?array
    {
        if (empty($lead['email'])) {
            return null;
        }

        Mail::to($lead['email'])->send(new LeadFollowupMail($lead));

        $now = Carbon::now();
        $intervalMinutes = max(1, (int) ($lead['followup_interval_minutes'] ?? 2880));

        return $this->leadStore->update((int) $lead['id'], [
            'followup_count'   => ((int) ($lead['followup_count'] ?? 0)) + 1,
            'last_followup_at' => $now->toIso8601String(),
            'next_followup_at' => $now->copy()->addMinutes($intervalMinutes)->toIso8601String(),
        ]);
    }

    /**
     * Process all leads due for their 2-day automatic follow-up.
     */
    public function sendDueFollowups(?Carbon $asOf = null): int
    {
        $sent = 0;

        foreach ($this->leadStore->dueForFollowup($asOf) as $lead) {
            try {
                if ($this->sendForLead($lead) !== null) {
                    $sent++;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $sent;
    }
}
