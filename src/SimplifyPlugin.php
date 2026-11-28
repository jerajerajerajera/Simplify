<?php

declare(strict_types=1);

namespace Simplify\Core;

use App\Models\Server;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Js;
use Livewire\Livewire;
use Simplify\Core\Announcements\Filament\AnnouncementResource;
use Simplify\Core\Embed\Filament\EmbedSettings;
use Simplify\Core\Embed\Filament\Website;
use Simplify\Core\Filament\Admin\AdminSide;
use Simplify\Core\Filament\Admin\AdminTop;
use Simplify\Core\Filament\Admin\CategoryFilter;
use Simplify\Core\Filament\Admin\Pages\Settings;
use Simplify\Core\Filament\Admin\Pages\Setup;
use Simplify\Core\Filament\Admin\Pages\SetupDone;
use Simplify\Core\Filament\Admin\PluginFeeds;
use Simplify\Core\Filament\App\Pages\Connections;
use Simplify\Core\Filament\App\Pages\Overview;
use Simplify\Core\Filament\Server\ServerPage;
use Simplify\Core\Http\Middleware\FramePolicy;
use Simplify\Core\Http\Middleware\LegacyChoice;
use Simplify\Core\Http\Middleware\LockedServerPages;
use Simplify\Core\Http\Middleware\StartPage;
use Simplify\Core\Push\Push;
use Simplify\Core\Server\ServerMenu;
use Simplify\Core\Subdomains\Filament\AutomaticSubdomains;
use Simplify\Core\Subdomains\Filament\ServerSubdomain;
use Simplify\Core\Support\Brand;
use Simplify\Core\Support\PanelSettings;

final class SimplifyPlugin implements Plugin
{
    public const ID = 'simplify';

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        $panel->renderHook('panels::head.end', fn () => view('simplify::head'));
        Brand::apply($panel);
        $panel->middleware([FramePolicy::class]);

