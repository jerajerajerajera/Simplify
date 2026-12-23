<?php

declare(strict_types=1);

namespace Simplify\Core\Server;

use App\Filament\Server\Pages\Console;
use App\Filament\Server\Pages\Mounts;
use App\Filament\Server\Pages\Settings;
use App\Filament\Server\Pages\Startup;
use App\Filament\Server\Resources\Activities\ActivityResource;
use App\Filament\Server\Resources\Allocations\AllocationResource;
use App\Filament\Server\Resources\Backups\BackupResource;
use App\Filament\Server\Resources\Databases\DatabaseResource;
use App\Filament\Server\Resources\Files\FileResource;
use App\Filament\Server\Resources\Schedules\ScheduleResource;
use App\Filament\Server\Resources\Subusers\SubuserResource;
use App\Filament\Server\Resources\Webhooks\WebhookResource;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;
use Simplify\Core\Embed\Filament\Website;
use Simplify\Core\Subdomains\Filament\ServerSubdomain;
use Throwable;

/**
 * The menu next to a server's page (V71): the everyday pages on top, Backups, automatic backups and Schedules as one
 * item with tabs, and the rarely used pages under Advanced, where the subdomain and the website share one item too.
 * Pages of add-ons and other plugins stand on top, by their own navigationSort: 1 to 49 before Files, from 71 after
 * Sharing (ADDONS.md, Server menu). Pages an add-on takes over (Addon::replacedServerPages) are left out.
 */
final class ServerMenu
{
    /** Pelican's everyday pages and their place between the pages of add-ons and other plugins. */
    private const RANKS = [Console::class => 0, FileResource::class => 50, BackupResource::class => 60, ScheduleResource::class => 60, SubuserResource::class => 70];

    /** The pages that go under Advanced, in this order. */
    private const ADVANCED = [
        ServerSubdomain::class, Website::class, DatabaseResource::class, AllocationResource::class, Startup::class, Settings::class,
        Mounts::class, WebhookResource::class, ActivityResource::class,
    ];

    /** @return array{main: list<array<string, mixed>>, advanced: list<array<string, mixed>>} */
    public static function build(): array
    {
        $advancedUrls = array_flip(array_filter(array_map(self::url(...), self::ADVANCED)));
        $replacedUrls = array_flip(array_filter(array_map(self::url(...), self::addons(fn (Addon $addon) => $addon->replacedServerPages()))));
        $ranks = [];
        foreach (self::RANKS as $class => $rank) {
            if (($url = self::url($class)) !== null) {
                $ranks[$url] = $rank;
            }
        }
        $sharing = self::url(SubuserResource::class);
        $groups = array_filter(array_map(fn (string $group) => self::tabs(group: $group), ['backups_and_tasks' => 'backups', 'address_and_website' => 'address']), fn (array $tabs) => count($tabs) > 1);
        // Pelican's "Open in Admin" leads to the legacy admin page; the server page has its own settings. Found by where
        // it leads: Pelican names it when the panel starts, in the panel's language, and the menu is built in the
        // account's, so in another language the names differed and the item showed (K-B90).
        $admin = rtrim(url(Filament::getPanel('admin')->getPath()), '/').'/servers/';
        $main = $advanced = $combined = [];
        foreach (Filament::getCurrentPanel()?->getNavigation() ?? [] as $group) {
            foreach ($group->getItems() as $item) {
                $url = (string) $item->getUrl();
                if (! $item->isVisible() || str_starts_with($url, $admin) || isset($replacedUrls[$url])) {
                    continue;
                }
                $entry = ['label' => (string) $item->getLabel(), 'url' => $url, 'icon' => $item->getIcon(), 'active' => $item->isActive(), 'new_tab' => $item->shouldOpenUrlInNewTab(), 'match' => [$url]];
                foreach ($groups as $label => $tabs) {
                    if (! in_array($url, array_column($tabs, 'url'), true)) {
                        continue;
                    }
                    if (isset($combined[$label])) {
                        continue 2;
                    }
                    $combined[$label] = true;
                    $entry = [...$entry, 'label' => __('simplify::dashboard.ui.'.$label), 'url' => $tabs[0]['url'], 'active' => self::onTabs($tabs), 'match' => array_column($tabs, 'url')];
                }
                if (isset($advancedUrls[$url])) {
                    $advanced[] = $entry;

                    continue;
                }
                if ($url === $sharing) {
                    $entry = [...$entry, 'label' => __('simplify::dashboard.ui.sharing'), 'icon' => 'tabler-user-plus'];
                }
                // Pelican's own pages count things (3 / 5 backups); a badge in this menu is news, so only from others.
                $badge = isset($ranks[$url]) ? '' : trim((string) $item->getBadge());
                $main[] = [...$entry, 'rank' => $ranks[$url] ?? min(max((int) ($item->getSort() ?? 49), 1), 999), 'badge' => $badge, 'badge_tip' => $badge === '' ? '' : trim((string) $item->getBadgeTooltip())];
            }
        }
        usort($main, fn (array $a, array $b) => $a['rank'] <=> $b['rank']);
        // Pelican sorts Advanced's pages its own way; keep the order of the list above.
        usort($advanced, fn (array $a, array $b) => array_search($a['url'], array_keys($advancedUrls), true) <=> array_search($b['url'], array_keys($advancedUrls), true));

        return ['main' => $main, 'advanced' => $advanced];
    }

