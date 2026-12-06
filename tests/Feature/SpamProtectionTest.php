<?php

namespace Tests\Feature;

use App\Services\JsonLeadStore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Honeypot\EncryptedTime;
use Tests\TestCase;

class SpamProtectionTest extends TestCase
{
    private string $tempDir;
    private string $leadsFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = storage_path('framework/testing/spam_' . uniqid());
        mkdir($this->tempDir, 0755, true);
        $this->leadsFile = $this->tempDir . '/leads.json';

        config()->set('portal.leads_file', $this->leadsFile);
        config()->set('honeypot.enabled', true);
        config()->set('honeypot.randomize_name_field_name', false);
        config()->set('honeypot.name_field_name', 'my_name');
        config()->set('honeypot.valid_from_field_name', 'valid_from');
        config()->set('honeypot.amount_of_seconds', 1);
        config()->set('services.turnstile.secret_key', 'test-turnstile-secret');

        RateLimiter::clear('public-forms|127.0.0.1');
        Mail::fake();
    }

    protected function tearDown(): void
    {
        @unlink($this->leadsFile);
        @rmdir($this->tempDir);

        parent::tearDown();
    }

    private function validHoneypotFields(): array
    {
        $timestamp = (string) EncryptedTime::create(now()->subSeconds(5));

        return [
            'my_name'    => '',
            'valid_from' => $timestamp,
        ];
    }

    public function test_honeypot_filled_is_blocked_and_no_lead_is_created(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);

        $response = $this->post(route('contact.send'), array_merge($this->validHoneypotFields(), [
            'my_name'               => 'bot-filled-value',
            'name'                  => 'Spam Bot',
            'email'                 => 'spam@gmail.com',
            'service'               => 'Website',
            'budget'                => 'Under $500',
            'description'           => 'Legitimate looking message text.',
            'cf-turnstile-response' => 'valid-token',
        ]));

        $response->assertStatus(200);
        $this->assertCount(0, (new JsonLeadStore($this->leadsFile))->all());
    }

    public function test_failed_turnstile_is_rejected_and_no_lead_is_created(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success'     => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        $response = $this->post(route('contact.send'), array_merge($this->validHoneypotFields(), [
            'name'                  => 'Real User',
            'email'                 => 'realuser@gmail.com',
            'service'               => 'Website',
            'budget'                => '$1000–$3000',
            'description'           => 'We need a custom web application for our business.',
            'cf-turnstile-response' => 'bad-token',
        ]));

        $response->assertSessionHasErrors('cf-turnstile-response');
        $this->assertCount(0, (new JsonLeadStore($this->leadsFile))->all());
    }

    public function test_rate_limit_blocks_after_3_submissions_in_10_minutes(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);

        $payload = array_merge($this->validHoneypotFields(), [
            'name'                  => 'Real User',
            'email'                 => 'realuser@gmail.com',
            'service'               => 'Website',
            'budget'                => '$1000–$3000',
            'description'           => 'We need a custom web application for our business.',
            'cf-turnstile-response' => 'valid-token',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('contact.send'), $payload)->assertSessionHas('success');
        }

        $fourth = $this->post(route('contact.send'), $payload);
        $fourth->assertSessionHasErrors('rate_limit');
        $this->assertCount(3, (new JsonLeadStore($this->leadsFile))->all());
    }

    public function test_link_and_keyword_spam_is_rejected_and_not_saved(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);

        $response = $this->post(route('contact.send'), array_merge($this->validHoneypotFields(), [
            'name'                  => 'Promo Bot',
            'email'                 => 'promo@gmail.com',
            'service'               => 'Website',
            'budget'                => 'Under $500',
            'description'           => 'Read the news and earn $50,000,000 per month at https://telegra.ph/test and https://bit.ly/abc',
            'cf-turnstile-response' => 'valid-token',
        ]));

        $response->assertSessionHasErrors('description');
        $this->assertCount(0, (new JsonLeadStore($this->leadsFile))->all());
    }

    public function test_disposable_email_domain_is_rejected(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);

        $response = $this->post(route('contact.send'), array_merge($this->validHoneypotFields(), [
            'name'                  => 'Temp User',
            'email'                 => 'test@mailinator.com',
            'service'               => 'Website',
            'budget'                => 'Under $500',
            'description'           => 'I want to build a website for my company.',
            'cf-turnstile-response' => 'valid-token',
        ]));

        $response->assertSessionHasErrors('description');
        $this->assertCount(0, (new JsonLeadStore($this->leadsFile))->all());
    }

    public function test_valid_submission_is_accepted_with_new_stage_and_followup_disabled(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);

        $response = $this->post(route('contact.send'), array_merge($this->validHoneypotFields(), [
            'form_source'           => 'Contact Page',
            'name'                  => 'John Smith',
            'email'                 => 'john@gmail.com',
            'service'               => 'Web App',
            'budget'                => '$1000–$3000',
            'description'           => 'Looking to build a custom Laravel CRM for our agency.',
            'cf-turnstile-response' => 'valid-token',
        ]));

        $response->assertSessionHas('success');

        $leads = (new JsonLeadStore($this->leadsFile))->all();
        $this->assertCount(1, $leads);
        $this->assertSame('new', $leads[0]['lead_stage']);
        $this->assertFalse($leads[0]['followup_enabled']);
        $this->assertNull($leads[0]['next_followup_at']);
    }

    public function test_scan_spam_leads_command_lists_without_deleting(): void
    {
        $store = new JsonLeadStore($this->leadsFile);
        $store->create([
            'form_source' => 'Contact Page',
            'name'        => 'Spammer',
            'email'       => 'spam@mailinator.com',
            'message'     => 'Earn $50,000,000 via https://telegra.ph/win',
        ]);
        $store->create([
            'form_source' => 'Contact Page',
            'name'        => 'Legit Client',
            'email'       => 'client@gmail.com',
            'message'     => 'Need a Laravel web app.',
        ]);

        $this->artisan('portal:scan-spam-leads')
            ->expectsOutputToContain('Found 1 suspected spam lead(s):')
            ->assertExitCode(0);

        $this->assertCount(2, $store->all());
    }
}
