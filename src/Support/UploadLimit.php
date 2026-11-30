<?php

declare(strict_types=1);

namespace Simplify\Core\Support;

/**
 * How big an uploaded background may be: Simplify's own limit, or less when PHP on this panel takes less. NGINX's
 * client_max_body_size cannot be seen from PHP, so the texts that show this size also name it.
 */
final class UploadLimit
{
    /** Simplify's own limit for a background, in kilobytes (Laravel's "max" rule for files). */
    public const KILOBYTES = 10 * 1024;

    /**
     * The smaller of upload_max_filesize and post_max_size, in bytes; 0 when PHP sets no limit. Both are read from
     * php.ini unless given (tests).
     */
    public static function php(?string $upload = null, ?string $post = null): int
    {
        $limits = array_filter([
            Picture::bytes($upload ?? (string) ini_get('upload_max_filesize')),
            Picture::bytes($post ?? (string) ini_get('post_max_size')),
        ], fn (int $bytes) => $bytes > 0);

        return $limits === [] ? 0 : min($limits);
    }

    /** Whether PHP (or $php bytes) takes a background as big as Simplify allows. */
    public static function phpTakesAll(?int $php = null): bool
    {
        $php ??= self::php();

        return $php === 0 || $php >= self::KILOBYTES * 1024;
    }

    /** What a background may be here (or with $php bytes from PHP), in whole megabytes, for the texts beside an upload. */
    public static function megabytes(?int $php = null): int
    {
        $php ??= self::php();
        $bytes = $php === 0 ? self::KILOBYTES * 1024 : min($php, self::KILOBYTES * 1024);

        return max(1, intdiv($bytes, 1024 * 1024));
    }
}