    /**
     * Whether the menu changes only the page next to it (Livewire's wire:navigate) instead of loading the whole page. Only
     * where Pelican's console closes its socket when Livewire leaves it (rc.1 and later); older versions load the page.
     */
    public static function navigates(): bool
    {
        static $navigates = null;

        return $navigates ??= str_contains((string) @file_get_contents(resource_path('views/filament/components/server-console.blade.php')), 'livewire:navigating');
    }

    /**
     * The pages that share one menu item, for the tabs on their pages: Backups, the add-ons' pages for that row
     * (Addon::serverTabs) and Schedules, or the subdomain and the website; one or none when the person may see only one.
     * The open one comes from the page classes Filament's render hook passes, or else from the address.
     *
     * @param  list<string>  $scopes
     * @return list<array{label: string, url: string, active: bool}>
     */
    public static function tabs(array $scopes = [], string $group = 'backups'): array
    {
        $resources = array_map(fn (string $page) => method_exists($page, 'getResource') ? $page::getResource() : null, $scopes);
        $tabs = [];
        $pages = $group === 'address'
            ? [ServerSubdomain::class, Website::class]
            : array_unique([BackupResource::class, ...self::addons(fn (Addon $addon) => $addon->serverTabs()['backups'] ?? []), ScheduleResource::class]);
        foreach ($pages as $class) {
            try {
                if (class_exists($class) && $class::canAccess() && ($url = self::url($class)) !== null) {
                    $active = $scopes !== [] ? in_array($class, [...$scopes, ...$resources], true) : str_starts_with(request()->url(), $url);
                    $tabs[] = ['label' => (string) $class::getNavigationLabel(), 'url' => $url, 'active' => $active];
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $tabs;
    }

    /** @param  list<array{active: bool}>  $tabs */
    public static function onTabs(array $tabs): bool
    {
        return in_array(true, array_column($tabs, 'active'), true);
    }

    /**
     * One list from every add-on, or none outside a panel (the registry is not bound there).
     *
     * @param  \Closure(Addon): list<mixed>  $read
     * @return list<class-string>
     */
    private static function addons(\Closure $read): array
    {
        if (! app()->bound(AddonRegistry::class)) {
            return [];
        }

        return array_values(array_filter(app(AddonRegistry::class)->collect($read), 'is_string'));
    }

    /** @param  class-string  $class */
    private static function url(string $class): ?string
    {
        try {
            if (! class_exists($class)) {
                return null;
            }

            return is_subclass_of($class, Resource::class) ? $class::getUrl('index') : $class::getUrl();
        } catch (Throwable) {
            return null;
        }
    }
}
