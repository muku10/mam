<?php

declare(strict_types=1);

namespace App\Actions\Site;

use App\Jobs\SendContactEmails;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

final class SendContactMessage
{
    /** Automatic replies per email address per hour (stops mail-bombing an inbox). */
    private const RECEIPTS_PER_HOUR = 2;

    /**
     * Stores the message, then (right after the response) emails the visitor
     * an automatic reply and the school office a copy.
     *
     * @param  array{first_name: string, last_name: string, email: string, subject: string, message: string}  $data
     */
    public function __invoke(array $data, Request $request): ContactMessage
    {
        $email = Str::lower(trim($data['email']));

        $message = ContactMessage::query()->create([
            'first_name' => Str::squish($data['first_name']),
            'last_name' => Str::squish($data['last_name']),
            'email' => $email,
            'subject' => Str::squish($data['subject']),
            'message' => trim(str_replace("\r\n", "\n", $data['message'])),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        $key = 'contact-receipt:'.hash('sha256', $email);
        $sendReceipt = ! RateLimiter::tooManyAttempts($key, app()->isLocal() ? 50 : self::RECEIPTS_PER_HOUR);

        if ($sendReceipt) {
            RateLimiter::hit($key, 3600);
        }

        $id = $message->id;
        defer(fn () => dispatch_sync(new SendContactEmails($id, $sendReceipt)));

        return $message;
    }
}
