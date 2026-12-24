<?php

declare(strict_types=1);

namespace Simplify\Core\Support;

/**
 * "Settings › Appearance › Interface" for a text that points somewhere, built from the names the admin menu itself shows:
 * in the reader's language, and never the name a menu had before it was renamed (K-B168).
 */
final class MenuPath
{
    /** The groups of the admin menu that stand under Settings (AdminTree). */
    private const SETTINGS = ['system', 'appearance', 'website', 'addons'];

    /** Where an add-on from before V72 still points: those pages are settings of an add-on now. */
    private const MOVED = ['servers.new_servers', 'connections.game_sites'];

    /** A page of the admin menu (AdminTree), by its group and its name in lang menu.php. */
    public static function to(string $group, string $page): string
    {
        if (in_array($group.'.'.$page, self::MOVED, true)) {
            return self::settings();
        }

        return implode(' › ', [
            ...in_array($group, self::SETTINGS, true) ? [__('simplify::menu.areas.settings')] : [],
            __('simplify::menu.groups.'.$group),
            __('simplify::menu.pages.'.$page),
        ]);
    }

    /** The settings of an add-on, by its name: "Settings › Plugins › Toolkit" (add-on API 20). */
    public static function settings(string $addon = ''): string
    {
        return implode(' › ', array_filter([__('simplify::menu.areas.settings'), __('simplify::menu.groups.addons'), $addon]));
    }
}
