<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\ResumeOfficeNotice;
use App\Mail\ResumeReceipt;
use App\Models\Resume;
use App\Services\Cms\SiteContent;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends both Resume form emails. Run through defer() by SubmitResume, exactly
 * like SendContactEmails: after the applicant's page has been sent, with no
 * queue worker. A failure is reported to the log and never shown.
 */
final class SendResumeEmails
{
    use Dispatchable;

    public function __construct(
        public readonly int $resumeId,
        public readonly bool $sendReceipt,
    ) {}

    public function handle(SiteContent $content): void
    {
        $resume = Resume::query()->find($this->resumeId);

        if ($resume === null) {
            return;
        }

        $site = $content->resolve()['site'];
        $receiptSent = false;

        if ($this->sendReceipt) {
            try {
                Mail::to($resume->email, $resume->full_name)->send(new ResumeReceipt($resume, $site));
                $receiptSent = true;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $office = config('site.contact_admin_email');

        if (is_string($office) && filter_var($office, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::to($office)->send(new ResumeOfficeNotice($resume, $site, $receiptSent));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
