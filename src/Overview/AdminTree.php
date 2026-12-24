<?php

declare(strict_types=1);

namespace Simplify\Core\Overview;

use Simplify\Core\Filament\Admin\Pages\Settings;

/**
 * The admin menu in three parts (V72): on top what you work with, then Settings with everything you set, then Plugins
 * with the plugins that have a page of their own. The settings of an add-on stand under Settings › Plugins, by the name
 * of the add-on. Every page stands once, in a fixed order; a line is one or two words.
 */
final class AdminTree
{
    /** Group => part, icon, colour and its pages in order: keys of AdminMenu and of Settings::menu(). */
    private const PLAN = [
        'health' => ['', 'heart', '#f87171', ['health']],
        'servers' => ['', 'host', '#5fb87a', ['serverresource', 'eggresource', 'backupresource', 'mountresource']],
        'nodes' => ['', 'monitor', '#5b9cf0', ['noderesource', 'databasehostresource', 'backuphostresource']],
        'people' => ['', 'players', '#a78bfa', ['userresource', 'roleresource', 'announcementresource']],
        'logs' => ['', 'file', '#94a3b8', ['activityresource', 'listlogs']],
        // "settings" is Pelican's settings page as one line, for an admin who may open that and not Simplify's.
        'system' => ['settings', 'gear', '#94a3b8', ['settings:general', 'pluginresource', 'settings:maintenance', 'settings:emails', 'settings:signin', 'apikeyresource', 'webhookresource', 'settings:advanced', 'settings']],
        'appearance' => ['settings', 'palette', '#f472b6', ['settings:appearance', 'settings:app']],
        'website' => ['settings', 'web', '#2dd4bf', ['website:servers', 'website:share', 'website:style', 'website:code', 'website:status', 'website:alerts', 'embedsettings', 'automaticsubdomains']],
        'addons' => ['settings', 'plugins', '#f0a35b', []],
    ];

    /** Pelican's pages with a shorter or clearer name here (keys of lang menu.pages). */
    private const LABELS = ['pluginresource' => 'plugins', 'listlogs' => 'panel_log', 'databasehostresource' => 'databases'];

    /** Icon and colour of the pages under Plugins that Simplify knows; every other one has the plugin icon. */
    private const PLUGINS = ['page:themes' => ['palette', '#f472b6'], 'page:tickets' => ['question', '#5b9cf0']];

    /**
     * @return list<array{key: string, label: string, icon: string, color: string, pages: list<array<string, mixed>>, aliases: list<array<string, mixed>>, part: string, single: bool, ours: bool}>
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
     * @return list<array{key: string, label: string, icon: string, color: string, pages: list<array<string, mixed>>, aliases: list<array<string, mixed>>, part: string, single: bool, ours: bool}>
     */
    public static function group(array $items, array $menu, array $namespaces = []): array
    {
        $aliases = array_filter($menu, fn (array $line) => isset($line['under']));
        $lines = array_values(array_filter($menu, fn (array $line) => ! isset($line['under'])));
        $placed = fn (array $item) => array_filter($namespaces, fn (string $namespace) => str_starts_with((string) ($item['class'] ?? ''), $namespace)) !== [];
        $items = array_values(array_filter($items, fn (array $item) => ! $placed($item)));
        // Pelican's settings and the website's are lines of their own then, not one page.
        foreach (['settings:' => 'settings', 'website:' => 'embedsettings'] as $prefix => $page) {
            if (array_filter($lines, fn (array $line) => str_starts_with((string) $line['key'], $prefix))) {
                $items = array_values(array_filter($items, fn (array $item) => $item['key'] !== $page));
            }
        }
        $byKey = [...array_column($items, null, 'key'), ...array_column($lines, null, 'key')];
        foreach (self::LABELS as $key => $name) {
            if (isset($byKey[$key])) {
                $byKey[$key]['label'] = __('simplify::menu.pages.'.$name);
            }
        }
        $known = array_merge(...array_column(self::PLAN, 3));
        $settings = array_values(array_filter($lines, fn (array $line) => ($line['group'] ?? '') === 'addons'));
        usort($settings, fn (array $a, array $b) => strnatcasecmp($a['label'], $b['label']));
        // Whatever Pelican and Simplify do not know is a page of a plugin, each address once. The page of an add-on that
        // has the name of its settings is those settings.
        $names = array_column($settings, 'label');
        $urls = array_column($lines, 'url');
        $plugins = array_values(array_filter($lines, fn (array $line) => ! in_array($line['key'], $known, true) && ($line['group'] ?? '') !== 'addons'));
        foreach ($items as $item) {
            if (! in_array($item['key'], $known, true) && ! in_array($item['url'], $urls, true) && ($item['origin'] !== 'addon' || ! in_array($item['label'], $names, true))) {
                $plugins[] = $item;
            }
        }
        // Simplify's own first, then the others, both by name (Jeroen 24-12).
        $ours = fn (array $page) => (bool) ($page['ours'] ?? str_starts_with((string) ($page['class'] ?? ''), 'Simplify\\'));
        usort($plugins, fn (array $a, array $b) => [$ours($b), mb_strtolower($a['label'])] <=> [$ours($a), mb_strtolower($b['label'])]);

        $tree = [];
        $add = function (string $key, string $part, string $label, string $icon, string $color, array $pages, bool $single, bool $mine = false) use (&$tree, $aliases) {
            $keys = array_column($pages, 'key');
            $tree[] = [
                'key' => $key, 'part' => $part, 'label' => $single ? $pages[0]['label'] : $label, 'icon' => $icon, 'color' => $color, 'pages' => $pages,
                'aliases' => array_values(array_filter($aliases, fn (array $alias) => in_array($alias['under'], $keys, true))),
                'single' => $single, 'ours' => $mine,
            ];
        };
        foreach (self::PLAN as $key => [$part, $icon, $color, $keys]) {
            $pages = $key === 'addons' ? $settings : array_values(array_filter(array_map(fn (string $page) => $byKey[$page] ?? null, $keys)));
            if ($pages !== []) {
                // A group with one page is that page, under its own name: whoever may only see users reads Users, not
                // People (V71). The add-ons stay a group, so its name says what the line under it is.
                $add($key, $part, __('simplify::menu.groups.'.$key), $icon, $color, $pages, count($pages) === 1 && $key !== 'addons');
            }
        }
        foreach ($plugins as $page) {
            [$icon, $color] = self::PLUGINS[$page['key']] ?? ['plugins', '#94a3b8'];
            $add('plugin:'.$page['key'], 'plugins', $page['label'], $icon, $color, [$page], true, $ours($page));
        }

        return $tree;
    }
}
