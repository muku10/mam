<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Storage;

/**
 * The hidden "current image" value of a CMS image field. It must be one of
 * the bundled design images or a file the CMS itself uploaded, and must
 * exist; arbitrary paths, traversal and remote URLs are rejected.
 */
final class SiteImagePath implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::passes($value)) {
            $fail('The :attribute is not a valid image. Please upload it again.');
        }
    }

    public static function passes(string $value): bool
    {
        $uploads = preg_quote('storage/'.config('cms.uploads.directory'), '#');

        if (preg_match('#^(images/site|'.$uploads.')/[A-Za-z0-9][A-Za-z0-9._-]{0,120}\.(jpe?g|png|webp|svg)$#', $value) !== 1
            || str_contains($value, '..')) {
            return false;
        }

        // Uploads live on the public disk (served via the storage link);
        // bundled design images live directly under /public.
        $uploadsPrefix = 'storage/'.config('cms.uploads.directory').'/';
        if (str_starts_with($value, $uploadsPrefix)) {
            return Storage::disk('public')->exists(substr($value, strlen('storage/')));
        }

        return is_file(public_path($value));
    }
}
