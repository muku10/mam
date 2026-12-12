<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Rules\SiteImagePath;
use App\Support\ImageSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores CMS image uploads on the public disk.
 *
 * Every upload is re-encoded by ImageSanitizer, so what is served is a
 * freshly written JPEG/PNG/WebP. Files get random names; the original name
 * is never used. SVG is not accepted.
 */
final class SiteImageStore
{
    /** @return string path relative to /public, e.g. storage/cms/abc.jpg */
    public function store(UploadedFile $file, string $field): string
    {
        $image = ImageSanitizer::reencode(
            (string) $file->getRealPath(),
            (int) config('cms.uploads.max_dimension', 2400),
            [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP],
        );

        if ($image === null) {
            throw ValidationException::withMessages([$field => 'This image could not be read. Upload a JPG, PNG or WebP photo.']);
        }

        $name = $this->directory().'/'.Str::lower(Str::random(40)).'.'.$image['extension'];
        Storage::disk('public')->put($name, $image['bytes']);

        return 'storage/'.$name;
    }

    /**
     * Delete uploaded files that no stored section references any more.
     *
     * @param  list<string>  $referenced  paths relative to /public
     */
    public function prune(array $referenced): int
    {
        $keep = array_flip($referenced);
        $deleted = 0;

        foreach (Storage::disk('public')->files($this->directory()) as $file) {
            if (! isset($keep['storage/'.$file])) {
                Storage::disk('public')->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Images an editor can pick instead of uploading: the uploads the site
     * uses now (newest first), then the bundled design photos and icons.
     * Every path passes SiteImagePath, so a picked value always validates.
     *
     * @param  list<string>  $inUse  upload paths saved sections reference
     * @return array{uploads: list<string>, photos: list<string>, icons: list<string>}
     */
    public function library(array $inUse): array
    {
        $inUse = array_flip($inUse);

        $uploads = collect(Storage::disk('public')->files($this->directory()))
            ->filter(fn (string $file): bool => isset($inUse['storage/'.$file]) && preg_match('/\.(jpe?g|png|webp)$/i', $file) === 1)
            ->sortByDesc(fn (string $file): int => Storage::disk('public')->lastModified($file))
            ->map(fn (string $file): string => 'storage/'.$file);

        $bundled = collect(glob(public_path('images/site/*.{jpg,jpeg,png,webp,svg}'), GLOB_BRACE) ?: [])
            ->map(fn (string $path): string => 'images/site/'.basename($path))
            ->sort();

        $valid = fn (string $path): bool => SiteImagePath::passes($path);

        return [
            'uploads' => array_values($uploads->filter($valid)->all()),
            'photos' => array_values($bundled->reject(fn (string $p): bool => str_ends_with($p, '.svg'))->filter($valid)->all()),
            'icons' => array_values($bundled->filter(fn (string $p): bool => str_ends_with($p, '.svg'))->filter($valid)->all()),
        ];
    }

    public function directory(): string
    {
        return (string) config('cms.uploads.directory', 'cms');
    }
}
