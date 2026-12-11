<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Actions\Site\SendContactMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ContactMessageRequest;
use App\Services\Security\AuditLogger;
use App\Services\Security\SpamGuard;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function store(
        ContactMessageRequest $request,
        SpamGuard $spamGuard,
        SendContactMessage $send,
        AuditLogger $audit,
    ): RedirectResponse {
        $reason = $spamGuard->isSpam($request);

        if ($reason !== null) {
            // Bots get the same response as humans, but nothing is stored or sent.
            $audit->warning('contact.spam_blocked', ['reason' => $reason]);
        } else {
            /** @var array{first_name: string, last_name: string, email: string, subject: string, message: string} $data */
            $data = $request->safe()->only(['first_name', 'last_name', 'email', 'subject', 'message']);
            $send($data, $request);
        }

        return redirect()->to(route('contact').'#contact-form')->with('contact_status', true);
    }
}