        if ($panel->getId() === 'app') {
            $panel->pages([Overview::class, Connections::class]);
            $panel->middleware([StartPage::class]);
        }
        if (in_array($panel->getId(), ['app', 'server'], true)) {
            $panel->userMenuItems([
                Action::make('simplify-overview')->label(fn () => __('simplify::settings.overview'))->icon('tabler-layout-grid')
                    ->url(fn () => Overview::getUrl(panel: 'app')),
                Action::make('simplify-notifications')->label(fn () => __('simplify::push.menu'))->icon('tabler-bell')
                    ->url(fn () => Overview::getUrl(panel: 'app').'#notifications')->visible(fn () => user() !== null && Push::enabled()),
                Action::make('simplify-support')->label(fn () => __('simplify::settings.support'))->icon('tabler-lifebuoy')
                    ->url(fn () => PanelSettings::get('support_url'), shouldOpenInNewTab: true)
                    ->visible(fn () => PanelSettings::get('support_url') !== null),
            ]);
            if (PanelSettings::get('start_page') === 'overview') {
                $panel->homeUrl(fn () => Overview::getUrl(panel: 'app'));
            }
        }
        if (in_array($panel->getId(), ['app', 'admin'], true)) {
            // Pelican's panels have no top bar (search and user menu sit in the sidebar), so the way back to Simplify
            // is the first item of the sidebar.
            $panel->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => self::returnButton());
        }
        if ($panel->getId() === 'server') {
            // Simplify's header, server card and menu around every page of a server.
            $panel->renderHook(PanelsRenderHook::CONTENT_BEFORE, fn () => self::serverTop());
            $panel->renderHook('panels::head.end', fn () => self::serverTitle());
            $panel->renderHook(PanelsRenderHook::PAGE_START, fn (array $scopes = []) => self::pageTabs($scopes));
            // A server an add-on keeps to itself (Addon::lockedServer) has only its console.
            $panel->tenantMiddleware([LockedServerPages::class]);
        }
        if (in_array($panel->getId(), ['app', 'admin'], true)) {
            // The Admin page (V52) and the account pages: Pelican's pages inside Simplify, with its header (and on the
            // admin pages its menu) kept while wire:navigate changes the page. ?simplify_legacy=1 shows them as Pelican does.
            $panel->middleware([LegacyChoice::class]);
            $panel->renderHook(PanelsRenderHook::LAYOUT_START, fn () => self::adminTop());
        }
        if ($panel->getId() === 'admin') {
            $panel->pages([Settings::class, Setup::class, SetupDone::class]);
            $panel->renderHook(PanelsRenderHook::PAGE_START, fn () => self::settingsNav());
            $panel->renderHook(TablesRenderHook::TOOLBAR_REORDER_TRIGGER_AFTER, fn () => CategoryFilter::render(), CategoryFilter::PAGE);
            // Asks the plugins' update feeds at the same time before Pelican asks them one by one (K-B110).
            $panel->renderHook(PanelsRenderHook::PAGE_START, fn () => PluginFeeds::warm(), CategoryFilter::PAGE);
        }
        if ($panel->getId() === 'admin') {
            $panel->resources([AnnouncementResource::class]);
        } elseif ($panel->getId() !== 'server') {
            // The announcement bars sit where Pelican shows its own alert banners; a server's pages have them in the
            // server card (pages/server.blade.php), the overview under its top bar (dashboard/overview.blade.php).
            $panel->renderHook(PanelsRenderHook::PAGE_START, fn (array $scopes = []) => in_array(Overview::class, $scopes, true) ? '' : Blade::render("@livewire('simplify-core-announcement-bars')"));
        }
        match ($panel->getId()) {
            'admin' => $panel->pages([EmbedSettings::class, AutomaticSubdomains::class]),
            'server' => $panel->pages([Website::class, ServerSubdomain::class]),
            default => null,
        };
    }

    public function boot(Panel $panel): void {}

    private static function serverTop(): string
    {
        $server = Filament::getTenant();
        if (! $server instanceof Server || user() === null) {
            return '';
        }

        $console = request()->routeIs('filament.server.pages.console');

        // The top stays while the menu changes the page next to it (wire:navigate, ServerMenu::navigates()); the
        // marker after it tells the kept top which page came in.
        return Blade::render('@persist($key)@livewire($component, $data)@endpersist<template data-ps-server-page data-console="{{ $console ? 1 : 0 }}"></template>@include(\'simplify::dashboard.boot\', [\'kind\' => \'server\'])', [
            'key' => 'simplify-server-'.$server->uuid,
            'component' => ServerPage::class,
            'data' => ['server' => $server, 'console' => $console],
            'console' => $console,
        ]);
    }

    /** Simplify's header over an admin or account page, and the Admin menu beside an admin page, kept while wire:navigate changes the page. */
    private static function adminTop(): string
    {
        if (! AdminTop::here()) {
            return '';
        }
        $top = Blade::render("@persist('simplify-admin-top')@livewire(\$component)@endpersist\n@include('simplify::dashboard.boot', ['kind' => 'admin'])", ['component' => AdminTop::class]);

        return AdminTop::menu() ? $top.Blade::render("@persist('simplify-admin-side')@livewire(\$component)@endpersist", ['component' => AdminSide::class]) : $top;
    }

    /** Backups and Schedules share one menu item (ServerMenu); their pages get a tab for each. */
    /** @param  list<string>  $scopes  the page being drawn (Filament passes it, also on Livewire updates) */
    private static function pageTabs(array $scopes): string
    {
        $tabs = ServerMenu::tabs($scopes);

        return count($tabs) > 1 && ServerMenu::onTabs($tabs) ? view('simplify::partials.page-tabs', ['tabs' => $tabs])->render() : '';
    }

    /** Back to Simplify from Pelican's own pages; Simplify's own pages have their own header, a frame has host mode's. */
    /**
     * The settings' one row of tabs (V51/V53) over the settings page and over each settings page it links to: Website,
     * Subdomains, Announcements and every add-on's own settings page. No add-on API: the row knows their addresses.
     */
    private static function settingsNav(): string
    {
        $items = Settings::nav();
        // A Livewire update draws the page again from /livewire/update: the page's own address is the one it came from.
        $url = Livewire::isLivewireRequest() ? (string) request()->header('referer') : request()->fullUrl();
        $path = '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $own = fn (string $url) => '/'.trim((string) parse_url($url, PHP_URL_PATH), '/');
        $here = $path === $own(Settings::getUrl(panel: 'admin'));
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
        if ($here) {
            $tab = is_string($query['tab'] ?? null) ? $query['tab'] : Settings::TABS[0];
            $active = in_array($tab, Settings::TABS, true) ? $tab : Settings::TABS[0];
        }
        if ($active === null) {
            return '';
        }

        return view('simplify::partials.settings-nav', ['items' => $items, 'active' => $active, 'here' => $here])->render();
    }

    private static function returnButton(): string
    {
        if (user() === null || request()->routeIs(Overview::getRouteName(Filament::getPanel('app')))) {
            return '';
        }

        return view('simplify::partials.return')->render();
    }

    /** The browser tab of a server's pages: "<server name> - Simplify", also after Livewire changes the page. */
    private static function serverTitle(): string
    {
        $server = Filament::getTenant();
        if (! $server instanceof Server) {
            return '';
        }
        $title = Js::from($server->name.' - Simplify');
        // The path up to the server's key in it (/server/<key>), whichever of its pages the panel's URL names.
        $path = (string) parse_url(Filament::getPanel('server')->getUrl($server), PHP_URL_PATH);
        $key = (string) $server->getRouteKey();
        $at = $key !== '' ? strpos($path, $key) : false;
        $path = Js::from($at !== false ? substr($path, 0, $at + strlen($key)) : rtrim($path, '/'));

        // Only on this server's pages: after Livewire moved on to another page the listener leaves the title alone.
        return "<script>(() => { const title = () => location.pathname.startsWith({$path}) && (document.title = {$title}); title(); "
            ."document.addEventListener('livewire:navigated', title); })();</script>";
    }
}
