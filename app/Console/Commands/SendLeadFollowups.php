<?php

namespace App\Console\Commands;

use App\Services\LeadFollowupService;
use Illuminate\Console\Command;

class SendLeadFollowups extends Command
{
    protected $signature = 'portal:send-followups';

    protected $description = 'Send automatic 2-day follow-up emails to active leads.';

    public function handle(LeadFollowupService $followupService): int
    {
        $count = $followupService->sendDueFollowups();
        $this->info("Sent {$count} follow-up email(s).");

        return self::SUCCESS;
    }
}
