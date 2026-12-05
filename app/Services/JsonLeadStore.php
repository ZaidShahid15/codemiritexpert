<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class JsonLeadStore
{
    private string $filePath;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?? config('portal.leads_file', storage_path('app/private/portal/leads.json'));
    }

    public function all(): array
    {
        $data = $this->readData();
        $leads = $data['leads'] ?? [];

        usort($leads, function (array $a, array $b) {
            $cmp = strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
            return $cmp !== 0 ? $cmp : ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0));
        });

        return $leads;
    }

    public function create(array $attributes): array
    {
        return $this->mutateData(function (array $data) use ($attributes) {
            $nextId = (int) ($data['last_id'] ?? 0) + 1;
            $now = Carbon::now()->toIso8601String();

            $lead = [
                'id'               => $nextId,
                'form_source'      => (string) ($attributes['form_source'] ?? 'Website Form'),
                'form_type'        => (string) ($attributes['form_type'] ?? 'contact'),
                'source_url'       => $attributes['source_url'] ?? null,
                'name'             => (string) ($attributes['name'] ?? ''),
                'email'            => (string) ($attributes['email'] ?? ''),
                'phone'            => $attributes['phone'] ?? null,
                'service'          => $attributes['service'] ?? null,
                'budget'           => $attributes['budget'] ?? null,
                'website_url'      => $attributes['website_url'] ?? null,
                'business_type'    => $attributes['business_type'] ?? null,
                'message'          => $attributes['message'] ?? null,
                'status'           => (string) ($attributes['status'] ?? 'new'),
                'lead_stage'                => (string) ($attributes['lead_stage'] ?? 'warm'),
                'followup_enabled'          => array_key_exists('followup_enabled', $attributes) ? (bool) $attributes['followup_enabled'] : true,
                'followup_interval_minutes' => (int) ($attributes['followup_interval_minutes'] ?? 2880),
                'followup_count'            => (int) ($attributes['followup_count'] ?? 0),
                'last_followup_at'          => $attributes['last_followup_at'] ?? null,
                'next_followup_at'          => $attributes['next_followup_at'] ?? Carbon::now()->addMinutes((int) ($attributes['followup_interval_minutes'] ?? 2880))->toIso8601String(),
                'notes'            => $attributes['notes'] ?? null,
                'ip_address'       => $attributes['ip_address'] ?? null,
                'user_agent'       => $attributes['user_agent'] ?? null,
                'read_at'          => null,
                'created_at'       => $now,
                'updated_at'       => $now,
            ];

            $data['last_id'] = $nextId;
            $data['leads'][] = $lead;

            return [$data, $lead];
        });
    }

    public function find(int $id): ?array
    {
        foreach ($this->readData()['leads'] ?? [] as $lead) {
            if ((int) ($lead['id'] ?? 0) === $id) {
                return $lead;
            }
        }

        return null;
    }

    public function update(int $id, array $attributes): ?array
    {
        return $this->mutateData(function (array $data) use ($id, $attributes) {
            $updated = null;

            foreach ($data['leads'] as &$lead) {
                if ((int) ($lead['id'] ?? 0) === $id) {
                    foreach ($attributes as $key => $value) {
                        $lead[$key] = $value;
                    }
                    $lead['updated_at'] = Carbon::now()->toIso8601String();
                    $updated = $lead;
                    break;
                }
            }
            unset($lead);

            return [$data, $updated];
        });
    }

    public function delete(int $id): bool
    {
        return $this->mutateData(function (array $data) use ($id) {
            $before = count($data['leads']);
            $data['leads'] = array_values(array_filter(
                $data['leads'],
                fn (array $lead) => (int) ($lead['id'] ?? 0) !== $id
            ));

            return [$data, count($data['leads']) < $before];
        });
    }

    public function dueForFollowup(?Carbon $asOf = null): array
    {
        $now = $asOf ?? Carbon::now();

        return array_values(array_filter($this->all(), function (array $lead) use ($now) {
            if (empty($lead['email'])) {
                return false;
            }

            $enabled = array_key_exists('followup_enabled', $lead) ? (bool) $lead['followup_enabled'] : true;
            if (!$enabled) {
                return false;
            }

            $stage = $lead['lead_stage'] ?? 'warm';
            if (in_array($stage, ['converted', 'lost'], true)) {
                return false;
            }

            if (($lead['status'] ?? 'new') === 'archived') {
                return false;
            }

            $nextAt = $lead['next_followup_at'] ?? null;
            if (empty($nextAt)) {
                return true;
            }

            return Carbon::parse($nextAt)->lessThanOrEqualTo($now);
        }));
    }

    private function ensureFile(): void
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!file_exists($this->filePath)) {
            file_put_contents(
                $this->filePath,
                json_encode(['last_id' => 0, 'leads' => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                LOCK_EX
            );
        }
    }

    private function readData(): array
    {
        $this->ensureFile();

        $handle = fopen($this->filePath, 'rb');
        if ($handle === false) {
            return ['last_id' => 0, 'leads' => []];
        }

        try {
            flock($handle, LOCK_SH);
            $contents = stream_get_contents($handle);
            $decoded = json_decode($contents ?: '', true);

            return is_array($decoded) ? array_merge(['last_id' => 0, 'leads' => []], $decoded) : ['last_id' => 0, 'leads' => []];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function mutateData(callable $callback)
    {
        $this->ensureFile();

        $handle = fopen($this->filePath, 'c+b');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open leads JSON store.');
        }

        try {
            flock($handle, LOCK_EX);
            $contents = stream_get_contents($handle);
            $decoded = json_decode($contents ?: '', true);
            $data = is_array($decoded) ? array_merge(['last_id' => 0, 'leads' => []], $decoded) : ['last_id' => 0, 'leads' => []];

            [$newData, $result] = $callback($data);

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($handle);

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
