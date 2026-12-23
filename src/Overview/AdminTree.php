<?php

declare(strict_types=1);

namespace Simplify\Core\Overview;

use Simplify\Core\Filament\Admin\Pages\Settings;

/**
 * The admin menu by subject (V71): a line is named after what an admin looks for, never after the plugin that brings it.
 * Pelican's pages, Simplify's settings and the add-ons' pages (Addon::adminPages) stand together in one group, each
 * once, in a fixed order. Host mode reads it here too, so the grouping lives in one place.
 */
final class AdminTree
{
    /** Group => icon, colour and its pages in order: keys of AdminMenu, Settings::menu() and the add-ons ("page:…"). */
    private const PLAN = [
        'servers' => ['host', '#5fb87a', ['serverresource', 'page:create-servers', 'page:new-servers', 'eggresource', 'page:player-counts', 'backupresource', 'mountresource']],
        'nodes' => ['monitor', '#5b9cf0', ['noderesource', 'databasehostresource', 'backuphostresource']],
        'people' => ['players', '#a78bfa', ['userresource', 'roleresource', 'announcementresource', 'page:tickets']],
        'look' => ['palette', '#f472b6', ['settings:appearance', 'page:themes', 'settings:app']],
        'website' => ['web', '#2dd4bf', ['embedsettings', 'automaticsubdomains']],
        'connections' => ['link', '#f0a35b', ['page:game-sites', 'page:explain', 'page:billing', 'apikeyresource', 'webhookresource']],
        // "settings" is Pelican's settings page as one line, for an admin who may open that and not Simplify's.
        'settings' => ['gear', '#94a3b8', ['settings:general', 'settings:emails', 'settings:pelican-oauth', 'settings:pelican-captcha', 'settings:pelican-backup', 'settings:pelican-general', 'settings:pelican-misc', 'settings']],
        'system' => ['tool', '#94a3b8', ['pluginresource', 'listlogs', 'activityresource']],
        'health' => ['heart', '#f87171', ['health']],
    ];

    /** Pelican's pages that hold more here than their own name says (keys of lang menu.pages). */
    private const LABELS = ['pluginresource' => 'plugins'];

    /**
     * @return list<array{key: string, label: string, icon: string, color: string, pages: list<array<string, mixed>>, aliases: list<array<string, mixed>>, apart: bool, single: bool}>
     */
    public static function build(): array
    {
        // Once per request: the header (AdminTop) and the menu beside the page (AdminSide) both draw it.
        return once(function () {
            $items = array_merge(...array_column(AdminMenu::items(), 'items')) ?: [];

            return self::group($items, Settings::canAccess() ? Settings::menu() : Settings::addonPages(false), Settings::namespaces());
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items  AdminMenu items
     * @param  list<array<string, mixed>>  $menu  Settings::menu(): lines with a group, and addresses without a line of their own ("under": the key of the line they belong to)
     * @param  list<string>  $namespaces  add-ons that place their pages themselves; Pelican's menu items of theirs are left out
     * @return list<array{key: string, label: string, icon: string, color: string, pages: list<array<string, mixed>>, aliases: list<array<string, mixed>>, apart: bool, single: bool}>
     */
    public static function group(array $items, array $menu, array $namespaces = []): array
    {
        $aliases = array_filter($menu, fn (array $line) => isset($line['under']));
        $lines = array_values(array_filter($menu, fn (array $line) => ! isset($line['under'])));
        $placed = fn (array $item) => array_filter($namespaces, fn (string $namespace) => str_starts_with((string) ($item['class'] ?? ''), $namespace)) !== [];
        $items = array_values(array_filter($items, fn (array $item) => ! $placed($item)));
        // Pelican's settings are lines of their own then, not one page.
        if (array_filter($lines, fn (array $line) => str_starts_with((string) $line['key'], 'settings:'))) {
            $items = array_values(array_filter($items, fn (array $item) => $item['key'] !== 'settings'));
        }
        $byKey = [...array_column($items, null, 'key'), ...array_column($lines, null, 'key')];
        foreach (self::LABELS as $key => $name) {
            if (isset($byKey[$key])) {
                $byKey[$key]['label'] = __('simplify::menu.pages.'.$name);
            }
        }
        $known = array_merge(...array_column(self::PLAN, 2));
        // Lines without a fixed place stand last in the group they ask for, or in Settings.
        $extra = [];
        foreach ($lines as $line) {
            if (! in_array($line['key'], $known, true)) {
                $extra[isset(self::PLAN[$line['group']]) || $line['group'] === 'addons' ? $line['group'] : 'settings'][] = $line;
            }
        }
        // An add-on that says nothing about its place stands under Simplify add-ons, its settings and its own pages, each
        // address and each name once. Everything else that Pelican does not know is a Pelican plugin.
        $taken = fn (array $item) => in_array($item['url'], array_column($lines, 'url'), true);
        $loose = array_values(array_filter($items, fn (array $item) => ! in_array($item['key'], $known, true) && ! $taken($item)));
        foreach ($loose as $item) {
            if ($item['origin'] === 'addon' && ! in_array($item['label'], array_column($extra['addons'] ?? [], 'label'), true)) {
                $extra['addons'][] = $item;
            } elseif ($item['origin'] === 'core') {
                $extra['settings'][] = $item;
            }
        }

        $tree = [];
        $add = function (string $key, string $label, string $icon, string $color, array $pages, bool $apart = false) use (&$tree, $aliases) {
            if ($pages === []) {
                return;
            }
            $keys = array_column($pages, 'key');
            $single = count($pages) === 1 && ! in_array($key, ['extensions', 'addons'], true);
            $tree[] = [
                'key' => $key, 'label' => $single ? $pages[0]['label'] : $label, 'icon' => $icon, 'color' => $color, 'pages' => $pages,
                'aliases' => array_values(array_filter($aliases, fn (array $alias) => in_array($alias['under'], $keys, true))),
                'apart' => $apart,
                // A group with one page is that page, under its own name: whoever may only answer tickets reads Tickets, not
                // People (V71). Pelican plugins and Simplify add-ons stay a group even with one page (P-20, K-B97).
                'single' => $single,
            ];
        };
        foreach (self::PLAN as $key => [$icon, $color, $keys]) {
            $pages = array_values(array_filter(array_map(fn (string $page) => $byKey[$page] ?? null, $keys)));
            $add($key, __('simplify::menu.groups.'.$key), $icon, $color, [...$pages, ...$extra[$key] ?? []]);
        }
        // Apart, under the rest: what does not come with Pelican and has no subject of its own.
        $add('addons', __('simplify::menu.groups.addons'), 'plugins', '#b48cf2', $extra['addons'] ?? [], true);
        $plugins = array_values(array_filter($loose, fn (array $item) => $item['origin'] === ''));
        $add('extensions', __('simplify::js.dashboard.other_plugins'), 'plugins', '#2dd4bf', $plugins, ($extra['addons'] ?? []) === []);

        return $tree;
    }
}
