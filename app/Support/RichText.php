<?php

declare(strict_types=1);

namespace App\Support;

use App\Rules\SafeLink;
use Mews\Purifier\Facades\Purifier;

/**
 * Minimal, safe inline formatting for admin-editable text.
 *
 * Supported markup: **bold** and [link text](url). The text is HTML-escaped
 * first; **…** becomes <strong>, and [text](url) becomes <a href> only when
 * the url passes SafeLink (#, /path, https://, mailto:, tel:) and has no quotes
 * or angle brackets, otherwise it
 * stays as plain text. The result still goes through HTMLPurifier allowing
 * nothing but <strong> and <a href>, so no other HTML can survive.
 */
final class RichText
{
    public static function inline(string $text): string
    {
        $html = (string) preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', e($text));

        $html = (string) preg_replace_callback('/\[([^\[\]\n]+)\]\(([^()\s]+)\)/u', function (array $m): string {
            $url = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return strpbrk($url, "\"'<>`") === false && SafeLink::passes($url) ? '<a href="'.e($url).'">'.$m[1].'</a>' : $m[0];
        }, $html);

        return (string) Purifier::clean($html, ['HTML.Allowed' => 'strong,a[href]', 'AutoFormat.AutoParagraph' => false]);
    }
}
