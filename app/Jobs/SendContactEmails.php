<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\ContactOfficeNotice;
use App\Mail\ContactReceipt;
use App\Models\ContactMessage;
use App\Services\Cms\SiteContent;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends both Contact Us emails. Run through defer() by SendContactMessage: it runs in
 * the same PHP process right after the visitor's page has been sent, so the
 * emails go out automatically (no queue worker needed) without slowing the
 * form down. A failure is reported to the log and never shown to the visitor.
 */
final class SendContactEmails
{
    use Dispatchable;

    public function __construct(
        public readonly int $contactId,
        public readonly bool $sendReceipt,
    ) {}

    public function handle(SiteContent $content): void
    {
        $contact = ContactMessage::query()->find($this->contactId);

        if ($contact === null) {
            return;
        }

        $site = $content->resolve()['site'];
        $receiptSent = false;

        if ($this->sendReceipt) {
            try {
                Mail::to($contact->email, $contact->full_name)->send(new ContactReceipt($contact, $site));
                $receiptSent = true;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $office = config('site.contact_admin_email');

        if (is_string($office) && filter_var($office, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::to($office)->send(new ContactOfficeNotice($contact, $site, $receiptSent));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
