<?php

declare(strict_types=1);

namespace Simplify\Core\Support;

/**
 * "Simplify settings › Appearance" for a text that points somewhere, built from the names the menu itself shows: in the
 * reader's language, and never the name a menu had before it was renamed (K-B168).
 */
final class MenuPath
{
    /** A page or tab under Simplify settings, by the language key of its own name. */
    public static function settings(string $name): string
    {
        return __('simplify::js.dashboard.admin_groups.settings').' › '.__('simplify::'.$name);
    }

    /** A tab of Pelican's own settings (general, captcha, mail, backup, oauth, misc). */
    public static function pelican(string $tab): string
    {
        return __('simplify::js.dashboard.admin_groups.pelican_settings').' › '.__('admin/setting.navigation.'.$tab);
    }
}
