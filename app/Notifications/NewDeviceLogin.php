<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class NewDeviceLogin extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $ip,
        public readonly string $userAgent,
        public readonly string $at,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New sign-in to your admin account')
            ->line('Your administrator account was just used to sign in from a new device.')
            ->line('Time: '.$this->at)
            ->line('IP address: '.$this->ip)
            ->line('Device: '.$this->userAgent)
            ->line('If this was not you, change your password immediately, sign out other sessions, and contact a super-administrator.');
    }
}
