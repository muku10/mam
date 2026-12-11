<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the school office. The subscriber address only appears in the
 * body (never in headers), so it cannot be used for header injection.
 */
final class NewNewsletterSubscriber extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $email) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New newsletter subscriber')
            ->line('A visitor subscribed to the school newsletter from the website.')
            ->line('Email: '.$this->email);
    }
}
