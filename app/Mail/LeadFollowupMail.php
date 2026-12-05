<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeadFollowupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $lead)
    {
    }

    public function envelope(): Envelope
    {
        $name = $this->lead['name'] ?? 'there';
        $service = $this->lead['service'] ?? ($this->lead['business_type'] ?? 'your project');

        return new Envelope(
            subject: "Quick Follow-Up on {$service} | Codemir IT Experts ({$name})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.lead-followup',
        );
    }
}
