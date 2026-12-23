<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Honeypot + time-trap for public forms. A real visitor never fills the
 * hidden "website" field and needs at least a few seconds to submit.
 */
final class SpamGuard
{
    public const HONEYPOT = 'website';

    public const TOKEN = 'form_token';

    private const MIN_SECONDS = 3;

    private const MAX_SECONDS = 60 * 60 * 24;

    public function token(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    /**
     * 4-digit captcha code belonging to a form token, so it changes with every
     * page view without being stored. It only slows down simple bots; the
     * honeypot, time-trap and rate limit do the real work.
     */
    public function code(string $token): string
    {
        $hash = hash_hmac('sha256', 'captcha|'.$token, (string) config('app.key'));

        return (string) (1000 + hexdec(substr($hash, 0, 8)) % 9000);
    }

    public function isSpam(Request $request): ?string
    {
        if (trim((string) $request->input(self::HONEYPOT, '')) !== '') {
            return 'honeypot';
        }

        try {
            $issued = (int) Crypt::decryptString((string) $request->input(self::TOKEN, ''));
        } catch (DecryptException) {
            return 'invalid_token';
        }

        $elapsed = now()->getTimestamp() - $issued;

        if ($elapsed < self::MIN_SECONDS) {
            return 'too_fast';
        }

        if ($elapsed > self::MAX_SECONDS) {
            return 'expired_token';
        }

        return null;
    }
}
