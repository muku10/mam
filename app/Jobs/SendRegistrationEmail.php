<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\RegistrationOfficeNotice;
use App\Models\Registration;
use App\Services\Cms\SiteContent;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells the school office about a new registration. Run through defer() by
 * SubmitRegistration, like SendContactEmails: after the parent's page has been
 * sent, with no queue worker. A failure is reported to the log and never shown.
 */
final class SendRegistrationEmail
{
    use Dispatchable;

    public function __construct(public readonly int $registrationId) {}

    public function handle(SiteContent $content): void
    {
        $registration = Registration::query()->find($this->registrationId);
        $office = config('site.contact_admin_email');

        if ($registration === null || ! is_string($office) || ! filter_var($office, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($office)->send(new RegistrationOfficeNotice($registration, $content->resolve()['site']));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
