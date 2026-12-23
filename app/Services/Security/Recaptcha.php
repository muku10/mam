<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Google reCAPTCHA v2 ("I'm not a robot") for the public forms. Off until
 * both RECAPTCHA_* keys are set, so the forms also work without it.
 */
final class Recaptcha
{
    /** Name of the field that Google's widget adds to the form. */
    public const FIELD = 'g-recaptcha-response';

    /** Routes of the pages with the widget: only these may load Google's scripts. */
    public const PAGES = ['contact', 'resume', 'registration'];

    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public function __construct(private readonly AuditLogger $audit) {}

    public function enabled(): bool
    {
        return $this->siteKey() !== '' && $this->secretKey() !== '';
    }

    public function siteKey(): string
    {
        return trim((string) config('services.recaptcha.site_key'));
    }

    /**
     * An unanswered or refused check fails. If Google cannot be reached or our
     * own secret key is wrong, the form is accepted and the problem is logged:
     * the honeypot, time-trap and rate limit still apply, and a school must
     * not lose admissions because of an outage.
     */
    public function passes(mixed $response): bool
    {
        if (! is_string($response) || $response === '' || strlen($response) > 8192) {
            return false;
        }

        try {
            $result = Http::asForm()->connectTimeout(3)->timeout(5)
                ->post(self::VERIFY_URL, ['secret' => $this->secretKey(), 'response' => $response]);
        } catch (ConnectionException) {
            return $this->acceptUnchecked('unreachable');
        }

        if (! $result->successful() || ! is_bool($result->json('success'))) {
            return $this->acceptUnchecked('http_'.$result->status());
        }

        if (array_intersect((array) $result->json('error-codes'), ['missing-input-secret', 'invalid-input-secret']) !== []) {
            return $this->acceptUnchecked('invalid_secret_key');
        }

        return $result->json('success');
    }

    private function acceptUnchecked(string $reason): true
    {
        $this->audit->warning('recaptcha.unavailable', ['reason' => $reason]);

        return true;
    }

    private function secretKey(): string
    {
        return trim((string) config('services.recaptcha.secret_key'));
    }
}
