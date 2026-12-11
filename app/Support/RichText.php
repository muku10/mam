<?php

declare(strict_types=1);

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

/**
 * Minimal, safe inline formatting for admin-editable text.
 *
 * The only markup supported is **bold**. The text is HTML-escaped first, then
 * **…** becomes <strong>…</strong>, and the result still goes through
 * HTMLPurifier allowing nothing but <strong>, so no other HTML can survive.
 */
final class RichText
{
    public static function inline(string $text): string
    {
        $html = (string) preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', e($text));

        return (string) Purifier::clean($html, ['HTML.Allowed' => 'strong', 'AutoFormat.AutoParagraph' => false]);
    }
}
