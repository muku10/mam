<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Actions\Site\SubmitRegistration;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\RegistrationRequest;
use App\Services\Security\AuditLogger;
use App\Services\Security\SpamGuard;
use Illuminate\Http\RedirectResponse;

class RegistrationController extends Controller
{
    public function store(
        RegistrationRequest $request,
        SpamGuard $spamGuard,
        SubmitRegistration $submit,
        AuditLogger $audit,
    ): RedirectResponse {
        $reason = $spamGuard->isSpam($request);
        $reference = null;

        if ($reason !== null) {
            // Bots see the same success message, but nothing is stored or sent.
            $audit->warning('registration.spam_blocked', ['reason' => $reason]);
        } else {
            /** @var array<string, string|int|float|null> $data */
            $data = $request->safe()->except(['photo', 'dmc', 'captcha', 'website', 'form_token']);
            $reference = $submit($data, $request)->reference;
        }

        return redirect()->to(route('registration').'#registration-form')
            ->with('registration_status', true)
            ->with('registration_reference', $reference);
    }
}
