<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Resume;
use App\Support\PrivateUpload;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the school office for each resume, with the file attached. Reply-To
 * is the applicant. Every header value was validated as single-line; the body
 * is escaped by Blade.
 */
final class ResumeOfficeNotice extends Mailable
{
    /**
     * @param  array<string, mixed>  $site  resolved site content (SiteContent::resolve())
     */
    public function __construct(
        public readonly Resume $resume,
        public readonly array $site,
        public readonly bool $receiptSent,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New resume: '.$this->resume->full_name.' – '.$this->resume->applied_for,
            replyTo: [new Address($this->resume->email, $this->resume->full_name)],
        );
    }

    public function content(): Content
    {
        $resume = $this->resume;

        return new Content(
            view: 'mail.resume.office',
            text: 'mail.resume.office-text',
            with: MailData::forResume($resume, $this->site) + [
                'details' => array_filter([
                    'Name' => $resume->full_name,
                    'Applied for' => $resume->applied_for,
                    'Subject' => $resume->teaching_subject,
                    'Qualification' => $resume->qualification,
                    'Experience' => $resume->experience,
                    'Previous school' => $resume->previous_school,
                    'Phone' => $resume->contact_number,
                    'Alternative phone' => $resume->alternate_number,
                    'Email' => $resume->email,
                    'Date of birth' => $resume->date_of_birth->format('j F Y'),
                    'Gender' => $resume->gender,
                    'Father’s name' => $resume->father_name,
                    'Locality' => $resume->locality,
                ]),
                'receiptSent' => $this->receiptSent,
                'adminUrl' => route('admin.resumes.show', $resume),
                'replyUrl' => 'mailto:'.rawurlencode($resume->email).'?subject='.rawurlencode('Your application: '.$resume->applied_for),
            ],
        );
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [Attachment::fromStorageDisk(PrivateUpload::diskName(), $this->resume->file_path)->as($this->resume->download_name)];
    }
}
