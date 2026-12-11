<?php

declare(strict_types=1);

namespace App\Actions\Site;

use App\Models\NewsletterSubscriber;
use App\Notifications\NewNewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

final class SubscribeToNewsletter
{
    /**
     * Idempotent: an existing address is silently accepted so the response
     * never reveals whether an email is already subscribed.
     */
    public function __invoke(string $email, Request $request): void
    {
        $subscriber = NewsletterSubscriber::query()->firstOrCreate(
            ['email' => Str::lower(trim($email))],
            [
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            ],
        );

        $notify = config('site.newsletter_notify_email');

        if ($subscriber->wasRecentlyCreated && is_string($notify) && filter_var($notify, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $notify)->notify(new NewNewsletterSubscriber($subscriber->email));
        }
    }
}
