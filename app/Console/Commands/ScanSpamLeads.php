<?php

namespace App\Console\Commands;

use App\Services\JsonLeadStore;
use App\Services\SpamDetector;
use Illuminate\Console\Command;

class ScanSpamLeads extends Command
{
    protected $signature = 'portal:scan-spam-leads {--delete : Prompt to delete the detected spam leads}';

    protected $description = 'Scan existing leads for spam links, keywords, and disposable email domains.';

    public function handle(JsonLeadStore $leadStore, SpamDetector $spamDetector): int
    {
        $leads = $leadStore->all();
        $flagged = [];

        foreach ($leads as $lead) {
            $result = $spamDetector->inspect(
                $lead['email'] ?? '',
                $lead['name'] ?? '',
                $lead['message'] ?? '',
                $lead['website_url'] ?? '',
                $lead['business_type'] ?? ''
            );

            if ($result['is_spam']) {
                $flagged[] = [
                    'id'          => $lead['id'],
                    'name'        => $lead['name'] ?? '',
                    'email'       => $lead['email'] ?? '',
                    'form_source' => $lead['form_source'] ?? '',
                    'reason'      => $result['reason'] ?? 'Spam rule matched',
                    'created_at'  => $lead['created_at'] ?? '',
                ];
            }
        }

        if (empty($flagged)) {
            $this->info('No spam leads detected.');
            return self::SUCCESS;
        }

        $this->warn('Found ' . count($flagged) . ' suspected spam lead(s):');
        $this->table(['ID', 'Name', 'Email', 'Form Source', 'Reason', 'Created At'], $flagged);

        if (!$this->option('delete')) {
            $this->line('Run with --delete to review and delete these leads.');
            return self::SUCCESS;
        }

        if (!$this->confirm('Are you sure you want to permanently delete these ' . count($flagged) . ' lead(s)?')) {
            $this->info('Aborted. No leads were deleted.');
            return self::SUCCESS;
        }

        $deleted = 0;
        foreach ($flagged as $item) {
            if ($leadStore->delete((int) $item['id'])) {
                $deleted++;
            }
        }

        $this->info("Deleted {$deleted} spam lead(s).");

        return self::SUCCESS;
    }
}
