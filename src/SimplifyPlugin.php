<?php

declare(strict_types=1);

namespace Simplify\Core;

use App\Filament\Admin\Pages\Settings as PelicanSettings;
use App\Filament\Admin\Resources\ApiKeys\Pages\ListApiKeys;
use App\Filament\Admin\Resources\Webhooks\Pages\ListWebhookConfigurations;
use App\Models\Server;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Js;
use Livewire\ComponentHook;
use Livewire\Livewire;
use Simplify\Core\Announcements\Filament\AnnouncementResource;
use Simplify\Core\Embed\Filament\EmbedSettings;
use Simplify\Core\Embed\Filament\Website;
use Simplify\Core\Filament\Admin\AdminSide;
use Simplify\Core\Filament\Admin\AdminTop;
use Simplify\Core\Filament\Admin\CategoryFilter;
use Simplify\Core\Filament\Admin\LogColumnsHook;
use Simplify\Core\Filament\Admin\Pages\Settings;
use Simplify\Core\Filament\Admin\Pages\Setup;
use Simplify\Core\Filament\Admin\Pages\SetupDone;
use Simplify\Core\Filament\Admin\PluginFeeds;
use Simplify\Core\Filament\App\Pages\Connections;
use Simplify\Core\Filament\App\Pages\Overview;
use Simplify\Core\Filament\Server\ServerPage;
use Simplify\Core\Http\Middleware\AdminStart;
use Simplify\Core\Http\Middleware\FramePolicy;
use Simplify\Core\Http\Middleware\LegacyChoice;
use Simplify\Core\Http\Middleware\LockedServerPages;
use Simplify\Core\Http\Middleware\MaintenanceGate;
use Simplify\Core\Http\Middleware\SharingName;
use Simplify\Core\Http\Middleware\StartPage;
use Simplify\Core\Push\Push;
use Simplify\Core\Server\ServerActions;
use Simplify\Core\Server\ServerMenu;
use Simplify\Core\Subdomains\Filament\AutomaticSubdomains;
use Simplify\Core\Subdomains\Filament\ServerSubdomain;
use Simplify\Core\Support\Brand;
use Simplify\Core\Support\Maintenance;
use Simplify\Core\Support\PanelSettings;
use Simplify\Core\WebApp\WebApp;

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
        // Maintenance mode (Settings › General): also on Livewire's requests, so a page that was open cannot keep working.
        $panel->middleware([MaintenanceGate::class], isPersistent: true);
        $panel->renderHook(PanelsRenderHook::PAGE_START, fn () => Maintenance::bar());
        // Sign in and the other pages without a menu (forgot password, the two-step code): the app icon on top of the
        // card, over the panel's name. Not with a logo, which already is the picture there (simplify.css, "Sign in").
        $panel->renderHook(PanelsRenderHook::SIMPLE_PAGE_START, fn () => self::authIcon());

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
                    ->url(fn () => PanelSettings::supportUrl(), shouldOpenInNewTab: true)
                    ->visible(fn () => PanelSettings::supportUrl() !== null),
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
            ServerActions::register();
            // A server an add-on keeps to itself (Addon::lockedServer) has only its console.
            $panel->tenantMiddleware([LockedServerPages::class, SharingName::class]);
        }
        if (in_array($panel->getId(), ['app', 'admin'], true)) {
            // The Admin page (V52) and the account pages: Pelican's pages inside Simplify, with its header (and on the
            // admin pages its menu) kept while wire:navigate changes the page. ?simplify_legacy=1 shows them as Pelican does.
            $panel->middleware([LegacyChoice::class]);
            $panel->renderHook(PanelsRenderHook::LAYOUT_START, fn () => self::adminTop());
        }
        if ($panel->getId() === 'admin') {
            $panel->middleware([AdminStart::class]);
            $panel->pages([Settings::class, Setup::class, SetupDone::class]);
            if (class_exists(ComponentHook::class)) {
                Livewire::componentHook(LogColumnsHook::class);
            }
            $panel->renderHook(TablesRenderHook::TOOLBAR_REORDER_TRIGGER_AFTER, fn () => CategoryFilter::render(), CategoryFilter::PAGE);
            // Asks the plugins' update feeds at the same time before Pelican asks them one by one (K-B110).
            $panel->renderHook(PanelsRenderHook::PAGE_START, fn () => PluginFeeds::warm(), CategoryFilter::PAGE);
        }
        if ($panel->getId() === 'admin') {
            // Pelican's limits of the API and how long webhook logs stay, under the list they are about (V72).
            foreach (['api' => ListApiKeys::class, 'webhooks' => ListWebhookConfigurations::class] as $part => $page) {
                $panel->renderHook(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER, fn () => AdminTop::here() && Settings::canAccess() && PelicanSettings::canAccess() ? view('simplify::partials.pelican-part', ['part' => $part])->render() : '', $page);
            }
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

    /**
     * Pages that share one menu item (ServerMenu) get a tab for each: Backups and Schedules, the subdomain and the website.
     *
     * @param  list<string>  $scopes  the page being drawn (Filament passes it, also on Livewire updates)
     */
    private static function pageTabs(array $scopes): string
    {
        foreach (['backups' => 'backups_and_tasks', 'address' => 'address_and_website'] as $group => $label) {
            $tabs = ServerMenu::tabs($scopes, $group);
            if (count($tabs) > 1 && ServerMenu::onTabs($tabs)) {
                return view('simplify::partials.page-tabs', ['tabs' => $tabs, 'label' => __('simplify::dashboard.ui.'.$label)])->render();
            }
        }

        return '';
    }

    /** Back to Simplify from Pelican's own pages; Simplify's own pages have their own header, a frame has host mode's. */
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

    /** The app icon on top of the sign-in card while the panel shows its name there (no logo). */
    public static function authIcon(): string
    {
        if (auth()->check() || Brand::show(PanelSettings::all()) !== 'text') {
            return '';
        }

        return sprintf('<img class="s-auth-icon" src="%s" alt="" width="56" height="56">', e(WebApp::icon(192)[0]));
    }
}
