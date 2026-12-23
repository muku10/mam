<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Files visitors attach to public forms (resumes, admission documents). They
 * go to the private disk, which is never served directly: only an authorised
 * admin download reaches them.
 */
final class PrivateUpload
{
    public const DISK = 'local';

    /** Large enough to keep a photographed A4 page readable. */
    private const MAX_IMAGE_DIMENSION = 3000;

    /**
     * Random name, and an extension taken from the real content: nothing from
     * the visitor's file name is used. Images are re-encoded; a PDF is kept as
     * it is and only ever offered as a download.
     *
     * @return string|null private path, or null when an image could not be read
     */
    public static function store(UploadedFile $file, string $directory): ?string
    {
        $source = (string) $file->getRealPath();

        if ($file->getMimeType() === 'application/pdf') {
            $bytes = (string) file_get_contents($source);
            $extension = 'pdf';
        } else {
            $image = ImageSanitizer::reencode($source, self::MAX_IMAGE_DIMENSION, [IMAGETYPE_JPEG, IMAGETYPE_PNG]);

            if ($image === null) {
                return null;
            }

            ['bytes' => $bytes, 'extension' => $extension] = $image;
        }

        $path = $directory.'/'.Str::uuid()->toString().'.'.$extension;

        if (! Storage::disk(self::DISK)->put($path, $bytes)) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        return $path;
    }

    public static function delete(?string ...$paths): void
    {
        Storage::disk(self::DISK)->delete(array_values(array_filter($paths)));
    }
}
