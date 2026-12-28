<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\GalleryPhoto;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A photo that is already on the site: a design photo, a CMS upload or a gallery photo. */
final class ExistingPhotoPath implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = is_string($value) && ! str_ends_with($value, '.svg')
            && (SiteImagePath::passes($value) || GalleryPhoto::query()->where('path', $value)->exists());

        if (! $exists) {
            $fail('This photo is no longer available. Reload the page and choose again.');
        }
    }
}
