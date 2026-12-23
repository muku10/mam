<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the school office for each registration. It holds only what is
 * needed to call the family back: Aadhaar number, medical history and the
 * other personal details and files of the child stay in the admin panel.
 */
final class RegistrationOfficeNotice extends Mailable
{
    /**
     * @param  array<string, mixed>  $site  resolved site content (SiteContent::resolve())
     */
    public function __construct(public readonly Registration $registration, public readonly array $site) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New admission registration: '.$this->registration->full_name.' – '.$this->registration->class);
    }

    public function content(): Content
    {
        $registration = $this->registration;

        return new Content(
            view: 'mail.registration.office',
            text: 'mail.registration.office-text',
            with: MailData::forRegistration($registration, $this->site) + [
                'details' => array_filter([
                    'Student' => $registration->full_name,
                    'Class' => $registration->class,
                    'Previous school' => $registration->previous_school,
                    'Father' => $registration->father_name,
                    'Father’s mobile' => $registration->father_mobile,
                    'Mother' => $registration->mother_name,
                    'Mother’s mobile' => $registration->mother_mobile,
                    'Alternate contact' => $registration->alternate_contact,
                ]),
                'adminUrl' => route('admin.registrations.show', $registration),
            ],
        );
    }
}
