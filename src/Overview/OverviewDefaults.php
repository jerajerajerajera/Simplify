<?php

declare(strict_types=1);

namespace Simplify\Core\Overview;

use App\Models\User;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;

/**
 * The add-ons' standard layout for the overview's Customize (Addon::overviewDefaults), for example a theme's full width
 * with four columns. dashboard.js takes only the choices and values it knows, under what someone chose themselves.
 */
final class OverviewDefaults
{
    /** @return array<string, bool|int|string> */
    public static function for(?User $user): array
    {
        return self::merge(app(AddonRegistry::class)->collect(fn (Addon $addon) => [$addon->overviewDefaults($user)]));
    }

    /**
     * The add-ons' lists in order, a later one winning per key; only a short key with a plain value comes through.
     *
     * @param  list<mixed>  $lists
     * @return array<string, bool|int|string>
     */
    public static function merge(array $lists): array
    {
        $defaults = [];
        foreach ($lists as $list) {
            if (! is_array($list)) {
                continue;
            }
            foreach ($list as $key => $value) {
                if (is_string($key) && preg_match('/^[A-Za-z]{1,40}$/', $key) === 1
                    && (is_bool($value) || is_int($value) || (is_string($value) && strlen($value) <= 20))) {
                    $defaults[$key] = $value;
                }
            }
        }

        return $defaults;
    }
}
