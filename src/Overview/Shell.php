<?php

declare(strict_types=1);

namespace Simplify\Core\Overview;

use App\Filament\Pages\Auth\EditProfile;
use App\Models\User;
use Filament\Facades\Filament;
use InvalidArgumentException;
use Livewire\Attributes\Renderless;
use Simplify\Core\Account\Connections;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;
use Simplify\Core\Addons\Button;
use Simplify\Core\Filament\Admin\AdminSide;
use Simplify\Core\Filament\Admin\Pages\Settings;
use Simplify\Core\Filament\App\Pages\Connections as ConnectionsPage;
use Simplify\Core\Filament\App\Pages\Overview;
use Simplify\Core\Health\HostHealth;
use Simplify\Core\Models\PushDevice;
use Simplify\Core\Problems\ToastProblems;
use Simplify\Core\Push\Push;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\Brand;
use Simplify\Core\Support\Legacy;
use Simplify\Core\Support\PanelSettings;
use Simplify\Core\Support\Preferences;
use Simplify\Core\Support\SafeCache;
use Simplify\Core\Support\Scheduler;
use Simplify\Core\WebApp\WebApp;

/**
 * What the overview and the server page share: the header with its menus, the notifications and the account. The
 * browser side is pelicanSimplify() in resources/js/dashboard.js.
 */
trait Shell
{
    /** @return array<string, mixed> */
    protected function shell(User $user): array
    {
        $settings = PanelSettings::all();
        $logo = Brand::logoFile($settings['brand_logo']);

        $admin = $user->canAccessPanel(Filament::getPanel('admin'));
        $tree = AdminTree::build();
        $adminUrl = AdminSide::page($tree, 'health') ?? $tree[0]['pages'][0]['url'] ?? Filament::getPanel('admin')->getUrl();

        return [
            'user' => $user->username,
            // An add-on's standard layout for Customize, such as a theme's (Addon::overviewDefaults).
            'overview_defaults' => (object) OverviewDefaults::for($user),
            'avatar' => $user->getFilamentAvatarUrl(),
            'panel_name' => trim((string) $settings['brand_name']) ?: (string) config('app.name', 'Pelican'),
            'appearance' => [
                'accent_color' => $settings['accent'],
                'server_colours' => (bool) $settings['server_colours'],
                'pelican_suffix' => (bool) $settings['pelican_suffix'],
                'seasonal' => (bool) $settings['seasonal'],
                'brand' => [
                    'mode' => Brand::show($settings), 'logo_url' => $logo && Brand::show($settings) !== 'text' ? url('/simplify/brand/'.$logo) : null, 'logo_height' => $settings['logo_height'],
                    'logo_text' => Brand::show($settings) === 'both', 'text_style' => Brand::textStyle($settings),
                ],
            ],
            'panel_born' => self::panelBorn(),
            'build_version' => Assets::version(),
            'favicon_url' => WebApp::favicon() ?? Assets::url('favicon.svg'),
            'list_url' => Overview::getUrl(panel: 'app'),
            'profile_url' => EditProfile::getUrl(panel: 'app'),
            'notifications_url' => Push::enabled() ? Overview::getUrl(panel: 'app').'#notifications' : null,
            'logout_url' => Filament::getPanel('app')->getLogoutUrl(),
            // The shield opens the Admin page (V52) on Health, its start page, else on the first page of its menu. It is
            // Simplify's way in: it ends the legacy panel, which only the account menu opens.
            'admin_url' => $admin ? (Legacy::on() ? Legacy::url($adminUrl, false) : $adminUrl) : null,
            // The legacy panel: Pelican's own admin pages, as Pelican draws them (Legacy). Only for admins: a user's servers
            // and overview are Simplify's in both, so for them it was only the profile in Pelican's look (K-B120).
            'legacy_url' => $admin ? Legacy::url(Filament::getPanel('admin')->getUrl(), true) : null,
            // On its first item of the Admin menu: without a tab the menu marked General over Appearance's fields (K-B77).
            'settings_url' => Settings::canAccess() ? Settings::getUrl(['tab' => 'general'], panel: 'admin') : null,
            'support_url' => $settings['support_url'],
            // One line for help in the account menu: an add-on's own help page (Hosting's tickets) goes before the link.
            'help_page' => app(AddonRegistry::class)->collect(fn (Addon $addon) => array_filter($addon->accountPages($user), fn (Button $page) => $page->primary)) !== [],
            // The add-ons' customer links that have an icon (such as Simplify Hosting's Client area), before Support.
            'account_links' => app(AddonRegistry::class)->collect(fn (Addon $addon) => array_values(array_map(
                fn (Button $link) => ['label' => $link->label, 'url' => $link->url, 'icon' => svg((string) $link->icon)->toHtml()],
                array_filter($addon->customerLinks($user), fn (Button $link) => $link->icon !== null),
            ))),
            'account_pages' => self::accountPages(fn (Addon $addon) => $addon->accountPages($user)),
            // One line for the look: Customize, with the add-ons' pages about it (Themes' My theme) under its theme.
            'look_pages' => self::accountPages(fn (Addon $addon) => $addon->lookPages($user)),
            // Connections (add-ons' outside accounts, such as Steam): in the account menu only while an add-on gives a row.
            'connections_url' => Connections::rows($user) === [] ? null : ConnectionsPage::getUrl(panel: 'app'),
            // Create server: an add-on's buttons (Server Maker) and Pelican's own form, in Simplify's popup on every page.
            'create' => [
                ...array_map(fn (Button $button) => $button->toArray(), app(AddonRegistry::class)->collect(fn (Addon $addon) => $addon->dashboardActions())),
                ...AdminMenu::createServer(),
            ],
            'admin_tree' => $tree,
            // Host health on the overview is for root admins, and so is what its button says about Pelican's checks.
            'health_attention' => $user->isRootAdmin() ? HostHealth::attention() : null,
            'features' => ['host_health' => $user->isRootAdmin()],
            'performance' => ['overview_seconds' => $settings['overview_seconds']],
            'overview_groups' => ServerGroups::clean(Preferences::get($user, 'overview.groups')),
            'notifications' => Bell::page($user),
        ];
    }

