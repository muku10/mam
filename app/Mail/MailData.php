<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContactMessage;

/** View data shared by the Contact Us emails. */
final class MailData
{
    /**
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    public static function forContact(ContactMessage $contact, array $site): array
    {
        /** @var array<string, mixed> $page */
        $page = $site['contact_page'];
        /** @var array<string, mixed> $details */
        $details = $site['contact'];
        $paragraphs = $page['reply_text'] ?? [];

        return [
            'contact' => $contact,
            'school' => (string) $site['name'],
            'locality' => (string) ($site['locality'] ?? ''),
            'tagline' => (string) ($site['topbar']['tagline'] ?? ''),
            'reference' => str_pad((string) $contact->id, 5, '0', STR_PAD_LEFT),
            'received' => $contact->created_at?->copy()
                ->setTimezone((string) config('site.display_timezone', 'UTC'))
                ->format('j F Y \a\t g:i a') ?? '',
            'paragraphs' => is_array($paragraphs) ? array_values(array_filter($paragraphs, 'is_string')) : [(string) $paragraphs],
            'signoff' => (string) ($page['reply_signoff'] ?? 'The School Office'),
            'phone' => (string) ($page['phone_display'] ?? ''),
            'phoneUrl' => (string) ($page['phone_href'] ?? ''),
            'email' => (string) ($details['email'] ?? ''),
            'address' => (string) ($details['address'] ?? ''),
            'siteUrl' => url('/'),
            'siteHost' => (string) parse_url(url('/'), PHP_URL_HOST),
        ];
    }
}
