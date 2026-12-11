<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Actions\Site\SubscribeToNewsletter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\NewsletterSubscribeRequest;
use App\Services\Security\AuditLogger;
use App\Services\Security\SpamGuard;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;

class NewsletterController extends Controller
{
    public function store(
        NewsletterSubscribeRequest $request,
        SpamGuard $spamGuard,
        SubscribeToNewsletter $subscribe,
        AuditLogger $audit,
    ): RedirectResponse {
        $reason = $spamGuard->isSpam($request);

        if ($reason !== null) {
            // Bots get the same response as humans, but nothing is stored.
            $audit->warning('newsletter.spam_blocked', ['reason' => $reason]);
        } else {
            $subscribe((string) $request->validated('email'), $request);
        }

        // Back to the page the form was on (same-site only), at the footer.
        return redirect()->to(SafeRedirect::publicPage(url()->previous()).'#footer')
            ->with('newsletter_status', 'Thank you for subscribing.');
    }
}