    /**
     * The add-ons' own pages in the account menu. Only pages of this panel: they open inside Simplify.
     *
     * @param  \Closure(Addon): list<Button>  $read
     * @return list<array{key: string, label: string, url: string, icon: string}>
     */
    private static function accountPages(\Closure $read): array
    {
        $root = rtrim(url('/'), '/').'/';

        // Inside collect(), so an add-on with a broken icon loses its own pages only.
        return app(AddonRegistry::class)->collect(fn (Addon $addon) => array_values(array_map(fn (Button $page) => [
            'key' => substr(md5($page->url), 0, 8), 'label' => $page->label, 'url' => $page->url, 'icon' => svg($page->icon ?? 'tabler-puzzle')->toHtml(),
        ], array_filter($read($addon), fn (Button $page) => str_starts_with($page->url, $root)))));
    }

    /** When the panel was set up (its first account), for its birthday among the seasonal touches; null when unknown. */
    private static function panelBorn(): ?int
    {
        $first = (string) SafeCache::rememberForever('simplify.panel_born', fn () => (string) User::query()->min('created_at'));

        return $first !== '' ? (strtotime($first) ?: null) : null;
    }

    /** Own server groups and the server order, kept with the account so every device shows the same. */
    #[Renderless]
    public function saveOverviewGroups(array $groups, ?string $order = 'name'): array
    {
        $clean = ServerGroups::clean(['groups' => $groups, 'order' => $order]);
        Preferences::set($this->user(), 'overview.groups', $clean);

        return $clean;
    }

    /** Host health for the Healthy button in the header, on the overview and on the Admin page alike. */
    #[Renderless]
    public function hostHealth(): array
    {
        return $this->user()->isRootAdmin() ? HostHealth::snapshot() : [];
    }

    #[Renderless]
    public function refreshHostHealth(): array
    {
        return $this->user()->isRootAdmin() ? HostHealth::refresh() : [];
    }

    #[Renderless]
    public function notificationPage(int $page = 1, bool $archived = false): array
    {
        return Bell::page($this->user(), $page, $archived);
    }

    /** @param list<string> $ids empty for every notification */
    #[Renderless]
    public function markNotifications(array $ids, bool $read = true): array
    {
        Bell::mark($this->user(), $ids, $read);

        return Bell::page($this->user());
    }

    /** @param list<string> $ids empty for "Clear read": every read notification moves to Archived */
    #[Renderless]
    public function archiveNotifications(array $ids = []): array
    {
        Bell::archiveNotifications($this->user(), $ids);

        return Bell::page($this->user());
    }

