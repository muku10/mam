<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Files visitors attach to public forms (resumes, admission documents). They
 * go to a private disk (this server or a private folder of the Wasabi bucket,
 * see cms.documents.disk) and never get a link: only an authorised admin
 * download, sent through this website, reaches them.
 */
final class PrivateUpload
{
    /** Large enough to keep a photographed A4 page readable. */
    private const MAX_IMAGE_DIMENSION = 3000;

    public static function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::diskName());

        return $disk;
    }

    /** Only the two private disks: a wrong setting must never put these files in public. */
    public static function diskName(): string
    {
        $setting = (string) config('cms.documents.disk', 'local');

        return match ($setting) {
            'local' => 'local',
            'wasabi' => 'wasabi_documents',
            default => throw new InvalidArgumentException("DOCUMENTS_DISK in .env is \"$setting\". Use \"local\" or \"wasabi\"."),
        };
    }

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

        if (! self::disk()->put($path, $bytes)) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        return $path;
    }

    public static function delete(?string ...$paths): void
    {
        self::disk()->delete(array_values(array_filter($paths)));
    }
}
