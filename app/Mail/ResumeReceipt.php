<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Resume;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Automatic reply to someone who sent the Resume form. Like ContactReceipt,
 * it repeats nothing they wrote except their letters-only first name.
 */
final class ResumeReceipt extends Mailable
{
    /**
     * @param  array<string, mixed>  $site  resolved site content (SiteContent::resolve())
     */
    public function __construct(public readonly Resume $resume, public readonly array $site) {}

    public function envelope(): Envelope
    {
        $office = (string) ($this->site['contact']['email'] ?? '');

        return new Envelope(
            subject: 'We have received your resume – '.$this->site['name'],
            // A reply from the applicant reaches the school office, not no-reply@.
            replyTo: filter_var($office, FILTER_VALIDATE_EMAIL) ? [new Address($office, (string) $this->site['name'])] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.resume.receipt',
            text: 'mail.resume.receipt-text',
            with: MailData::forResume($this->resume, $this->site),
        );
    }
}
