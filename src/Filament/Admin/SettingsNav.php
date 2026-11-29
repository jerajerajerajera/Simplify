<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

/**
 * Which tab of the settings' one row of tabs (V51/V53) a page is on, or null for no row at all. The row stands over
 * Simplify's own settings: the settings page, Website, Subdomains and Announcements. An add-on's own page has only its
 * own navigation; the breadcrumb (Simplify add-ons › the add-on) says where it is (Jeroen 29-11).
 */
final class SettingsNav
{
    /**
     * @param  list<array{key: string, url: string, tab: bool}>  $items  Settings::nav()
     * @param  string  $url  the address of the page shown
     * @param  string  $settings  the address of the settings page
     * @param  list<string>  $tabs  the settings page's own tabs, the first is its standard
     */
    public static function active(array $items, string $url, string $settings, array $tabs): ?string
    {
        $own = fn (string $url) => '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        $path = $own($url);
        if ($path === $own($settings)) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $tab = is_string($query['tab'] ?? null) ? $query['tab'] : ($tabs[0] ?? null);

            return in_array($tab, $tabs, true) ? $tab : ($tabs[0] ?? null);
        }
        $active = null;
        foreach ($items as $item) {
            if ($item['tab'] || $item['key'] === 'pelican') {
                continue;
            }
            // A page and the pages under it (an announcement's own page).
            if ($path === $own($item['url']) || str_starts_with($path, $own($item['url']).'/')) {
                $active = $item['key'];
            }
        }

        return $active !== null && str_starts_with($active, 'addon:') ? null : $active;
    }
}
