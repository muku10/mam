<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Support\ImageSanitizer;
use App\Support\SiteImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Stores Gallery photos on the uploads disk (this server or the bucket): a large copy for the lightbox and
 * a small one for the grid, both re-encoded with random names. They have their
 * own folder, because files in the CMS folder are pruned when no page section
 * uses them.
 */
final class GalleryImageStore
{
    public const DIRECTORY = 'gallery';

    private const THUMB_DIMENSION = 900;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /** @return array{path: string, thumb_path: string, width: int, height: int} paths relative to /public */
    public function store(UploadedFile $file, string $field): array
    {
        $image = ImageSanitizer::reencode((string) $file->getRealPath(), (int) config('cms.uploads.max_dimension', 2400), self::TYPES);

        if ($image === null) {
            throw ValidationException::withMessages([$field => 'This image could not be read. Upload a JPG, PNG or WebP photo.']);
        }

        return $this->save($image['bytes'], $image['extension']);
    }

    /**
     * Copies a photo already on the site, so the gallery and the page it came
     * from can each delete theirs. The path must have passed ExistingPhotoPath.
     *
     * @return array{path: string, thumb_path: string, width: int, height: int} paths relative to /public
     */
    public function copy(string $path): array
    {
        $bytes = str_starts_with($path, 'storage/')
            ? SiteImage::disk()->get(substr($path, strlen('storage/')))
            : (is_file(public_path($path)) ? file_get_contents(public_path($path)) : null);

        if (! is_string($bytes)) {
            throw ValidationException::withMessages(['existing' => 'The file of this photo is missing.']);
        }

        return $this->save($bytes, strtolower(pathinfo($path, PATHINFO_EXTENSION)));
    }

    /** Largest upload accepted: the site's own limit, or PHP's when the server allows less. */
    public static function maxKilobytes(): int
    {
        return (int) min((int) config('cms.uploads.max_kilobytes', 8192), intdiv((int) UploadedFile::getMaxFilesize(), 1024));
    }

    /** @return array{path: string, thumb_path: string, width: int, height: int} */
    private function save(string $bytes, string $extension): array
    {
        $size = getimagesizefromstring($bytes);

        if ($size === false) {
            throw new RuntimeException('The gallery photo is not an image.');
        }

        $disk = SiteImage::disk();
        $name = Str::uuid()->toString().'.'.$extension;
        $path = self::DIRECTORY.'/'.$name;
        $thumbPath = self::DIRECTORY.'/thumbs/'.$name;

        $thumb = $this->thumbnail($bytes);

        if (! $disk->put($path, $bytes)) {
            throw new RuntimeException('The gallery photo could not be stored.');
        }

        if (! $disk->put($thumbPath, $thumb)) {
            $disk->delete($path);

            throw new RuntimeException('The gallery thumbnail could not be stored.');
        }

        return ['path' => 'storage/'.$path, 'thumb_path' => 'storage/'.$thumbPath, 'width' => $size[0], 'height' => $size[1]];
    }

    /** Made from the re-encoded photo, which is already upright. */
    private function thumbnail(string $bytes): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'gallery');

        try {
            file_put_contents($file, $bytes);
            $thumb = ImageSanitizer::reencode($file, self::THUMB_DIMENSION, self::TYPES);
        } finally {
            @unlink($file);
        }

        return $thumb['bytes'] ?? throw new RuntimeException('The gallery thumbnail could not be made.');
    }

    /** Deletes uploaded files only, never the design photos in images/site. */
    public function delete(string ...$paths): void
    {
        $prefix = 'storage/'.self::DIRECTORY.'/';

        foreach ($paths as $path) {
            if (str_starts_with($path, $prefix)) {
                SiteImage::disk()->delete(substr($path, strlen('storage/')));
            }
        }
    }
}
