<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Actions\Site\SubmitResume;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ResumeRequest;
use App\Services\Security\AuditLogger;
use App\Services\Security\SpamGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class ResumeController extends Controller
{
    public function store(
        ResumeRequest $request,
        SpamGuard $spamGuard,
        SubmitResume $submit,
        AuditLogger $audit,
    ): RedirectResponse {
        $reason = $spamGuard->isSpam($request);

        if ($reason !== null) {
            // Bots get the same response as humans, but nothing is stored or sent.
            $audit->warning('resume.spam_blocked', ['reason' => $reason]);
        } else {
            /** @var UploadedFile $file */
            $file = $request->file('resume');
            /** @var array<string, string|null> $data */
            $data = $request->safe()->except(['resume', 'website', 'form_token']);
            $submit($data, $file, $request);
        }

        return redirect()->to(route('resume').'#resume-form')->with('resume_status', true);
    }
}