    /**
     * What this account gets on its devices, for the window with every notification; null while app notifications
     * are off for the panel.
     *
     * @return array{key: string, current: bool, messages: bool, pelican: bool, updates: ?bool, scheduler: ?array{text: string, cron: ?string}, devices: list<array{device: string, label: string, added: string, last: ?string, this: bool}>}|null
     */
    #[Renderless]
    public function pushSettings(?string $endpoint): ?array
    {
        if (! Push::enabled()) {
            return null;
        }
        $user = $this->user();
        $current = Push::current($user, $endpoint)?->device;

        // Pelican's scheduler sends the notifications: when it stopped, the window says so (with the cron job for root
        // admins), with Explain's button when Explain is installed.
        $scheduler = null;
        if (Scheduler::stalled()) {
            $text = __($user->isRootAdmin() ? 'simplify::push.scheduler_admin' : 'simplify::push.scheduler_user');
            $scheduler = ['text' => $text, 'cron' => $user->isRootAdmin() ? Scheduler::cron() : null, 'problem' => ToastProblems::forText(__('simplify::push.scheduler').' '.$text)];
        }

        return [
            'key' => Push::publicKey(),
            'current' => $current !== null,
            'messages' => Push::wants($user, 'messages'),
            'pelican' => Push::wants($user, 'pelican'),
            'scheduler' => $scheduler,
            'updates' => $user->isRootAdmin() ? Push::wants($user, 'updates') : null,
            'devices' => Push::devices($user)->map(fn (PushDevice $device) => [
                'device' => $device->device,
                'label' => $device->label,
                'added' => __('simplify::push.added', ['time' => $device->created_at->diffForHumans()]),
                'last' => $device->last_sent_at ? __('simplify::push.last', ['time' => $device->last_sent_at->diffForHumans()]) : null,
                'this' => $device->device === $current,
            ])->values()->all(),
        ];
    }

    /** Removes one of this account's devices (by its id from pushSettings). */
    #[Renderless]
    public function pushRemove(string $device): void
    {
        abort_unless(Push::enabled() && preg_match('/^[A-Za-z0-9_-]{1,128}$/', $device) === 1, 403);
        Push::remove($this->user(), $device);
    }

    #[Renderless]
    public function pushChoose(string $kind, bool $on): void
    {
        $user = $this->user();
        abort_unless(Push::enabled() && (in_array($kind, ['messages', 'pelican'], true) || ($kind === 'updates' && $user->isRootAdmin())), 403);
        Push::choose($user, $kind, $on);
    }

    /**
     * @param  array<string, mixed>  $subscription
     * @return array{ok: bool, message: string, problem?: ?string}
     */
    #[Renderless]
    public function pushOn(array $subscription, string $label): array
    {
        abort_unless(Push::enabled(), 403);
        try {
            Push::subscribe($this->user(), $subscription, $label);
        } catch (InvalidArgumentException) {
            $message = __('simplify::push.unsupported');

            return ['ok' => false, 'message' => $message, 'problem' => ToastProblems::forText($message)];
        }

        return ['ok' => true, 'message' => __('simplify::push.on')];
    }

    #[Renderless]
    public function pushOff(string $endpoint): void
    {
        Push::remove($this->user(), $endpoint);
    }

    /** @return array{ok: bool, gone: bool, message: string, problem: ?string} */
    #[Renderless]
    public function pushTest(?string $endpoint): array
    {
        $device = Push::current($this->user(), $endpoint);
        $result = $device ? Push::test($device, __('simplify::push.test_title'), __('simplify::push.test_body')) : 'gone';

        $message = __('simplify::push.test_'.$result);

        return ['ok' => $result === 'sent', 'gone' => $result === 'gone', 'message' => $message, 'problem' => $result === 'sent' ? null : ToastProblems::forText($message)];
    }

    /**
     * Explain's button for one of Simplify's error messages (ToastProblems::KEYS): the error id, or null without Explain.
     * A server is only passed on when this user may see it.
     */
    #[Renderless]
    public function explainError(string $key, ?string $uuid = null): ?string
    {
        $server = $uuid === null ? null : ServerQuery::for($this->user())->where('servers.uuid', $uuid)->first();

        return ToastProblems::forKey($key, $server);
    }

    private function user(): User
    {
        $user = user();
        abort_if($user === null, 403);

        return $user;
    }
}
