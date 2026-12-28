<?php

declare(strict_types=1);

namespace App\Support;

use GdImage;
use RuntimeException;

/**
 * Decodes an uploaded image and writes it again with GD: metadata (GPS,
 * camera) is stripped and polyglot files (an image that is also HTML/PHP)
 * cannot survive. Photos are turned upright first, because the EXIF
 * orientation flag is lost with the rest of the metadata.
 */
final class ImageSanitizer
{
    private const MAX_PIXELS = 40_000_000;

    /**
     * @param  list<int>  $types  accepted IMAGETYPE_* values
     * @param  bool  $webp  save as WebP, much smaller at the same quality, instead of the original format
     * @return array{bytes: string, extension: string}|null null when the file is not a readable image of these types
     */
    public static function reencode(string $path, int $maxDimension, array $types, bool $webp = false): ?array
    {
        $info = @getimagesize($path);

        if ($info === false || ! in_array($info[2], $types, true) || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $source = @imagecreatefromstring((string) file_get_contents($path));

        if ($source === false) {
            return null;
        }

        $type = $info[2];
        $image = self::resize($source, $maxDimension);

        if ($type === IMAGETYPE_JPEG) {
            $image = self::upright($image, $path);
        }

        $type = $webp ? IMAGETYPE_WEBP : $type;

        ob_start();
        $ok = match ($type) {
            IMAGETYPE_PNG => imagepng($image, null, 8),
            IMAGETYPE_WEBP => imagewebp($image, null, 82),
            default => imagejpeg($image, null, 82),
        };
        $bytes = (string) ob_get_clean();

        if (! $ok || $bytes === '') {
            throw new RuntimeException('Image encoding failed.');
        }

        return ['bytes' => $bytes, 'extension' => match ($type) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => 'jpg',
        }];
    }

    private static function resize(GdImage $source, int $max): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $max / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);

        if ($canvas === false) {
            throw new RuntimeException('Image resize failed.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    /** Phones store portrait photos sideways plus a "rotate me" EXIF flag. */
    private static function upright(GdImage $image, string $path): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;

        $degrees = match (is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        if ($degrees === 0) {
            return $image;
        }

        return imagerotate($image, $degrees, 0) ?: $image;
    }
}
