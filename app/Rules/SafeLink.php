<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Links an editor may put on the public site. Allow-list only, so
 * "javascript:", "data:" and protocol-relative "//host" links are rejected:
 *   #  |  #anchor  |  /local/path  |  http(s)://host/...  |  mailto:a@b  |  tel:+91 ...
 */
final class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::passes($value)) {
            $fail('The :attribute must be #, #section, /page, an https:// address, mailto: or tel: link.');
        }
    }

    public static function passes(string $value): bool
    {
        if ($value === '' || strlen($value) > 2048 || preg_match('/[\x00-\x20\x7F]/', $value) === 1 && ! str_starts_with($value, 'tel:')) {
            return false;
        }

        return match (true) {
            $value === '#', preg_match('/^#[A-Za-z][\w-]*$/', $value) === 1 => true,
            preg_match('#^/(?![/\\\\])[^\s\\\\]*$#', $value) === 1 => true,
            preg_match('#^https?://#i', $value) === 1 => filter_var($value, FILTER_VALIDATE_URL) !== false,
            str_starts_with($value, 'mailto:') => filter_var(substr($value, 7), FILTER_VALIDATE_EMAIL) !== false,
            str_starts_with($value, 'tel:') => preg_match('/^tel:\+?[0-9][0-9 ()-]{2,24}$/', $value) === 1,
            default => false,
        };
    }
}
