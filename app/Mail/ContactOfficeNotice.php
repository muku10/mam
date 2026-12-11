<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the school office for each Contact Us message. Reply-To is the
 * visitor, so pressing "Reply" answers them. Every header value was
 * validated as single-line (strict email, letters-only names, no CR/LF in
 * the subject); the body is escaped by Blade.
 */
final class ContactOfficeNotice extends Mailable
{
    /**
     * @param  array<string, mixed>  $site  resolved site content (SiteContent::resolve())
     */
    public function __construct(
        public readonly ContactMessage $contact,
        public readonly array $site,
        public readonly bool $receiptSent,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New website enquiry: '.$this->contact->subject,
            replyTo: [new Address($this->contact->email, $this->contact->full_name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact.office',
            text: 'mail.contact.office-text',
            with: MailData::forContact($this->contact, $this->site) + [
                'receiptSent' => $this->receiptSent,
                'adminUrl' => route('admin.messages.show', $this->contact),
                'replyUrl' => 'mailto:'.rawurlencode($this->contact->email).'?subject='.rawurlencode('Re: '.$this->contact->subject),
            ],
        );
    }
}
