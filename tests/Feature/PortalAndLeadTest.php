<?php

namespace Tests\Feature;

use App\Mail\LeadFollowupMail;
use App\Services\JsonLeadStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PortalAndLeadTest extends TestCase
{
    private string $tempDir;
    private string $leadsFile;
    private string $tokensFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = storage_path('framework/testing/portal_' . uniqid());
        mkdir($this->tempDir, 0755, true);

        $this->leadsFile = $this->tempDir . '/leads.json';
        $this->tokensFile = $this->tempDir . '/tokens.json';

        config()->set('portal.leads_file', $this->leadsFile);
        config()->set('portal.tokens_file', $this->tokensFile);
        config()->set('portal.email', 'owner@codemiritexpert.online');
        config()->set('portal.password', 'SecretPass!2026');
        config()->set('portal.password_hash', null);
        config()->set('honeypot.enabled', false);
        config()->set('services.turnstile.secret_key', 'test-turnstile-secret');
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);
        RateLimiter::clear('public-forms|127.0.0.1');
    }

    protected function tearDown(): void
    {
        @unlink($this->leadsFile);
        @unlink($this->tokensFile);
        @rmdir($this->tempDir);

        parent::tearDown();
    }

    public function test_all_forms_capture_leads_into_json_with_exact_form_source(): void
    {
        Mail::fake();

        $this->post(route('contact.send'), [
            'form_source'           => 'Contact Page',
            'name'                  => 'Alice Johnson',
            'email'                 => 'alice@gmail.com',
            'phone'                 => '+1 555 123 4567',
            'service'               => 'Web App',
            'budget'                => '$1000–$3000',
            'description'           => 'We need a custom Laravel SaaS platform built for our team.',
            'cf-turnstile-response' => 'valid-token',
        ])->assertSessionHas('success');

        $this->post(route('contact.audit'), [
            'form_source'           => 'Home - Free Website Audit',
            'name'                  => 'Bob Builder',
            'email'                 => 'bob@gmail.com',
            'website_url'           => 'https://builder.io',
            'business_type'         => 'SaaS / Tech',
            'cf-turnstile-response' => 'valid-token',
        ])->assertSessionHas('audit_success');

        $store = new JsonLeadStore($this->leadsFile);
        $leads = $store->all();

        $this->assertCount(2, $leads);
        $this->assertSame('Bob Builder', $leads[0]['name']);
        $this->assertSame('Home - Free Website Audit', $leads[0]['form_source']);
        $this->assertSame('audit', $leads[0]['form_type']);
        $this->assertSame('https://builder.io', $leads[0]['website_url']);

        $this->assertSame('Alice Johnson', $leads[1]['name']);
        $this->assertSame('Contact Page', $leads[1]['form_source']);
        $this->assertSame('Web App', $leads[1]['service']);
    }

    public function test_portal_url_has_no_admin_keyword_rotates_on_every_reload_and_never_reuses_hash(): void
    {
        Mail::fake();

        // Seed a lead first
        $this->post(route('contact.send'), [
            'form_source'           => 'Landing - Clinic Website',
            'name'                  => 'Dr. Sarah',
            'email'                 => 'sarah@gmail.com',
            'service'               => 'Website',
            'budget'                => '$1000–$3000',
            'description'           => 'Looking to redesign our dental clinic website with online booking.',
            'cf-turnstile-response' => 'valid-token',
        ]);

        // Unauthenticated access to any /desk/{hash} must redirect to /vault-access
        $unauth = $this->get('/desk/' . str_repeat('a', 48));
        $unauth->assertRedirect(route('portal.login'));

        // Login via /vault-access (no "admin" in URL)
        $loginResponse = $this->post(route('portal.login.submit'), [
            'email'    => 'owner@codemiritexpert.online',
            'password' => 'SecretPass!2026',
        ]);

        $redirectUrl1 = $loginResponse->headers->get('Location');
        $this->assertNotNull($redirectUrl1);
        $this->assertStringNotContainsStringIgnoringCase('admin', $redirectUrl1);
        $this->assertMatchesRegularExpression('#/desk/[a-f0-9]{48}$#', $redirectUrl1);

        preg_match('#/desk/([a-f0-9]{48})$#', $redirectUrl1, $m1);
        $token1 = $m1[1];

        // First load of dashboard using token1
        $page1 = $this->get($redirectUrl1);
        $page1->assertStatus(200);
        $page1->assertSee('Dr. Sarah');
        $page1->assertSee('Landing - Clinic Website');
        $page1->assertSee('sarah@gmail.com');

        // Session must now hold a brand-new token2 != token1
        $token2 = session('portal_active_token');
        $this->assertNotEmpty($token2);
        $this->assertNotSame($token1, $token2);

        // Reloading with token2 succeeds and rotates to token3
        $page2 = $this->get('/desk/' . $token2);
        $page2->assertStatus(200);
        $token3 = session('portal_active_token');
        $this->assertNotEmpty($token3);
        $this->assertNotSame($token2, $token3);
        $this->assertNotSame($token1, $token3);

        // Updating lead status with token3 rotates to token4
        $updateResponse = $this->patch('/desk/' . $token3 . '/leads/1/status', [
            'status' => 'replied',
            'notes'  => 'Sent proposal email.',
        ]);
        $token4 = session('portal_active_token');
        $this->assertNotEmpty($token4);
        $this->assertNotSame($token3, $token4);
        $updateResponse->assertRedirect('/desk/' . $token4);

        // Replaying already-used token1 MUST be rejected and invalidate the session
        $replay = $this->get('/desk/' . $token1);
        $replay->assertRedirect(route('portal.login'));
        $this->assertNull(session('portal_active_token'));

        // Verify all 4 tokens are permanently recorded in tokens.json so they can never be regenerated
        $tokensData = json_decode((string) file_get_contents($this->tokensFile), true);
        $this->assertArrayHasKey($token1, $tokensData['used_hashes']);
        $this->assertArrayHasKey($token2, $tokensData['used_hashes']);
        $this->assertArrayHasKey($token3, $tokensData['used_hashes']);
        $this->assertArrayHasKey($token4, $tokensData['used_hashes']);
    }

    public function test_lead_stages_auto_two_day_followups_and_remove_button(): void
    {
        Mail::fake();

        $store = new JsonLeadStore($this->leadsFile);

        // Lead 1: due for 2-day follow-up
        $lead1 = $store->create([
            'form_source'      => 'Contact Page',
            'name'             => 'Hot Lead',
            'email'            => 'hot@example.com',
            'service'          => 'Web App',
            'lead_stage'       => 'hot',
            'followup_enabled' => true,
            'next_followup_at' => Carbon::now()->subHour()->toIso8601String(),
        ]);

        // Lead 2: converted -> must NOT receive automatic follow-ups
        $lead2 = $store->create([
            'form_source'      => 'Home - Contact Form',
            'name'             => 'Converted Lead',
            'email'            => 'converted@example.com',
            'lead_stage'       => 'converted',
            'followup_enabled' => false,
            'next_followup_at' => Carbon::now()->subDay()->toIso8601String(),
        ]);

        // Run scheduled command
        $this->artisan('portal:send-followups')->assertExitCode(0);

        Mail::assertSent(LeadFollowupMail::class, 1);
        Mail::assertSent(LeadFollowupMail::class, fn (LeadFollowupMail $mail) => $mail->hasTo('hot@example.com'));

        $updatedLead1 = $store->find($lead1['id']);
        $this->assertSame(1, $updatedLead1['followup_count']);
        $this->assertTrue(Carbon::parse($updatedLead1['next_followup_at'])->greaterThan(Carbon::now()->addDay()));

        // Login and test UI actions: stage change, manual follow-up reminder, remove
        $loginResponse = $this->post(route('portal.login.submit'), [
            'email'    => 'owner@codemiritexpert.online',
            'password' => 'SecretPass!2026',
        ]);
        preg_match('#/desk/([a-f0-9]{48})$#', (string) $loginResponse->headers->get('Location'), $m);
        $token = $m[1];

        // Change stage to cold (keeps auto follow-up enabled)
        $this->patch("/desk/{$token}/leads/{$lead1['id']}/stage", ['lead_stage' => 'cold']);
        $this->assertSame('cold', $store->find($lead1['id'])['lead_stage']);
        $this->assertTrue($store->find($lead1['id'])['followup_enabled']);

        // Send manual Follow-Up Reminder from dashboard
        $token = session('portal_active_token');
        $this->post("/desk/{$token}/leads/{$lead1['id']}/followup-send");
        $this->assertSame(2, $store->find($lead1['id'])['followup_count']);

        // Set custom follow-up timer to 1 minute
        $token = session('portal_active_token');
        $this->patch("/desk/{$token}/leads/{$lead1['id']}/followup-timer", ['followup_interval_minutes' => 1]);
        $reloadedLead1 = $store->find($lead1['id']);
        $this->assertSame(1, $reloadedLead1['followup_interval_minutes']);
        $this->assertTrue(Carbon::parse($reloadedLead1['next_followup_at'])->lessThanOrEqualTo(Carbon::now()->addMinutes(2)));

        // Change stage to lost -> automatically pauses follow-up
        $token = session('portal_active_token');
        $this->patch("/desk/{$token}/leads/{$lead1['id']}/stage", ['lead_stage' => 'lost']);
        $this->assertSame('lost', $store->find($lead1['id'])['lead_stage']);
        $this->assertFalse($store->find($lead1['id'])['followup_enabled']);

        // Remove lead2
        $token = session('portal_active_token');
        $this->delete("/desk/{$token}/leads/{$lead2['id']}");
        $this->assertNull($store->find($lead2['id']));
    }

    public function test_dashboard_paginates_after_20_leads(): void
    {
        $store = new JsonLeadStore($this->leadsFile);

        for ($i = 1; $i <= 22; $i++) {
            $store->create([
                'form_source' => 'Contact Page',
                'name'        => "Lead User {$i}",
                'email'       => "lead{$i}@example.com",
            ]);
        }

        $loginResponse = $this->post(route('portal.login.submit'), [
            'email'    => 'owner@codemiritexpert.online',
            'password' => 'SecretPass!2026',
        ]);
        preg_match('#/desk/([a-f0-9]{48})$#', (string) $loginResponse->headers->get('Location'), $m);
        $token = $m[1];

        $page1 = $this->get("/desk/{$token}");
        $page1->assertStatus(200);
        $page1->assertSee('lead22@example.com');
        $page1->assertDontSee('lead2@example.com');

        $token2 = session('portal_active_token');
        $page2 = $this->get("/desk/{$token2}?page=2");
        $page2->assertStatus(200);
        $page2->assertSee('lead2@example.com');
        $page2->assertSee('lead1@example.com');
    }
}
