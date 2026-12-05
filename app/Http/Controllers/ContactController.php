<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactFormRequest;
use App\Mail\ContactConfirmationMail;
use App\Mail\ContactFormMail;
use App\Services\JsonLeadStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function __construct(private JsonLeadStore $leadStore)
    {
    }

    public function send(ContactFormRequest $request)
    {
        $validated = $request->validated();

        $this->leadStore->create([
            'form_source' => $validated['form_source'] ?? $this->inferFormSource($request),
            'form_type'   => 'contact',
            'source_url'  => $request->headers->get('referer') ?: $request->fullUrl(),
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'phone'       => $validated['phone'] ?? null,
            'service'     => $validated['service'],
            'budget'      => $validated['budget'],
            'message'     => $validated['description'],
            'status'      => 'new',
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
        ]);

        try {
            // Send notification email to admin
            Mail::to(env('CONTACT_MAIL_RECEIVER', '1zaidshaikh234@gmail.com'))->send(new ContactFormMail($validated));

            // Send confirmation receipt to user
            if (!empty($validated['email'])) {
                Mail::to($validated['email'])->send(new ContactConfirmationMail($validated));
            }
        } catch (\Throwable $e) {
            Log::warning('Contact email delivery failed, lead saved to JSON store.', [
                'error' => $e->getMessage(),
                'email' => $validated['email'],
            ]);
        }

        return back()->with('success', "Your message has been sent! We'll get back to you within 24 hours.");
    }

    public function audit(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255',
            'website_url'   => 'nullable|url|max:255',
            'business_type' => 'required|string|max:255',
            'form_source'   => 'nullable|string|max:120',
        ]);

        $this->leadStore->create([
            'form_source'   => $validated['form_source'] ?? 'Home - Free Website Audit',
            'form_type'     => 'audit',
            'source_url'    => $request->headers->get('referer') ?: $request->fullUrl(),
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'website_url'   => $validated['website_url'] ?? null,
            'business_type' => $validated['business_type'],
            'message'       => 'Free Website Audit Request' . (!empty($validated['website_url']) ? ' for ' . $validated['website_url'] : ''),
            'status'        => 'new',
            'ip_address'    => $request->ip(),
            'user_agent'    => $request->userAgent(),
        ]);

        $content = "New Free Website Audit Request\n\n";
        $content .= "Name: " . $validated['name'] . "\n";
        $content .= "Email: " . $validated['email'] . "\n";
        $content .= "Website URL: " . ($validated['website_url'] ?? 'Not provided') . "\n";
        $content .= "Business Type: " . $validated['business_type'] . "\n";

        try {
            Mail::raw($content, function ($message) use ($validated) {
                $message->to(env('CONTACT_MAIL_RECEIVER', '1zaidshaikh234@gmail.com'))
                        ->subject('New Website Audit Request from ' . $validated['name']);
            });
        } catch (\Throwable $e) {
            Log::warning('Audit email delivery failed, lead saved to JSON store.', [
                'error' => $e->getMessage(),
                'email' => $validated['email'],
            ]);
        }

        return back()->with('audit_success', "Thanks! We'll send your audit within 24 hours.");
    }

    private function inferFormSource(Request $request): string
    {
        $refererPath = parse_url((string) $request->headers->get('referer'), PHP_URL_PATH) ?? '';

        return match (true) {
            $refererPath === '/contact' => 'Contact Page',
            $refererPath === '/clinic-website-development' => 'Landing - Clinic Website',
            $refererPath === '/law-firm-website-development' => 'Landing - Law Firm Website',
            str_starts_with($refererPath, '/services/') => 'Service Detail Page',
            $refererPath === '/' || $refererPath === '' => 'Home - Contact Form',
            default => 'Website Form (' . $refererPath . ')',
        };
    }
}
