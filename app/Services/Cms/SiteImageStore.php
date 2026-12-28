<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Rules\SiteImagePath;
use App\Support\ImageSanitizer;
use App\Support\SiteImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FileAttributes;

/**
 * Stores CMS image uploads on the uploads disk (this server or the bucket).
 *
 * Every upload is re-encoded by ImageSanitizer, so what is served is a
 * freshly written WebP. Files get random names; the original name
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
            // Some apps show no preview for a WebP sharing image.
            webp: ! str_ends_with($field, 'og_image'),
        );

        if ($image === null) {
            throw ValidationException::withMessages([$field => 'This image could not be read. Upload a JPG, PNG or WebP photo.']);
        }

        $name = $this->directory().'/'.Str::lower(Str::random(40)).'.'.$image['extension'];

        if (! SiteImage::disk()->put($name, $image['bytes'])) {
            throw ValidationException::withMessages([$field => 'This image could not be stored. Please try again in a moment.']);
        }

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

        foreach (SiteImage::disk()->files($this->directory()) as $file) {
            if (! isset($keep['storage/'.$file])) {
                SiteImage::disk()->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Every uploaded photo, newest first. One listing request, however many
     * files there are: asking a bucket about each file would be slow.
     *
     * @return list<array{path: string, size: int}> paths relative to /public
     */
    public function uploads(): array
    {
        $files = [];

        foreach (SiteImage::disk()->getDriver()->listContents($this->directory()) as $file) {
            if ($file instanceof FileAttributes && preg_match('/\.(jpe?g|png|webp)$/i', $file->path()) === 1) {
                $files[] = ['path' => 'storage/'.$file->path(), 'size' => (int) $file->fileSize(), 'modified' => (int) $file->lastModified()];
            }
        }

        usort($files, fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);

        return array_map(fn (array $file): array => ['path' => $file['path'], 'size' => $file['size']], $files);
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

        // Listed from the disk just now, so these need no further check.
        $uploads = array_filter(array_column($this->uploads(), 'path'), fn (string $path): bool => isset($inUse[$path]));

        $bundled = collect(glob(public_path('images/site/*.{jpg,jpeg,png,webp,svg}'), GLOB_BRACE) ?: [])
            ->map(fn (string $path): string => 'images/site/'.basename($path))
            ->sort();

        $valid = fn (string $path): bool => SiteImagePath::passes($path);

        return [
            'uploads' => array_values($uploads),
            'photos' => array_values($bundled->reject(fn (string $p): bool => str_ends_with($p, '.svg'))->filter($valid)->all()),
            'icons' => array_values($bundled->filter(fn (string $p): bool => str_ends_with($p, '.svg'))->filter($valid)->all()),
        ];
    }

    public function directory(): string
    {
        return (string) config('cms.uploads.directory', 'cms');
    }
}
