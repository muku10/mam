<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Automatic reply to a visitor who used the Contact Us form.
 *
 * Anyone can type any address into the form, so this email repeats nothing
 * the visitor wrote except their letters-only first name: the school's mail
 * server can't be used to deliver someone else's text to a stranger.
 */
final class ContactReceipt extends Mailable
{
    /**
     * @param  array<string, mixed>  $site  resolved site content (SiteContent::resolve())
     */
    public function __construct(public readonly ContactMessage $contact, public readonly array $site) {}

    public function envelope(): Envelope
    {
        $office = (string) ($this->site['contact']['email'] ?? '');

        return new Envelope(
            subject: 'Thank you for contacting '.$this->site['name'],
            // A reply from the visitor reaches the school office, not no-reply@.
            replyTo: filter_var($office, FILTER_VALIDATE_EMAIL) ? [new Address($office, (string) $this->site['name'])] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact.receipt',
            text: 'mail.contact.receipt-text',
            with: MailData::forContact($this->contact, $this->site),
        );
    }
}
