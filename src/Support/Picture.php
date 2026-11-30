<?php

declare(strict_types=1);

namespace Simplify\Core\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Uploaded backgrounds and banners: made at most WIDTH pixels wide and stored as WebP, which is often half the size
 * or less. Whenever that cannot be done well (no WebP in GD, too little memory, an unknown rotation, no gain) the
 * upload is kept as it is.
 */
final class Picture
{
    /** Wide enough for a full-width banner on a sharp screen. */
    public const WIDTH = 1920;

    public const QUALITY = 82;

    /** Stores the upload in $directory on the local disk; returns its path, or false when storing failed. */
    public static function store(UploadedFile $file, string $directory): string|false
    {
        $bytes = (string) $file->get();
        $webp = self::webp($bytes, self::orientation($bytes));
        if ($webp !== null) {
            $path = $directory.'/'.Str::random(40).'.webp';

            return Storage::disk('local')->put($path, $webp) ? $path : false;
        }
        $extension = strtolower($file->extension());

        return $file->storeAs($directory, Str::random(40).'.'.($extension === 'jpeg' ? 'jpg' : $extension), 'local');
    }

    /**
     * The picture as WebP of at most WIDTH pixels wide, turned upright by its EXIF $orientation (1 = upright, null =
     * unknown). Null when it is better kept as it is.
     */
    public static function webp(string $bytes, ?int $orientation = 1): ?string
    {
        // Mirrored or unknown orientations would come out wrong once the EXIF data is gone.
        $turn = match ($orientation) {
            1 => 0,
            3 => 180,
            6 => 270,
            8 => 90,
            default => null,
        };
        $size = @getimagesizefromstring($bytes);
        if ($turn === null || $size === false || ! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')
            || ! in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true) || ! self::fits($size[0] * $size[1])) {
            return null;
        }
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return null;
        }
        if ($turn !== 0) {
            $turned = imagerotate($source, $turn, 0);
            if ($turned === false) {
                return null;
            }
            $source = $turned;
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $smaller = $width > self::WIDTH;
        if ($smaller) {
            $scaled = imagecreatetruecolor(self::WIDTH, max(1, (int) round($height * self::WIDTH / $width)));
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            imagecopyresampled($scaled, $source, 0, 0, 0, 0, imagesx($scaled), imagesy($scaled), $width, $height);
            $source = $scaled;
        } else {
            if (! imageistruecolor($source)) {
                imagepalettetotruecolor($source);
            }
            imagealphablending($source, false);
            imagesavealpha($source, true);
        }
        ob_start();
        $ok = imagewebp($source, null, self::QUALITY);
        $webp = (string) ob_get_clean();

        // Not smaller and not turned or resized: the original is just as good.
        return $ok && $webp !== '' && ($smaller || $turn !== 0 || strlen($webp) < strlen($bytes)) ? $webp : null;
    }

    /** The EXIF orientation of a JPEG (1 for other types), or null when it cannot be read. */
    private static function orientation(string $bytes): ?int
    {
        $size = @getimagesizefromstring($bytes);
        if ($size === false || $size[2] !== IMAGETYPE_JPEG) {
            return 1;
        }
        if (! function_exists('exif_read_data')) {
            return null;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));

        return is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    }

    /** Whether decoding $pixels pixels (and a scaled copy) stays well within PHP's memory limit. */
    private static function fits(int $pixels): bool
    {
        $limit = self::bytes((string) ini_get('memory_limit'));

        return $pixels <= 40_000_000 && ($limit <= 0 || memory_get_usage() + $pixels * 10 < $limit);
    }

    /** A php.ini size such as "128M" in bytes; 0 or less means no limit. */
    public static function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
