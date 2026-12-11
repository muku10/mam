<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class AdminAccountLocked extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $ip, public readonly string $at) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Security alert: your admin account has been locked')
            ->line('Your administrator account was locked after too many failed sign-in attempts.')
            ->line('Last attempt: '.$this->at.' from IP '.$this->ip.'.')
            ->line('A super-administrator must unlock the account. If these attempts were not you, ask them to reset your password and two-factor authentication.');
    }
}
