<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Where uploaded site images live and the address a browser loads them from.
 *
 * The database only holds paths: "storage/..." is an upload, "images/site/..."
 * a design photo that ships with the code. With cms.uploads.disk on the bucket
 * both load from there, design photos as a WebP copy in its "site" folder. The logo
 * and icons always come from this website.
 */
final class SiteImage
{
    private const PREFIX = 'storage/';

    private const LOGOS = ['crest.png', 'crest.webp', 'whatsapp.png'];

    /** A signed link works for 7 days (the S3 maximum) and stays the same for 3, so browsers can cache the image. */
    private const SIGNED_DAYS = 7;

    private const SAME_LINK_SECONDS = 3 * 86400;

    public static function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::diskName());

        return $disk;
    }

    /** Whether this image is loaded from the bucket instead of this website. */
    public static function isRemote(string $path): bool
    {
        return self::diskName() !== 'public' && self::bucketPath($path) !== null;
    }

    /** Where the image is kept on the uploads disk, null for one that never leaves this website. */
    public static function bucketPath(string $path): ?string
    {
        if (str_starts_with($path, self::PREFIX)) {
            return substr($path, strlen(self::PREFIX));
        }

        $isPhoto = preg_match('#^images/site/(([^/]+)\.(jpe?g|png|webp))$#', $path, $match) === 1;

        return $isPhoto && ! in_array($match[1], self::LOGOS, true) ? 'site/'.$match[2].'.webp' : null;
    }

    /** Signed, so it works while the bucket itself stays private. */
    public static function url(?string $path): string
    {
        $path = (string) $path;

        if (! self::isRemote($path)) {
            return asset($path);
        }

        $start = intdiv(now()->getTimestamp(), self::SAME_LINK_SECONDS) * self::SAME_LINK_SECONDS;

        return self::disk()->temporaryUrl(
            (string) self::bucketPath($path),
            now()->setTimestamp($start)->addDays(self::SIGNED_DAYS),
            ['start_time' => $start],
        );
    }

    /** Address of the bucket for the Content-Security-Policy, null when uploads are on this server. */
    public static function remoteOrigin(): ?string
    {
        if (self::diskName() === 'public') {
            return null;
        }

        $disk = (array) config('filesystems.disks.'.self::diskName());

        return 'https://'.$disk['bucket'].'.'.parse_url((string) $disk['endpoint'], PHP_URL_HOST);
    }

    private static function diskName(): string
    {
        $name = (string) config('cms.uploads.disk', 'public');

        if (config("filesystems.disks.$name") === null) {
            throw new InvalidArgumentException("UPLOADS_DISK in .env is \"$name\". Use \"public\" or \"wasabi\".");
        }

        return $name;
    }
}
