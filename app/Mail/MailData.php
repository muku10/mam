<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContactMessage;
use App\Models\Registration;
use App\Models\Resume;

/** View data shared by the Contact Us, Resume and Online Registration emails. */
final class MailData
{
    /**
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    public static function forContact(ContactMessage $contact, array $site): array
    {
        return ['contact' => $contact] + self::shared($contact, $site, 'contact_page');
    }

    /**
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    public static function forResume(Resume $resume, array $site): array
    {
        return ['resume' => $resume] + self::shared($resume, $site, 'resume_page');
    }

    /**
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    public static function forRegistration(Registration $registration, array $site): array
    {
        return ['registration' => $registration] + self::shared($registration, $site, 'registration_page');
    }

    /**
     * @param  array<string, mixed>  $site
     * @param  string  $pageKey  section holding the automatic reply texts
     * @return array<string, mixed>
     */
    private static function shared(ContactMessage|Resume|Registration $submission, array $site, string $pageKey): array
    {
        /** @var array<string, mixed> $page */
        $page = $site[$pageKey];
        /** @var array<string, mixed> $contactPage */
        $contactPage = $site['contact_page'];
        /** @var array<string, mixed> $details */
        $details = $site['contact'];
        $paragraphs = $page['reply_text'] ?? [];

        return [
            'school' => (string) $site['name'],
            'locality' => (string) ($site['locality'] ?? ''),
            'tagline' => (string) ($site['topbar']['tagline'] ?? ''),
            'reference' => str_pad((string) $submission->id, 5, '0', STR_PAD_LEFT),
            'received' => $submission->created_at?->copy()
                ->setTimezone((string) config('site.display_timezone', 'UTC'))
                ->format('j F Y \a\t g:i a') ?? '',
            'paragraphs' => is_array($paragraphs) ? array_values(array_filter($paragraphs, 'is_string')) : [(string) $paragraphs],
            'signoff' => (string) ($page['reply_signoff'] ?? 'The School Office'),
            'phone' => (string) ($contactPage['phone_display'] ?? ''),
            'phoneUrl' => (string) ($contactPage['phone_href'] ?? ''),
            'email' => (string) ($details['email'] ?? ''),
            'address' => (string) ($details['address'] ?? ''),
            'siteUrl' => url('/'),
            'siteHost' => (string) parse_url(url('/'), PHP_URL_HOST),
        ];
    }
}
