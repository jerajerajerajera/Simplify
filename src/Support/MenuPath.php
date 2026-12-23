<?php

declare(strict_types=1);

namespace Simplify\Core\Support;

/**
 * "Look › Name, logo & colours" for a text that points somewhere, built from the names the admin menu itself shows: in
 * the reader's language, and never the name a menu had before it was renamed (K-B168).
 */
final class MenuPath
{
    /** A page of the admin menu (AdminTree), by its group and its name in lang menu.php. */
    public static function to(string $group, string $page): string
    {
        return __('simplify::menu.groups.'.$group).' › '.__('simplify::menu.pages.'.$page);
    }
}
