<?php

// Loads Simplify inside a real Pelican panel and opens its pages. Run from the panel folder after
// `php artisan p:plugin:install simplify`: php plugins/simplify/tests/panel/smoke.php
use App\Enums\ContainerStatus;
use App\Enums\CustomizationKey;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Pages\Health;
use App\Filament\Admin\Pages\ListLogs;
use App\Filament\Admin\Pages\Settings as PelicanSettings;
use App\Filament\Admin\Resources\ApiKeys\Pages\ListApiKeys;
use App\Filament\Admin\Resources\Webhooks\Pages\ListWebhookConfigurations;
use App\Filament\Server\Resources\Files\Pages\ListFiles;
use App\Filament\Server\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Server\Resources\Schedules\ScheduleResource;
use App\Filament\Server\Resources\Subusers\Pages\ListSubusers;
use App\Jobs\Plugin\UpdatePlugin;
use App\Models\ActivityLog;
use App\Models\Egg;
use App\Models\Node;
use App\Models\Plugin;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Server;
use App\Models\Subuser;
use App\Models\Task;
use App\Models\User;
use App\Notifications\MailTested;
use App\Services\Helpers\HubCredentials;
use Boquizo\FilamentLogViewer\Pages\ListLogs as LogViewerPage;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Navigation\NavigationManager;
use Filament\Notifications\Notification;
use Filament\Support\Colors\Color;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\Concerns\InteractsWithAuthentication;
use Illuminate\Foundation\Testing\Concerns\InteractsWithSession;
use Illuminate\Foundation\Testing\Concerns\MakesHttpRequests;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\ViewException;
use Livewire\Component;
use Livewire\Exceptions\ComponentNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;
use Simplify\Core\Addons\Button;
use Simplify\Core\Addons\Catalog;
use Simplify\Core\Announcements\Filament\AnnouncementResource;
use Simplify\Core\Announcements\Filament\ManageAnnouncements;
use Simplify\Core\Announcements\Livewire\AnnouncementBars;
use Simplify\Core\Announcements\Mail\AnnouncementMail;
use Simplify\Core\Announcements\Models\Announcement;
use Simplify\Core\Announcements\Services\Bell as AnnouncementBell;
use Simplify\Core\Announcements\Services\Email as AnnouncementEmail;
use Simplify\Core\Announcements\Services\StartAnnouncements;
use Simplify\Core\Announcements\Services\TaskWaits;
use Simplify\Core\Announcements\Services\WeeklyAnnouncements;
use Simplify\Core\Announcements\Support\Diagnose;
use Simplify\Core\Announcements\Support\FormData;
use Simplify\Core\Announcements\Support\Rules;
use Simplify\Core\Announcements\Support\StartTrigger;
use Simplify\Core\Announcements\Support\TaskAnnouncement;
use Simplify\Core\Announcements\Support\Weekly;
use Simplify\Core\Announcements\Tasks\AnnouncementTask;
use Simplify\Core\Embed\Filament\EmbedSettings;
use Simplify\Core\Embed\Filament\Website as EmbedWebsite;
use Simplify\Core\Embed\Services\EggLogo;
use Simplify\Core\Embed\Services\EmbedDetails;
use Simplify\Core\Embed\Services\EmbedOptions;
use Simplify\Core\Embed\Services\EmbedServers;
use Simplify\Core\Embed\Services\Incidents;
use Simplify\Core\Embed\Services\ServerList;
use Simplify\Core\Embed\Services\StatusAddress;
use Simplify\Core\Embed\Services\Uptime;
use Simplify\Core\Filament\Admin\CategoryFilter;
use Simplify\Core\Filament\Admin\HealthLimits;
use Simplify\Core\Filament\Admin\Pages\Settings;
use Simplify\Core\Filament\Admin\Pages\Setup;
use Simplify\Core\Filament\Admin\Pages\SetupDone;
use Simplify\Core\Filament\Admin\PelicanPart;
use Simplify\Core\Filament\Admin\PluginBatch;
use Simplify\Core\Filament\Admin\PluginFeeds;
use Simplify\Core\Filament\Admin\SlowLists;
use Simplify\Core\Filament\App\Pages\Connections;
use Simplify\Core\Filament\App\Pages\Overview;
use Simplify\Core\Filament\Server\ServerPage;
use Simplify\Core\Health\HostHealth;
use Simplify\Core\Mail\MailLook;
use Simplify\Core\Models\Setting;
use Simplify\Core\Overview\AdminMenu;
use Simplify\Core\Overview\AdminTree;
use Simplify\Core\Overview\Artwork;
use Simplify\Core\Overview\Bell as OverviewBell;
use Simplify\Core\Overview\Listing;
use Simplify\Core\Overview\Power;
use Simplify\Core\Push\PluginUpdates;
use Simplify\Core\Push\Push;
use Simplify\Core\Push\UpdateNotices;
use Simplify\Core\Push\WebPush;
use Simplify\Core\Server\Looks;
use Simplify\Core\Server\ServerActions;
use Simplify\Core\Server\ServerMenu;
use Simplify\Core\Subdomains\Filament\AutomaticSubdomains;
use Simplify\Core\Subdomains\Filament\ServerSubdomain;
use Simplify\Core\Subdomains\Models\Subdomain;
use Simplify\Core\Subdomains\Services\Settings as SubdomainSettings;
use Simplify\Core\Subdomains\Subdomains;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\Brand;
use Simplify\Core\Support\FreshViews;
use Simplify\Core\Support\Maintenance;
use Simplify\Core\Support\PanelSettings;
use Simplify\Core\Support\Preferences;
use Simplify\Core\Support\SafeCache;
use Simplify\Core\Support\StaleCode;
use Simplify\Core\WebApp\WebApp;
use Spatie\Health\ResultStores\ResultStore;
use Spatie\Health\ResultStores\StoredCheckResults\StoredCheckResult;
use Spatie\Health\ResultStores\StoredCheckResults\StoredCheckResults;
use Spatie\Permission\Models\Permission;

define('LARAVEL_START', microtime(true));
require getcwd().'/vendor/autoload.php';
// Each step gets a fresh application, like a real request: Filament keeps panel state (render hooks, plugins) for
// the whole process, so opening an admin page and then an app page in one application fails where a browser would not.
function boot(): Application
{
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    // Laravel's own handler prints an error outside a step and still exits with 0, which would leave CI green
    // without testing anything.
    set_exception_handler(function (Throwable $e): void {
        echo 'FAIL setup: '.get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
        exit(1);
    });

    return $app;
}
boot();

$failed = false;
$passed = 0;
function step(string $what, callable $run): void
{
    global $failed, $passed;
    try {
        $run(boot());
        $passed++;
        echo "PASS $what\n";
    } catch (Throwable $e) {
        $failed = true;
        echo "FAIL $what: ".get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
    }
}
function visit(User $user, string $url, array $headers = []): TestResponse
{
    $client = new class(app())
    {
        use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

        public function __construct(public $app) {}
    };

    // Each visit as its own request, as on a real panel: Pelican rc.5 ties the session to the signed-in device
    // (TrackUserSession), so a session left by another user's visit would sign this one out, and Filament's navigation
    // would keep the menu of the panel visited before.
    app('session')->flush();
    app('auth')->forgetGuards();
    app()->forgetInstance(NavigationManager::class);

    return $client->actingAs($user)->get($url, $headers);
}
// Livewire's own assertions need PHPUnit's configuration, which a plain script does not have.
function noErrors(Testable $component): void
{
    if ($component->errors()->isNotEmpty()) {
        throw new RuntimeException('validation failed: '.json_encode($component->errors()->toArray()));
    }
}
function expectOk(TestResponse $response, string $url): void
{
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException('HTTP '.$response->getStatusCode().' at '.$url.($response->exception ? ': '.$response->exception->getMessage() : ''));
    }
}

final class SmokeAddon extends Addon
{
    public function id(): string
    {
        return 'smoke-addon';
    }

    public function name(): string
    {
        return 'Smoke add-on';
    }

    public function overviewDefaults(?User $user): array
    {
        return ['cardWidth' => $user === null ? 'narrow' : 'wide', 'columns' => 4, 'bad key' => 1];
    }
}

final class HostingAddon extends Addon
{
    public function id(): string
    {
        return 'hosting-addon';
    }

    public function name(): string
    {
        return 'Hosting add-on';
    }

    public function serverLinks(Server $server): array
    {
        // As Simplify-Hosting: a suspended server's link is the open invoice, the card's main button.
        return $server->status?->value === 'suspended'
            ? [new Button('Pay invoice', 'https://billing.example.com/pay/'.$server->uuid, 'tabler-receipt', primary: true)]
            : [new Button('Upgrade this server', 'https://billing.example.com/s/'.$server->uuid)];
    }

    public function customerLinks(User $user): array
    {
        return [new Button('Client area', 'https://billing.example.com/clientarea', 'tabler-receipt'), new Button('Order a server', 'https://billing.example.com/order')];
    }

    public function hostModeDefault(): bool
    {
        return true;
    }
}

final class BadgeAddon extends Addon
{
    public static int $asked = 0;

    public function id(): string
    {
        return 'badge-addon';
    }

    public function name(): string
    {
        return 'Badge add-on';
    }

    public function tileBadges(Server $server): array
    {
        self::$asked++;

        return ['smoke-badge'];
    }
}

final class AccountAddon extends Addon
{
    public function id(): string
    {
        return 'account-addon';
    }

    public function name(): string
    {
        return 'Account add-on';
    }

    public function accountPages(User $user): array
    {
        return [new Button('Steam', url('/steam-key'), 'tabler-brand-steam'), new Button('Elsewhere', 'https://example.com/account', 'tabler-world')];
    }
}

final class SteamConnectionRow extends Component
{
    public function render(): string
    {
        return '<div class="smoke-connection-row">Steam account row</div>';
    }
}

final class ConnectionsAddon extends Addon
{
    public function id(): string
    {
        return 'connections-addon';
    }

    public function name(): string
    {
        return 'Connections add-on';
    }

    public function connections(User $user): array
    {
        // A class that is not a Livewire component is left out.
        return [SteamConnectionRow::class, stdClass::class];
    }
}

final class SettingsFormRow extends Component
{
    public function render(): string
    {
        return '<div class="smoke-settings-form" data-simplify-unsaved data-simplify-save="save">Settings form row</div>';
    }
}

final class LockActions extends Component
{
    public string $server = '';

    public function render(): string
    {
        return '<div class="smoke-lock-actions">Force kill · Retry</div>';
    }
}

/** Dresses the public status page the way Themes does (Addon::statusPageHead/statusPageBody, API 11). */
final class StatusThemeAddon extends Addon
{
    /** Only during its own step: a tag stays for the rest of the run. */
    public static bool $on = false;

    public function id(): string
    {
        return 'status-theme-addon';
    }

    public function name(): string
    {
        return 'Status theme add-on';
    }

    public function statusPageHead(): string
    {
        return self::$on ? '<style data-smoke-theme>:root{--simplify-embed-card:#123456}</style>' : '';
    }

    public function statusPageBody(): string
    {
        return self::$on ? '<script data-smoke-theme src="/smoke-theme.js" defer></script>' : '';
    }
}

/** Locks a server the way Egg Updates locks its test server (Addon::lockedServer, API 10). */
final class LockAddon extends Addon
{
    public function id(): string
    {
        return 'lock-addon';
    }

    public function name(): string
    {
        return 'Lock add-on';
    }

    public function lockedServer(Server $server): ?array
    {
        return str_starts_with($server->name, 'Egg update test: ') ? ['notice' => 'This test server is removed when the egg update is done.', 'actions' => LockActions::class] : null;
    }
}

final class FormAddon extends Addon
{
    public function id(): string
    {
        return 'form-addon';
    }

    public function name(): string
    {
        return 'Form add-on';
    }

    public function description(): string
    {
        return 'What the form add-on does.';
    }

    public function settingsUrl(): ?string
    {
        return url('/form-addon-settings');
    }

    public function settingsForm(): ?string
    {
        return SettingsFormRow::class;
    }
}

/** An add-on of someone else with a page of its own, and with an entry of API 19 that says at which subject its settings stand. */
final class SubjectAddon extends Addon
{
    public function id(): string
    {
        return 'subject-addon';
    }

    public function name(): string
    {
        return 'Subject add-on';
    }

    public function settingsForm(): ?string
    {
        return SettingsFormRow::class;
    }

    public function adminPages(): array
    {
        return [
            ['key' => 'smoke-reports', 'label' => 'Smoke reports', 'url' => url('/admin/smoke-reports')],
            ['group' => 'connections', 'key' => 'smoke-billing', 'label' => 'Smoke billing', 'part' => 'customers'],
        ];
    }
}

final class LinkAddon extends Addon
{
    public function id(): string
    {
        return 'link-addon';
    }

    public function name(): string
    {
        return 'Link add-on';
    }

    public function settingsUrl(): ?string
    {
        return url('/link-addon-settings');
    }
}

// Pelican 1.0 has no users.root_admin column: root admins have the root admin role.
$admin = User::where('email', 'smoke-simplify@example.com')->first()
    ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-simplify@example.com']));
$admin->syncRoles(Role::getRootAdmin());

step('a panel with settings opens them, a new panel opens the setup, and finishing it saves the answers', function () use ($admin) {
    // CI took this panel over from PelicanSimplify: it has settings but never finished the setup.
    $response = visit($admin, Settings::getUrl(panel: 'admin'));
    if ($response->isRedirect()) {
        throw new RuntimeException('a panel with settings was sent to the setup: '.$response->headers->get('Location'));
    }
    // A new panel: nothing saved yet.
    Setting::query()->delete();
    PanelSettings::save([]);
    $response = visit($admin, Settings::getUrl(panel: 'admin'));
    if (! $response->isRedirect() || ! str_contains((string) $response->headers->get('Location'), 'simplify/setup')) {
        throw new RuntimeException('the settings did not open the setup first (HTTP '.$response->getStatusCode().')');
    }
    $url = Setup::getUrl(panel: 'admin');
    $page = visit($admin, $url);
    expectOk($page, $url);
    if (! str_contains($page->getContent(), 'pelican.dev/plugins/simplify-servermaker') || ! str_contains($page->getContent(), 's-addon-card')) {
        throw new RuntimeException('the setup does not recommend the add-ons');
    }
    // Themes is one of the add-ons made for Simplify: its card names it, says what it does and links to its Hub page.
    foreach (['pelican.dev/plugins/simplify-themes', '</small>Themes</span>', 'Make your own look for the panel: colours, background, fonts and shapes, with a live preview.'] as $part) {
        if (! str_contains($page->getContent(), $part)) {
            throw new RuntimeException('the setup does not recommend Themes: no '.$part);
        }
    }
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $setup = Livewire\Livewire::actingAs($admin)->test(Setup::class)
        ->set('data.support_url', 'mailto:help@example.com')->set('data.accent', '#a9b4f2')
        ->set('data.brand_font', 'monocraft')->set('data.brand_effect', 'glow')->set('data.brand_colour', 'accent')->call('finish');
    noErrors($setup);
    if (! PanelSettings::get('setup_done') || PanelSettings::get('support_url') !== 'mailto:help@example.com'
        || PanelSettings::get('brand_font') !== 'monocraft' || PanelSettings::get('brand_effect') !== 'glow' || PanelSettings::get('brand_colour') !== 'accent' || PanelSettings::get('accent') !== '#a9b4f2') {
        throw new RuntimeException('the setup was not saved: '.json_encode(PanelSettings::all()));
    }
    // The page after the setup, with each add-on's own settings. The top bar shows the new font and style from the
    // next request on, and this script is a single request.
    $url = SetupDone::getUrl(panel: 'admin');
    $page = visit($admin, $url);
    expectOk($page, $url);
    if (! str_contains($page->getContent(), 's-done')) {
        throw new RuntimeException('the page after the setup misses its add-on list');
    }
    PanelSettings::save(['brand_font' => 'inter', 'brand_effect' => 'plain', 'brand_colour' => 'solid']);
});
step('opening the panel shows the overview, unless Pelican is the start page', function () use ($admin) {
    $home = visit($admin, url('/'));
    if (! $home->isRedirect(Overview::getUrl(panel: 'app'))) {
        throw new RuntimeException('the panel opened without the overview (HTTP '.$home->getStatusCode().')');
    }
    PanelSettings::save(['start_page' => 'pelican']);
    try {
        expectOk(visit($admin, url('/')), url('/'));
    } finally {
        PanelSettings::save(['start_page' => 'overview']);
    }
});
step('settings page renders without a row of tabs over it (the breadcrumb switches), Pelican as a link without frames', function () use ($admin) {
    $url = Settings::getUrl(panel: 'admin');
    $response = visit($admin, $url);
    expectOk($response, $url);
    $html = $response->getContent();
    auth()->setUser($admin);
    $menu = collect(Settings::menu())->keyBy('key');
    if (! str_contains($html, 's-settings-tabs') || str_contains($html, 's-settings-nav') || ! $menu->has('settings:appearance') || ! $menu->has('settings:emails')) {
        throw new RuntimeException('the settings menu is incomplete: '.json_encode($menu->pluck('group', 'key')));
    }
    // The header's create popup has a frame of its own, and so has the example email of Settings › Emails (a srcdoc
    // without scripts, never a page); nothing else on the page may be one.
    if (preg_match('/<iframe(?![^>]*(?:ps-create-frame|s-mail-preview-frame))/', $html) || str_contains((string) ($menu['settings:emails']['url'] ?? ''), 'simplify_embed')) {
        throw new RuntimeException('Pelican\'s settings are still in a frame');
    }
    // V72: Settings is one part of the Admin menu, with System, Appearance and Website; the breadcrumb's switcher lists a group.
    $tree = collect(AdminTree::group(array_merge(...array_column(AdminMenu::items(), 'items')) ?: [], Settings::menu(), Settings::namespaces()))->keyBy('key');
    $lines = fn (string $group) => array_column($tree[$group]['pages'] ?? [], 'key');
    $system = ['settings:general', 'pluginresource', 'settings:maintenance', 'settings:emails', 'settings:signin', 'apikeyresource', 'webhookresource', 'settings:advanced'];
    if (array_values(array_intersect($system, $lines('system'))) !== $lines('system') || array_diff($system, ['webhookresource'], $lines('system')) !== [] || $lines('appearance') !== ['settings:appearance', 'settings:app'] || array_slice($lines('website'), 0, 6) !== array_map(fn (string $part) => 'website:'.$part, EmbedSettings::PARTS)) {
        throw new RuntimeException('the settings are not in their groups: '.$tree->map(fn ($section) => array_column($section['pages'], 'key'))->toJson());
    }
    // No version line in the head (it is in the panel's footer) and Run setup again only on General, as a button in
    // its list (Jeroen 3-11). No line under it that says what Save does (V73).
    if (str_contains($html, 'fi-header-subheading') || ! str_contains($html, 's-settings-setup') || str_contains($html, 's-settings-note')) {
        throw new RuntimeException('the settings head still has the version line or Run setup again');
    }
    // Run setup again is a section of its own: a title, what it does and a button with its name, not an icon only (Jeroen 5-11).
    if (! preg_match('~class="s-action-row s-settings-setup">\s*<p[^>]*>[^<]+</p>\s*<a class="s-btn"[^>]*>.*?<span>'.preg_quote(e(__('simplify::setup.again')), '~').'</span>~s', $html)) {
        throw new RuntimeException('Run setup again is not a labelled button with its explanation');
    }
    // Appearance keeps colour, name and logo (V53), with the name's style: what the setup sets stays in reach (K-B141).
    if (! str_contains($html, 'class="s-presets"') || ! str_contains($html, 'brand_name')) {
        throw new RuntimeException('Appearance on the settings page lacks the name or its style');
    }
    // A settings page of its own (Website) has no row of tabs either; its page name in the breadcrumb switches.
    $embed = EmbedSettings::getUrl(panel: 'admin');
    $page = visit($admin, $embed);
    expectOk($page, $embed);
    if (str_contains($page->getContent(), 's-settings-nav') || ! str_contains($page->getContent(), 'ps-admin-crumb-switch')) {
        throw new RuntimeException('Website still has a settings row of tabs, or no switcher in its breadcrumb');
    }
});
step('a tagged add-on shows on the settings page', function ($app) use ($admin) {
    $app->tag([SmokeAddon::class], AddonRegistry::TAG);
    $url = Settings::getUrl(panel: 'admin');
    $response = visit($admin, $url);
    expectOk($response, $url);
    if (! str_contains($response->getContent(), 'Smoke add-on')) {
        throw new RuntimeException('the add-on is not listed');
    }
});
step('Settings › Plugins: every add-on with settings has its own line; the list of add-ons holds no forms (K-B153, V72)', function ($app) use ($admin) {
    $app->tag([FormAddon::class, LinkAddon::class], AddonRegistry::TAG);
    // The add-on's own leaf: its explanation first and its own form under it, under its name; not the other add-ons.
    $url = Settings::addonUrl('form-addon');
    $response = visit($admin, $url);
    expectOk($response, $url);
    $html = $response->getContent();
    if (! preg_match('/class="s-addon-page".*?What the form add-on does\..*?smoke-settings-form/s', $html) || ! str_contains($html, 'Form add-on')) {
        throw new RuntimeException('the add-on\'s page does not show its explanation and settings form');
    }
    // (The Admin menu beside it names every add-on; the list's rows are what must be gone.)
    if (str_contains($html, 's-addon-row')) {
        throw new RuntimeException('the add-on\'s page still shows the add-on list');
    }
    // The list: a row per add-on with a button to its leaf, no settings forms in it.
    $list = Settings::getUrl(['tab' => 'addons'], panel: 'admin');
    $response = visit($admin, $list);
    expectOk($response, $list);
    $html = $response->getContent();
    if (str_contains($html, 'smoke-settings-form') || ! preg_match('~class="s-row s-addon-row".*?Form add-on.*?<a class="s-btn" href="'.preg_quote(e($url), '~').'"~s', $html) || ! preg_match('~class="s-row s-addon-row".*?Link add-on.*?<a class="s-btn" href="[^"]*/link-addon-settings"~s', $html)) {
        throw new RuntimeException('the add-on list still holds a settings form, or a button is missing');
    }
    auth()->setUser($admin);
    $menu = collect(Settings::menu())->keyBy('key');
    if (($menu['addon:form-addon']['url'] ?? null) !== $url || ($menu['addon:form-addon']['group'] ?? null) !== 'addons' || ! $menu->has('addon:link-addon')) {
        throw new RuntimeException('an add-on with settings is not a leaf under Simplify add-ons: '.$menu->keys()->toJson());
    }
});
step('an add-on of someone else has its settings under Settings › Plugins and its page under Plugins, below Simplify\'s and without the logo (V72)', function ($app) use ($admin) {
    $app->tag([SubjectAddon::class, SmokeAddon::class], AddonRegistry::TAG);
    auth()->setUser($admin);
    $menu = collect(Settings::menu())->keyBy('key');
    if (($menu['addon:subject-addon']['group'] ?? null) !== 'addons' || ($menu['addon:subject-addon']['label'] ?? null) !== 'Subject add-on' || $menu['addon:subject-addon']['ours'] || $menu['addon:subject-addon']['url'] !== Settings::addonUrl('subject-addon')) {
        throw new RuntimeException('the add-on has no line of its own by its name: '.$menu->toJson());
    }
    if (($menu['page:smoke-reports']['group'] ?? null) !== 'plugins' || $menu->has('page:smoke-billing')) {
        throw new RuntimeException('its page is not under Plugins, or an entry without an address became a line: '.$menu->keys()->toJson());
    }
    // The menu is built once per request, and this script is one request.
    Once::flush();
    $url = Settings::getUrl(panel: 'admin');
    $html = visit($admin, $url)->getContent();
    $side = substr($html, (int) strpos($html, 'class="ps-host-parts"'));
    if (! preg_match('~<a class="ps-host-group-head ps-side-menu-group" href="[^"]*/admin/smoke-reports".*?</a>~s', $side, $line) || str_contains($line[0], 'ps-host-ours')) {
        throw new RuntimeException('the page of another add-on is not in the menu, or has the Simplify logo');
    }
    if (! str_contains($side, e(__('simplify::menu.areas.settings'))) || ! str_contains($side, e(__('simplify::menu.areas.plugins')))) {
        throw new RuntimeException('the Admin menu misses the headings Settings and Plugins');
    }
});
step('Pelican\'s settings stand with their subject: each part shows and saves only its own, and nothing is out of reach (V72)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $names = function (string $class, array $parameters = []) use ($admin): array {
        $page = Livewire\Livewire::actingAs($admin)->test($class, $parameters);
        noErrors($page);

        return array_keys((array) $page->get('data'));
    };
    // Every field of Pelican's own page is in exactly one part.
    $whole = $names(PelicanSettings::class);
    $parts = [];
    foreach (['interface', 'signin', 'email', 'api', 'webhooks', 'advanced'] as $part) {
        $parts[$part] = $names(PelicanPart::class, ['part' => $part]);
    }
    $all = array_merge(...array_values($parts));
    // console_font is Pelican's upload for the visitor's own profile, never written to the settings.
    $lost = array_diff($whole, $all, ['console_font']);
    $twice = array_diff(array_keys(array_filter(array_count_values($all), fn (int $count) => $count > 1)), ['console_font']);
    if ($lost !== [] || $twice !== []) {
        throw new RuntimeException('fields of Pelican out of reach or in two places: '.json_encode([$lost, $twice]));
    }
    foreach (['interface' => 'APP_NAME', 'signin' => 'APP_2FA_REQUIRED', 'email' => 'MAIL_FROM_ADDRESS', 'api' => 'APP_API_CLIENT_RATELIMIT', 'webhooks' => 'APP_WEBHOOK_PRUNE_DAYS', 'advanced' => 'APP_DEBUG'] as $part => $field) {
        if (! in_array($field, $parts[$part], true)) {
            throw new RuntimeException("$field is not in the part $part: ".json_encode($parts[$part]));
        }
    }
    // Saving a part writes that part to Pelican's file, stays on the page and keeps what was typed.
    $file = app()->environmentFilePath();
    $before = (string) file_get_contents($file);
    try {
        $page = Livewire\Livewire::actingAs($admin)->test(PelicanPart::class, ['part' => 'webhooks'])->set('data.APP_WEBHOOK_PRUNE_DAYS', 47)->call('save');
        noErrors($page);
        $page->assertNoRedirect();
        $after = (string) file_get_contents($file);
        if (! str_contains($after, 'APP_WEBHOOK_PRUNE_DAYS=47') || (int) $page->get('data.APP_WEBHOOK_PRUNE_DAYS') !== 47) {
            throw new RuntimeException('the part was not saved, or the field went back: '.json_encode($page->get('data')));
        }
        $keys = fn (string $text) => preg_match_all('/^([A-Z0-9_]+)=/m', $text, $match) ? $match[1] : [];
        if (array_diff($keys($after), $keys($before), ['APP_WEBHOOK_PRUNE_DAYS']) !== []) {
            throw new RuntimeException('saving one part wrote settings of another: '.json_encode(array_diff($keys($after), $keys($before))));
        }
    } finally {
        File::put($file, $before);
        Artisan::call('config:clear');
    }
    // Each part shows where it belongs, also under Pelican's own lists.
    foreach (['appearance' => 'interface', 'emails' => 'email', 'signin' => 'signin', 'advanced' => 'advanced'] as $tab => $part) {
        $url = Settings::getUrl(['tab' => $tab], panel: 'admin');
        $page = visit($admin, $url);
        expectOk($page, $url);
        if (substr_count($page->getContent(), 'class="s-pelican-part"') !== 1) {
            throw new RuntimeException("Pelican's part $part is not on $url");
        }
    }
    foreach ([ListApiKeys::class, ListWebhookConfigurations::class] as $list) {
        $url = $list::getUrl(panel: 'admin');
        $page = visit($admin, $url);
        expectOk($page, $url);
        if (substr_count($page->getContent(), 'class="s-pelican-part"') !== 1) {
            throw new RuntimeException("Pelican's part is not under the list on $url");
        }
    }
});
step('the limits of a node are on Health and save there (V72)', function () use ($admin) {
    $before = PanelSettings::all();
    try {
        $url = Health::getUrl(panel: 'admin');
        if (! str_contains(visit($admin, $url)->getContent(), 's-health-limits')) {
            throw new RuntimeException('Health has no limits');
        }
        $limits = Livewire\Livewire::actingAs($admin)->test(HealthLimits::class)->set('data.load_warning', 61)->set('data.load_critical', 88)->call('save');
        noErrors($limits);
        if (PanelSettings::get('load_warning') !== 61 || PanelSettings::get('load_critical') !== 88 || PanelSettings::get('accent') !== $before['accent'] || PanelSettings::get('brand_name') !== $before['brand_name']) {
            throw new RuntimeException('the limits were not saved, or something else changed with them');
        }
    } finally {
        PanelSettings::save($before);
    }
});
step('the stylesheet and logo are served with a long cache, styles and scripts gzipped', function () use ($admin) {
    foreach (['simplify.css' => 'text/css', 'logo.svg' => 'image/svg+xml'] as $name => $type) {
        $url = Assets::url($name);
        $response = visit($admin, $url);
        expectOk($response, $url);
        if (! str_starts_with((string) $response->headers->get('Content-Type'), $type)) {
            throw new RuntimeException("$name has type ".$response->headers->get('Content-Type'));
        }
    }
    // Pelican's web server compresses only HTML: Simplify gzips its own styles and scripts.
    foreach (['dashboard.css', 'dashboard.js'] as $name) {
        $response = visit($admin, Assets::url($name), ['Accept-Encoding' => 'gzip, deflate, br']);
        expectOk($response, $name);
        if ($response->headers->get('Content-Encoding') !== 'gzip' || gzdecode((string) $response->getContent()) !== file_get_contents((string) Assets::path($name))) {
            throw new RuntimeException("$name is not sent gzipped (Content-Encoding: ".$response->headers->get('Content-Encoding').')');
        }
    }
    $response = visit($admin, '/simplify/assets/plugin.json');
    if ($response->getStatusCode() !== 404) {
        throw new RuntimeException('a file outside the list is served');
    }
});
step('every panel page loads the stylesheet', function () use ($admin) {
    $url = Settings::getUrl(panel: 'admin');
    if (! str_contains(visit($admin, $url)->getContent(), '/simplify/assets/simplify.css?v=')) {
        throw new RuntimeException('the stylesheet link is missing');
    }
});
step('the settings have no Browse Hub: no tab, nothing in the row or the Admin menu, and the Hub is never read', function () use ($admin) {
    $asked = [];
    Http::fake(['pelican.dev/*' => function ($request) use (&$asked) {
        $asked[] = $request->url();

        return Http::response(['last_page' => 1, 'data' => []]);
    }]);
    // The address of the tab it once had opens the settings on their first tab.
    $url = Settings::getUrl(['tab' => 'hub'], panel: 'admin');
    $response = visit($admin, $url);
    expectOk($response, $url);
    auth()->setUser($admin);
    if (collect(Settings::menu())->pluck('key')->contains('settings:hub') || in_array('hub', Settings::TABS, true)) {
        throw new RuntimeException('Browse Hub is still a tab, or in the Admin menu');
    }
    foreach (['Browse Hub', 'settings.hub.', 'simplify-core-browse-hub', 's-hub-'] as $left) {
        if (str_contains($response->getContent(), $left)) {
            throw new RuntimeException("the settings page still holds $left");
        }
    }
    if ($asked !== []) {
        throw new RuntimeException('the settings page read the Hub: '.json_encode($asked));
    }
});
$server = Server::query()->first() ?? Server::factory()->create(['owner_id' => $admin->id, 'name' => 'Smoke server']);
step('the overview renders with the server card', function () use ($admin, $server) {
    $url = Overview::getUrl(panel: 'app');
    $response = visit($admin, $url);
    expectOk($response, $url);
    if (! str_contains($response->getContent(), 'pelicanSimplify(') || ! str_contains($response->getContent(), '/simplify/assets/dashboard.js?v=')) {
        throw new RuntimeException('the overview script is missing');
    }
    // P-10: placeholders while Simplify starts, never a white page (dashboard/boot.blade.php, tests/boot.cjs).
    if (! str_contains($response->getContent(), 'class="ps-boot is-overview"')) {
        throw new RuntimeException('the overview has no placeholders while it starts');
    }
    $card = collect(Listing::for($admin))->firstWhere('uuid', $server->uuid);
    if ($card === null || $card['name'] !== $server->name || ! isset($card['status'], $card['usage'])) {
        throw new RuntimeException('the server has no card: '.json_encode($card));
    }
});
step('an overview card has the egg\'s own icon and the kind from its tags (K-B115)', function () use ($admin, $server) {
    // The list loads only the egg columns the cards read: the icon is stored under the egg's uuid, the kind reads the tags.
    $egg = $server->egg;
    $before = DB::table('eggs')->where('id', $egg->id)->first(['name', 'features', 'tags']);
    DB::table('eggs')->where('id', $egg->id)->update(['name' => 'Smoke egg', 'features' => '[]', 'tags' => '["discord"]']);
    // Pelican versions with egg icons keep them as files on the public disk.
    $icon = method_exists($egg, 'writeIcon') ? $egg->writeIcon('png', (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==')) : null;
    try {
        $card = collect(Listing::for($admin))->firstWhere('uuid', $server->uuid);
        if (($card['kind'] ?? null) !== 'discord') {
            throw new RuntimeException('the card does not read the egg\'s tags: '.json_encode($card['kind'] ?? null));
        }
        if ($icon !== null && ! str_ends_with((string) ($card['egg_icon'] ?? ''), '/'.basename($icon))) {
            throw new RuntimeException('the card does not show the egg\'s icon: '.json_encode($card['egg_icon'] ?? null));
        }
    } finally {
        DB::table('eggs')->where('id', $egg->id)->update((array) $before);
        if ($icon !== null) {
            Storage::disk('public')->delete($icon);
        }
    }
});
step('the SFTP link on a server page names the account once (K-B71)', function () use ($admin, $server) {
    $sftp = Listing::one($admin, $server)['sftp'] ?? null;
    $username = $admin->username.'.'.$server->uuid_short;
    $url = (string) ($sftp['url'] ?? '');
    if (($sftp['username'] ?? null) !== $username || ! str_starts_with($url, 'sftp://'.rawurlencode($username).'@') || substr_count($url, '@') !== 1) {
        throw new RuntimeException('unexpected SFTP details: '.json_encode($sftp));
    }
});
step('live numbers load without Wings and leave unknown values empty', function () use ($admin, $server) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $page = Livewire\Livewire::actingAs($admin)->test(Overview::class)->call('listing')->assertOk();
    $card = collect($page->instance()->listing())->firstWhere('uuid', $server->uuid);
    if (! is_string($card['status'] ?? null) || $card['usage']['cpu_percent'] !== null) {
        throw new RuntimeException('unexpected numbers without Wings: '.json_encode($card));
    }
});
step('add-on badges show on the cards and are not asked again on every refresh', function ($app) use ($admin) {
    $app->tag([BadgeAddon::class], AddonRegistry::TAG);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    BadgeAddon::$asked = 0;
    $page = Livewire\Livewire::actingAs($admin)->test(Overview::class)->assertSee('smoke-badge');
    $first = BadgeAddon::$asked;
    $page->call('listing')->call('listing');
    if ($first < 1 || BadgeAddon::$asked !== $first) {
        throw new RuntimeException("asked $first times on the first view, ".BadgeAddon::$asked.' after two refreshes');
    }
});
step('admins get the create form of Pelican as a create button', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $create = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial()['create'];
    if (! collect($create)->contains(fn (array $button) => ($button['native'] ?? false) && str_contains($button['url'], '/create'))) {
        throw new RuntimeException('no create button: '.json_encode($create));
    }
});
step('an add-on sets the standard layout of Customize for the signed-in user (Addon::overviewDefaults, API 12)', function ($app) use ($admin) {
    $app->tag([SmokeAddon::class], AddonRegistry::TAG);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $defaults = (array) Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial()['overview_defaults'];
    if (($defaults['cardWidth'] ?? null) !== 'wide' || ($defaults['columns'] ?? null) !== 4 || array_key_exists('bad key', $defaults)) {
        throw new RuntimeException('the overview does not carry the add-on\'s standard layout: '.json_encode($defaults));
    }
});
step('Panel logs: a level column\'s title says its level in words, and "Sort by" can name it', function () use ($admin) {
    if (! class_exists(ListLogs::class) || ! class_exists(LogViewerPage::class)) {
        return;
    }
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $test = Livewire\Livewire::actingAs($admin)->test(ListLogs::class);
    $columns = $test->instance()->getTable()->getColumns();
    $titles = [];
    foreach (['all' => 'Total', 'error' => 'Error', 'warning' => 'Warning'] as $name => $word) {
        if (! isset($columns[$name])) {
            continue;
        }
        $label = $columns[$name]->getLabel();
        $titles[$name] = trim(strip_tags($label instanceof Htmlable ? $label->toHtml() : (string) $label));
    }
    if (count($titles) < 2 || ! str_contains($titles['error'] ?? '', 'Error') || ! str_contains(implode(' ', $titles), 'Total')) {
        throw new RuntimeException('a level column of Panel logs has no title in words: '.json_encode([$titles, array_keys($columns)]));
    }
});
step('the Admin page: an admin page has Simplify\'s header and the Admin menu, the legacy panel has neither', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $initial = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial();
    $pages = collect($initial['admin_tree'])->flatMap(fn (array $section) => array_column($section['pages'], 'key'));
    if (! $pages->contains('health') || ! is_string($initial['admin_url']) || ! str_contains((string) $initial['legacy_url'], 'simplify_legacy=1')) {
        throw new RuntimeException('the Admin page is missing parts: '.json_encode([$pages, $initial['admin_url'], $initial['legacy_url']]));
    }
    // A user who is not an admin has no legacy panel: for them it only opened the profile in Pelican's look (K-B120).
    $user = User::query()->where('email', 'smoke-legacy-user@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['username' => 'smoke-legacy-user', 'email' => 'smoke-legacy-user@example.com']));
    $theirs = Livewire\Livewire::actingAs($user)->test(Overview::class)->instance()->initial();
    if ($theirs['legacy_url'] !== null || $theirs['admin_url'] !== null) {
        throw new RuntimeException('a user who is not an admin is offered the legacy panel: '.json_encode([$theirs['legacy_url'], $theirs['admin_url']]));
    }
    $client = new class(app())
    {
        use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $client->actingAs($admin);
    $url = Health::getUrl(panel: 'admin');
    $page = $client->get($url);
    expectOk($page, $url);
    // The header and the menu as @persist draws them, and the class head.blade.php sets (the head's own script names
    // them too, so the markup itself is what counts).
    foreach (['<div x-persist="simplify-admin-top"', '<div x-persist="simplify-admin-side"', "classList.add('ps-shell'", 'class="ps-boot is-admin"'] as $part) {
        if (! str_contains($page->getContent(), $part)) {
            throw new RuntimeException('the Admin page has no '.$part);
        }
    }
    // Only Create server's popup has a frame (filled when it opens); the page itself is not in one.
    if (preg_match_all('/<iframe\b(?![^>]*\bps-create-frame\b)/', $page->getContent()) > 0) {
        throw new RuntimeException('the Admin page uses a frame');
    }
    $legacy = $client->get($url.'?simplify_legacy=1');
    if (! $legacy->isRedirect() || str_contains((string) $legacy->headers->get('Location'), 'simplify_legacy')) {
        throw new RuntimeException('?simplify_legacy=1 does not lead to the page itself: HTTP '.$legacy->getStatusCode());
    }
    $plain = $client->get($url);
    expectOk($plain, $url);
    if (str_contains($plain->getContent(), '<div x-persist="simplify-admin-side"') || str_contains($plain->getContent(), '<div x-persist="simplify-admin-top"')) {
        throw new RuntimeException('the legacy panel still has Simplify\'s header or menu');
    }
    if (! str_contains($plain->getContent(), 's-return') || ! str_contains($plain->getContent(), 'simplify_legacy=0')) {
        throw new RuntimeException('the legacy panel has no Back to Simplify button');
    }
    // Without Simplify's menu the pages of Website stand in a row above the form (V72).
    if (! str_contains($client->get(EmbedSettings::getUrl(panel: 'admin'))->getContent(), 'part=alerts')) {
        throw new RuntimeException('the legacy panel has no way to the other pages of Website');
    }
    $client->get($url.'?simplify_legacy=0');
    if (! str_contains($client->get($url)->getContent(), '<div x-persist="simplify-admin-side"')) {
        throw new RuntimeException('Back to Simplify does not bring the Admin page back');
    }
});
step('Pelican\'s own admin pages stand in their groups, never under Pelican plugins (K-B72)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $tree = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial()['admin_tree'];
    $plugins = collect($tree)->where('part', 'plugins')->flatMap(fn (array $section) => array_column($section['pages'], 'key'))->all();
    $panel = Filament\Facades\Filament::getPanel('admin');
    $own = array_map(fn (string $class) => strtolower(class_basename($class)), array_filter([...$panel->getResources(), ...$panel->getPages()], fn (string $class) => str_starts_with($class, 'App\\')));
    if (array_intersect($plugins, $own) !== []) {
        throw new RuntimeException('pages of Pelican under Pelican plugins: '.implode(', ', array_intersect($plugins, $own)));
    }
});
step('the link to Simplify settings opens an item of the Admin menu (K-B77)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $initial = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial();
    $leaves = collect($initial['admin_tree'])->flatMap(fn (array $section) => array_column($section['pages'] ?? [], 'url'))->all();
    if (! in_array($initial['settings_url'], $leaves, true)) {
        throw new RuntimeException('Open settings goes to '.$initial['settings_url'].', which is no item of the Admin menu');
    }
});
step('Pelican\'s Health page shows in Simplify\'s look', function () use ($admin) {
    $url = Health::getUrl(panel: 'admin');
    $response = visit($admin, $url);
    expectOk($response, $url);
    if (! str_contains($response->getContent(), 's-health')) {
        throw new RuntimeException('the Health page still uses Pelican\'s own view');
    }
});
step('the hourly check tells admins about plugin updates without failing', function () {
    if (! is_int(PluginUpdates::send())) {
        throw new RuntimeException('the plugin update check did not finish');
    }
});
step('the Plugins page asks the update feeds together and Pelican reads the answers; the Hub key goes only to the Hub (K-B110)', function () use ($admin) {
    $sent = [];
    Http::fake(['*' => function ($request) use (&$sent) {
        $sent[] = ['url' => $request->url(), 'key' => $request->header('X-Panel-Api-Key')[0] ?? null];

        return str_contains($request->url(), 'several')
            ? Http::response(['smoke-feed-b' => ['*' => ['version' => '9.0.0', 'download_url' => 'https://example.com/b.zip']], 'smoke-x' => []])
            : Http::response(['*' => ['version' => '9.0.0', 'download_url' => 'https://example.com/a.zip']]);
    }]);
    config(['panel.plugin.hub_url' => 'https://pelican.dev', 'panel.plugin.hub_api_key' => 'smoke-hub-key']);
    foreach (['smoke-feed-a', 'smoke-feed-b'] as $id) {
        cache()->forget(PluginFeeds::key($id));
    }
    PluginFeeds::fetch(['smoke-feed-a' => 'https://pelican.dev/plugins/smoke-feed-a/update.json', 'smoke-feed-b' => 'https://example.com/several/update.json']);
    $keys = collect($sent)->mapWithKeys(fn (array $row) => [parse_url($row['url'], PHP_URL_HOST) => $row['key']])->all();
    if (count($sent) !== 2) {
        throw new RuntimeException('expected one request per feed, got '.json_encode(array_column($sent, 'url')));
    }
    if (class_exists(HubCredentials::class) && ($keys['pelican.dev'] ?? null) !== 'smoke-hub-key') {
        throw new RuntimeException('the Hub feed was asked without the Hub key, as Pelican would send it');
    }
    if (($keys['example.com'] ?? null) !== null) {
        throw new RuntimeException('the Hub key went to another host');
    }
    if ((cache()->get(PluginFeeds::key('smoke-feed-a'))['*']['version'] ?? null) !== '9.0.0' || (cache()->get(PluginFeeds::key('smoke-feed-b'))['*']['version'] ?? null) !== '9.0.0') {
        throw new RuntimeException('the answers are not where Pelican reads them: '.json_encode([cache()->get(PluginFeeds::key('smoke-feed-a')), cache()->get(PluginFeeds::key('smoke-feed-b'))]));
    }
    config(['panel.plugin.hub_api_key' => null]);
    // Page first (Jeroen 28-11): while a feed is not known the table loads after the page, and loading it asks them.
    foreach (Plugin::query()->get() as $plugin) {
        cache()->forget(PluginFeeds::key((string) $plugin->id));
    }
    if (! PluginFeeds::pending()) {
        throw new RuntimeException('no update feed is pending after clearing them; Simplify\'s own has one');
    }
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $sent = [];
    $list = Livewire\Livewire::actingAs($admin)->test(CategoryFilter::PAGE);
    if ($list->instance()->isTableLoaded() || $sent !== []) {
        throw new RuntimeException('the Plugins table was drawn (and its feeds asked) with the page: '.json_encode(array_column($sent, 'url')));
    }
    if (! str_contains($list->html(), 'data-simplify-wait') || ! str_contains($list->html(), '--s-wait-label')) {
        throw new RuntimeException('the Plugins table has no "Checking for updates" while it loads');
    }
    $list->call('loadTable');
    if (! $list->instance()->isTableLoaded() || PluginFeeds::pending()) {
        throw new RuntimeException('loading the Plugins table did not ask the update feeds');
    }
    // The page itself, with the hook, still opens; a known feed is not asked again.
    $sent = [];
    $url = url('/admin/plugins');
    expectOk(visit($admin, $url), $url);
    $twice = collect($sent)->countBy('url')->filter(fn (int $n) => $n > 1)->keys()->all();
    if ($twice !== []) {
        throw new RuntimeException('a feed was asked twice for one page: '.json_encode($twice));
    }
    expectOk(visit($admin, $url), $url);
    if (collect($sent)->countBy('url')->filter(fn (int $n) => $n > 1)->keys()->all() !== []) {
        throw new RuntimeException('a known feed was asked again on the next visit: '.json_encode(array_column($sent, 'url')));
    }
});
step('Admin > Plugins: a plugin with an update can be ticked and updated with others, one after another and Simplify first', function () use ($admin) {
    // Jeroen 14-12: "Update selected" for ticked plugins and "Update all" from two updates on (PluginBatch). Each
    // update is Pelican's own job; Simplify only queues them in a row.
    if (! class_exists(UpdatePlugin::class)) {
        throw new RuntimeException('Pelican has no UpdatePlugin job: PluginBatch has nothing to queue on this version');
    }
    Once::flush();
    Http::fake(['*' => Http::response([], 200)]);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $plugin = Plugin::query()->find('simplify');
    if (! $plugin instanceof Plugin) {
        throw new RuntimeException('Simplify is not in Pelican\'s plugin list');
    }
    cache()->put(PluginFeeds::key('simplify'), ['*' => ['version' => '99.0.0', 'download_url' => 'https://example.com/simplify.zip']], PluginFeeds::TTL);
    auth()->setUser($admin);
    if (! PluginBatch::updatable($plugin) || ! array_key_exists('simplify', PluginBatch::available())) {
        throw new RuntimeException('Simplify with a newer version in its feed cannot be ticked');
    }
    $list = Livewire\Livewire::actingAs($admin)->test(CategoryFilter::PAGE);
    $list->call('loadTable');
    $names = array_map(fn ($action) => $action->getName(), array_values($list->instance()->getTable()->getToolbarActions()));
    foreach (['simplify_update_all', 'simplify_update_selected'] as $name) {
        if (! in_array($name, $names, true)) {
            throw new RuntimeException("the Plugins table has no $name: ".json_encode($names));
        }
    }
    $html = $list->html();
    if (! str_contains($html, (string) __('simplify::push.update_selected')) || ! str_contains($html, 'ps-plugin-batch-button')) {
        throw new RuntimeException('Update selected is not on the Plugins page with an update available');
    }
    $all = str_contains($html, (string) __('simplify::push.update_all'));
    if ($all !== (count(PluginBatch::available()) > 1)) {
        throw new RuntimeException('Update all shows '.($all ? 'with one update' : 'without, with two or more updates'));
    }
    Bus::fake();
    PluginBatch::queue(['simplify-toolkit', 'simplify'], $admin);
    $first = Bus::dispatched(UpdatePlugin::class)->first();
    $next = is_string($first?->chained[0] ?? null) ? unserialize($first->chained[0]) : null;
    if (($first?->pluginId ?? null) !== 'simplify' || ($next?->pluginId ?? null) !== 'simplify-toolkit' || count($first->chained) !== 1) {
        throw new RuntimeException('the updates are not one chain with Simplify first: '.json_encode([$first?->pluginId, $next?->pluginId]));
    }
    cache()->forget(PluginFeeds::key('simplify'));
});
step('Admin > Servers and Nodes show at once and load their rows after the nodes answered', function () use ($admin, $server) {
    // Jeroen 29-11: these lists ask the nodes before they can be drawn. While an answer is not known, the table loads
    // after its page with "Asking the nodes…"; while Pelican still knows every answer it comes with the page.
    Http::fake(['*' => Http::response([], 200)]);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    // A server that is installing or suspended is not asked; this one is, for the length of this step.
    $status = $server->status;
    $server->forceFill(['status' => null])->save();
    foreach ([SlowLists::SERVERS => 'servers', SlowLists::NODES => 'nodes'] as $page => $list) {
        if (! class_exists($page)) {
            throw new RuntimeException("Pelican has no $page: SlowLists does not know this version's $list list");
        }
        $keys = SlowLists::keys($list);
        if ($keys === []) {
            throw new RuntimeException("no answers to wait for in the $list list, with a server on a node");
        }
        array_map(fn (string $key) => cache()->forget($key), $keys);
        if (! SlowLists::pending($list)) {
            throw new RuntimeException("the $list list is not pending with its answers forgotten");
        }
        $shown = Livewire\Livewire::actingAs($admin)->test($page);
        if ($shown->instance()->isTableLoaded()) {
            throw new RuntimeException("the $list table was drawn with the page while the nodes were not asked yet");
        }
        if (! str_contains($shown->html(), 'data-simplify-wait') || ! str_contains($shown->html(), '--s-wait-label')) {
            throw new RuntimeException("the $list table has no \"Asking the nodes\" while it loads");
        }
        $shown->call('loadTable');
        if (! $shown->instance()->isTableLoaded()) {
            throw new RuntimeException("the $list table did not load after its page");
        }
        array_map(fn (string $key) => cache()->put($key, $list === 'servers' ? ContainerStatus::Offline : [], 60), $keys);
        if (SlowLists::pending($list) || ! Livewire\Livewire::actingAs($admin)->test($page)->instance()->isTableLoaded()) {
            throw new RuntimeException("with every answer known the $list table still loads after its page");
        }
        array_map(fn (string $key) => cache()->forget($key), $keys);
    }
    $server->forceFill(['status' => $status])->save();
});
step('a power action on a server the user cannot reach is refused', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    Livewire\Livewire::actingAs($admin)->test(Overview::class)->call('overviewPower', 'no-such-server', 'start')->assertForbidden();
});
step('a power action is written to the activity log once (K-B88)', function () use ($admin, $server) {
    // Pelican 1.0.0-rc.2 and later write it themselves when Wings takes the action; Simplify added a second line, so
    // Activity showed every restart twice and a webhook on server:power.restart was called twice.
    Http::fake(['*/api/servers/*/power' => Http::response('', 204), '*' => Http::response('', 500)]);
    Auth::login($admin);
    $lines = fn () => ActivityLog::query()->where('event', 'server:power.restart')->count();
    $before = $lines();
    Power::send($server, 'restart');
    if ($lines() - $before !== 1) {
        throw new RuntimeException('one restart wrote '.($lines() - $before).' lines to the activity log');
    }
});
step('server groups and the server order are saved for the account', function () use ($admin, $server) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    Livewire\Livewire::actingAs($admin)->test(Overview::class)
        ->call('saveOverviewGroups', [['id' => 'smoke', 'name' => 'Smoke group', 'color' => '#336699', 'servers' => [$server->uuid]]], 'sideways');
    $saved = Preferences::get($admin, 'overview.groups');
    if (($saved['groups'][0]['servers'] ?? null) !== [$server->uuid] || $saved['groups'][0]['color'] !== '#336699' || $saved['order'] !== 'name') {
        throw new RuntimeException('groups were not saved: '.json_encode($saved));
    }
    Preferences::set($admin, 'overview.groups', []);
});
step('the console page shows the Simplify header, server card and menu', function () use ($admin, $server) {
    $url = Filament\Facades\Filament::getPanel('server')->getUrl($server);
    $response = visit($admin, $url);
    // The panel's home redirects to the console page.
    if ($response->isRedirect()) {
        $url = (string) $response->headers->get('Location');
        $response = visit($admin, $url);
    }
    expectOk($response, $url);
    foreach (['simplifyServer(', 'ps-server-menu', '/simplify/assets/server.js?v=', 'is-console'] as $part) {
        if (! str_contains($response->getContent(), $part)) {
            throw new RuntimeException("$part is missing on $url");
        }
    }
});
step('an add-on adds its own page to the account menu, only on this panel', function ($app) use ($admin) {
    $app->tag([AccountAddon::class], AddonRegistry::TAG);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $pages = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial()['account_pages'] ?? null;
    if (! is_array($pages) || count($pages) !== 1 || $pages[0]['url'] !== url('/steam-key') || $pages[0]['label'] !== 'Steam' || ! str_contains($pages[0]['icon'], '<svg') || ($pages[0]['key'] ?? '') === '') {
        throw new RuntimeException('the account pages are wrong: '.json_encode($pages));
    }
});
step('Connections: only with an add-on row, in the account menu and as a page with that row', function ($app) use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $url = Connections::getUrl(panel: 'app');
    if (($status = visit($admin, $url)->getStatusCode()) !== 404) {
        throw new RuntimeException("the Connections page without rows answers $status, not 404");
    }
    if ((Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial()['connections_url'] ?? null) !== null) {
        throw new RuntimeException('the account menu offers Connections without rows');
    }
    // The registry keeps the add-ons it found first: built again with the new one.
    $app->tag([ConnectionsAddon::class], AddonRegistry::TAG);
    $app->forgetInstance(AddonRegistry::class);
    // By path: a request in between can change the host that URLs are made with.
    $menu = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial()['connections_url'] ?? null;
    if (! is_string($menu) || parse_url($menu, PHP_URL_PATH) !== parse_url($url, PHP_URL_PATH)) {
        throw new RuntimeException('the account menu has no Connections with a row: '.json_encode($menu));
    }
    $page = visit($admin, $url);
    $html = (string) $page->getContent();
    if ($page->getStatusCode() !== 200 || ! str_contains($html, 'Steam account row') || substr_count($html, 'smoke-connection-row') !== 1 || ! str_contains($html, __('simplify::dashboard.ui.connections_intro'))) {
        throw new RuntimeException('the Connections page does not show its one row: '.$page->getStatusCode());
    }
    // K-B116: the rows are the add-ons' components; the browser never chooses which component the page mounts.
    $refused = false;
    try {
        Livewire\Livewire::actingAs($admin)->test(Connections::class)->set('rows', [Overview::class]);
    } catch (CannotUpdateLockedPropertyException) {
        $refused = true;
    }
    if (! $refused) {
        throw new RuntimeException('the browser can change which components the Connections page mounts');
    }
});
step('a server someone was invited to: they can leave it, its owner cannot (V71)', function () use ($server) {
    $friend = User::withoutEvents(fn () => User::factory()->create());
    $subuser = Subuser::withoutEvents(fn () => Subuser::query()->create(['user_id' => $friend->id, 'server_id' => $server->id, 'permissions' => ['websocket.connect', 'control.console']]));
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($friend);
    Filament\Facades\Filament::setTenant($server);
    $page = Livewire\Livewire::actingAs($friend)->test(ServerPage::class, ['server' => $server]);
    if (($page->instance()->initial()['server']['can_leave'] ?? null) !== true) {
        throw new RuntimeException('someone who was invited is not offered to leave');
    }
    $page->call('leaveServer');
    if (Subuser::query()->whereKey($subuser->id)->exists()) {
        throw new RuntimeException('leaving did not take away the access');
    }
    $owner = Livewire\Livewire::actingAs($server->user)->test(ServerPage::class, ['server' => $server]);
    if (($owner->instance()->initial()['server']['can_leave'] ?? null) !== false) {
        throw new RuntimeException('the owner is offered to leave their own server');
    }
    User::withoutEvents(fn () => $friend->delete());
});
step('a new schedule asks what it should do and gets that task; an invitation starts from a ready-made choice (V71)', function () use ($admin, $server) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($admin);
    Filament\Facades\Filament::setTenant($server);
    $schedule = $server->schedules()->create(['name' => 'Smoke task', 'cron_minute' => '0', 'cron_hour' => '4', 'cron_day_of_month' => '*', 'cron_month' => '*', 'cron_day_of_week' => '*', 'is_active' => false, 'is_processing' => false, 'only_when_online' => false]);
    try {
        ServerActions::addTask($schedule, 'later');
        if ($schedule->tasks()->exists()) {
            throw new RuntimeException('"Something else" made a task');
        }
        ServerActions::addTask($schedule, 'command', ' say hi ');
        // A second time changes nothing: the first task is there.
        ServerActions::addTask($schedule, 'restart');
        $task = $schedule->tasks()->get(['action', 'payload'])->toArray();
        if (count($task) !== 1 || [$task[0]['action'], $task[0]['payload']] !== ['command', 'say hi']) {
            throw new RuntimeException('the task is not the one that was picked: '.json_encode($task));
        }
        if (method_exists(ScheduleResource::class, 'modifyForm')) {
            $page = CreateSchedule::getUrl(panel: 'server', tenant: $server);
            $response = visit($admin, $page);
            expectOk($response, $page);
            if (! str_contains($response->getContent(), e(__('simplify::server.schedule_task')))) {
                throw new RuntimeException('a new schedule does not ask what it should do');
            }
        }
    } finally {
        $schedule->tasks()->delete();
        $schedule->delete();
    }
    // The button that makes something has its name on it, also for the icon buttons Pelican gives everyone.
    $invitation = null;
    if (class_exists(ListSubusers::class)) {
        $admin->update(['customization' => [CustomizationKey::ButtonStyle->value => true]]);
        Filament\Facades\Filament::setTenant($server);
        foreach (Livewire\Livewire::actingAs($admin->fresh())->test(ListSubusers::class)->instance()->getTable()->getToolbarActions() as $action) {
            if ($action instanceof Action && ($action->isIconButton() || $action->isLabelHidden())) {
                throw new RuntimeException("the button {$action->getName()} is only an icon");
            }
            $invitation = $action instanceof Action && $action->getName() === 'invite' ? $action : $invitation;
        }
    }
    // The invitation is one column. A part that still spans Pelican's own 4 or 5 columns squeezed the ready-made choices
    // into a strip of one letter wide, under the list of rights (K-B182).
    foreach ($invitation === null ? [] : (fn () => $this->schema)->call($invitation) as $part) {
        $wide = array_filter((fn () => $this->columnSpan ?? [])->call($part), fn (mixed $span) => ! in_array($span, [1, 'full', null], true));
        if ($wide !== []) {
            throw new RuntimeException('a part of the invitation spans columns that are not there: '.json_encode($wide));
        }
    }
    $play = ServerActions::preset('play', ['control' => ['console', 'start', 'stop', 'restart'], 'file' => ['read']]);
    if ($play !== ['control' => ['console', 'start', 'stop', 'restart']]) {
        throw new RuntimeException('"Start and stop" gives other rights: '.json_encode($play));
    }
});
step('add-ons give server links, customer links and host mode', function ($app) use ($admin, $server) {
    $app->tag([HostingAddon::class], AddonRegistry::TAG);
    $url = Filament\Facades\Filament::getPanel('server')->getUrl($server);
    $response = visit($admin, $url);
    if ($response->isRedirect()) {
        $url = (string) $response->headers->get('Location');
        $response = visit($admin, $url);
    }
    expectOk($response, $url);
    if (! str_contains($response->getContent(), 'mailto:help@example.com')) {
        throw new RuntimeException('the support link is missing');
    }
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($admin);
    Filament\Facades\Filament::setTenant($server);
    $links = Livewire\Livewire::actingAs($admin)->test(ServerPage::class, ['server' => $server])->instance()->initial()['server']['links'];
    if (($links[0]['url'] ?? null) !== 'https://billing.example.com/s/'.$server->uuid) {
        throw new RuntimeException('the server link is missing: '.json_encode($links));
    }
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $own = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial();
    if ($own['customer'] !== []) {
        throw new RuntimeException('admins get customer links: '.json_encode($own['customer']));
    }
    // A customer link with an icon is also in the account menu, for admins too (as in 0.7.0); one without stays in the greeting.
    $account = $own['account_links'];
    if (count($account) !== 1 || $account[0]['url'] !== 'https://billing.example.com/clientarea' || ! str_contains($account[0]['icon'], '<svg')) {
        throw new RuntimeException('the account menu links are wrong: '.json_encode($account));
    }
    $customer = User::query()->where('email', 'smoke-customer@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['username' => 'smoke-customer', 'email' => 'smoke-customer@example.com']));
    $links = collect(Livewire\Livewire::actingAs($customer)->test(Overview::class)->instance()->initial()['customer'])->pluck('url')->all();
    if ($links !== ['https://billing.example.com/clientarea', 'https://billing.example.com/order', 'mailto:help@example.com']) {
        throw new RuntimeException('the customer links are wrong: '.json_encode($links));
    }
});
step('a suspended server shows its owner why and the add-on\'s main link on the card, admins as before', function ($app) use ($admin, $server) {
    $app->tag([HostingAddon::class], AddonRegistry::TAG);
    $customer = User::query()->where('email', 'smoke-customer@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['username' => 'smoke-customer', 'email' => 'smoke-customer@example.com']));
    $owner = $server->owner_id;
    $server->forceFill(['owner_id' => $customer->id, 'status' => 'suspended'])->saveQuietly();
    try {
        $card = collect(Listing::for($customer))->firstWhere('uuid', $server->uuid);
        $links = $card['suspended'] ?? null;
        if (($card['status'] ?? null) !== 'suspended' || ! is_array($links) || ($links[0]['url'] ?? null) !== 'https://billing.example.com/pay/'.$server->uuid) {
            throw new RuntimeException('the owner sees no invoice link on the suspended card: '.json_encode($card));
        }
        $theirs = collect(Listing::for($admin))->firstWhere('uuid', $server->uuid);
        if (($theirs['suspended'] ?? []) !== []) {
            throw new RuntimeException('an admin gets the invoice link: '.json_encode($theirs['suspended']));
        }
        // Pelican refuses every power action on a suspended server, so no Start that only fails, for nobody (K-B166).
        foreach ([$card, $theirs, Listing::one($admin, $server)] as $seen) {
            if (array_filter([$seen['permissions']['control.start'], $seen['permissions']['control.stop'], $seen['permissions']['control.restart']])) {
                throw new RuntimeException('a suspended server offers a power button: '.json_encode($seen['permissions']));
            }
        }
    } finally {
        $server->forceFill(['owner_id' => $owner, 'status' => null])->saveQuietly();
    }
});
step('the server menu leaves Pelican\'s Open in Admin out, in every language (K-B90)', function () use ($admin, $server) {
    // Pelican names the item when the panel starts, in the panel's language; the menu is built in the account's. With
    // another language than the panel's the names differed, and the item showed in the menu, in English.
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($admin);
    Filament\Facades\Filament::setTenant($server);
    foreach (['en', 'nl', 'de'] as $language) {
        app()->setLocale($language);
        $menu = ServerMenu::build();
        $links = collect([...$menu['main'], ...$menu['advanced']]);
        $admins = $links->filter(fn (array $link) => str_contains($link['url'], '/admin/'))->pluck('label')->all();
        if ($admins !== [] || $links->isEmpty()) {
            throw new RuntimeException("in $language the server menu has ".$links->count().' links, to Admin: '.json_encode($admins));
        }
    }
    app()->setLocale('en');
});
step('Settings: each of Pelican\'s tabs opens on that tab, in every language (K-B161)', function () use ($admin) {
    // Filament keys a tab in the address by the slug of its label in the visitor's language. A fixed "mail::data::tab"
    // opened General in German ("E-Mail"), French, Dutch and every other language with another word (Markus).
    $language = $admin->language;
    try {
        foreach (['en', 'de', 'fr', 'nl', 'es'] as $locale) {
            $admin->forceFill(['language' => $locale])->saveQuietly();
            app()->setLocale($locale);
            foreach (['general' => 1, 'captcha' => 2, 'mail' => 3, 'backup' => 4, 'oauth' => 5, 'misc' => 6] as $key => $position) {
                $url = Settings::pelicanTabUrl($key);
                $page = visit($admin->fresh(), $url);
                expectOk($page, $url);
                // The tab whose key is in the address opens: on the server (Filament 5.12+) and in the browser (older).
                preg_match_all('/data-tab-key="([^"]+)"/', $page->getContent(), $match);
                $keys = array_values(array_unique(array_map('html_entity_decode', $match[1])));
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                if (($keys[$position - 1] ?? null) !== ($query['tab'] ?? '')) {
                    throw new RuntimeException("in $locale the $key link asks for tab ".($query['tab'] ?? '?').', the page has '.json_encode($keys));
                }
            }
        }
    } finally {
        $admin->forceFill(['language' => $language])->saveQuietly();
        app()->setLocale('en');
    }
});
step('Files: a file\'s Delete is in its menu, not a red button of its own', function () use ($admin, $server) {
    Http::fake([
        '*/files/list-directory*' => Http::response([['name' => 'server.properties', 'created' => '2026-01-01T00:00:00Z', 'modified' => '2026-01-01T00:00:00Z', 'mode' => '-rw-r--r--', 'mode_bits' => '644', 'size' => 120, 'directory' => false, 'file' => true, 'symlink' => false, 'mime' => 'text/plain']]),
        '*' => Http::response('', 500),
    ]);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($admin);
    Filament\Facades\Filament::setTenant($server);
    $page = Livewire\Livewire::actingAs($admin)->test(ListFiles::class);
    $names = function (Testable $page): array {
        $own = $menu = [];
        foreach ($page->instance()->getTable()->getRecordActions() as $action) {
            if ($action instanceof ActionGroup) {
                $menu = [...$menu, ...array_keys($action->getFlatActions())];
            } else {
                $own[] = $action->getName();
            }
        }

        return ['own' => $own, 'menu' => $menu];
    };
    foreach (['first load' => $page, 'a later request' => $page->call('$refresh')] as $when => $now) {
        $found = $names($now);
        if (in_array('delete', $found['own'], true) || ($found['menu'] === [] ? null : end($found['menu'])) !== 'delete') {
            throw new RuntimeException("on $when Delete is not the last item of the menu: ".json_encode($found));
        }
    }
    // The menu item has its name next to the bin, and still asks before it deletes.
    $delete = collect($page->instance()->getTable()->getRecordActions())->first(fn ($action) => $action instanceof ActionGroup)->getFlatActions()['delete'];
    if ($delete->isLabelHidden() || ! $delete->isConfirmationRequired()) {
        throw new RuntimeException('Delete in the menu has no name, or deletes without asking');
    }
    // The row itself, as the browser gets it: Delete is an item of the menu, in the colour of a dangerous action.
    // One button holds both the click and the classes, in the order its Filament version writes them.
    $html = $page->call('loadTable')->html();
    $item = '/<button\b(?=[^<]*wire:click="mountAction\(\'delete\')(?=[^<]*class="[^"]*fi-dropdown-list-item[^"]*fi-color-danger)/';
    if (! str_contains($html, 'server.properties') || preg_match($item, $html) !== 1) {
        throw new RuntimeException('the row of a file does not show Delete as an item of its menu');
    }
});
step('a server gets a colour and banner from its page, shown on its card', function () use ($admin, $server) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($admin);
    Filament\Facades\Filament::setTenant($server);
    Livewire\Livewire::actingAs($admin)->test(ServerPage::class, ['server' => $server])
        ->set('banner', UploadedFile::fake()->image('banner.png', 600, 100))
        ->call('saveLook', '#AA3355')->assertHasNoErrors();
    $look = Looks::for($server);
    if ($look['color'] !== '#aa3355' || $look['banner'] === null) {
        throw new RuntimeException('the look was not saved: '.json_encode($look));
    }
    $banner = (string) parse_url($look['banner'], PHP_URL_PATH);
    expectOk(visit($admin, $banner), $banner);
    $card = collect(Listing::for($admin))->firstWhere('uuid', $server->uuid);
    if ($card['background'] !== $look['banner'] || $card['color'] !== '#aa3355') {
        throw new RuntimeException('the card does not show the banner and colour: '.json_encode($card));
    }
    Looks::save($server, null, null);
});
step('the background sits where it is moved in the card, and a server can have its own logo (Themes)', function () use ($admin, $server) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($admin);
    Filament\Facades\Filament::setTenant($server);
    $page = Livewire\Livewire::actingAs($admin)->test(ServerPage::class, ['server' => $server]);
    $page->call('saveBannerPlace', 120, 20, 900)->assertHasNoErrors();
    $card = collect(Listing::for($admin))->firstWhere('uuid', $server->uuid);
    if ($card['background_place'] !== ['x' => 100, 'y' => 20, 'zoom' => 300]) {
        throw new RuntimeException('the place is not saved within range: '.json_encode($card['background_place']));
    }
    $page->set('logo', UploadedFile::fake()->image('logo.png', 200, 200))->call('saveLogo')->assertHasNoErrors();
    $logo = Looks::for($server)['logo'];
    $card = collect(Listing::for($admin))->firstWhere('uuid', $server->uuid);
    if ($logo === null || $card['logo'] !== $logo) {
        throw new RuntimeException('the logo is not on the card: '.json_encode($card['logo']));
    }
    expectOk(visit($admin, (string) parse_url($logo, PHP_URL_PATH)), 'the logo');
    // A new background starts in the middle again; the logo stays.
    Looks::save($server, null, Looks::SCENE.Artwork::OTHER);
    if (Looks::for($server)['place'] !== null || Looks::for($server)['logo'] !== $logo) {
        throw new RuntimeException('a new background kept the old place, or lost the logo');
    }
    $page->call('saveLogo', true)->assertHasNoErrors();
    $stranger = User::withoutEvents(fn () => User::factory()->create());
    Livewire\Livewire::actingAs($stranger)->test(ServerPage::class, ['server' => $server])->call('saveBannerPlace', 10, 10, 150)->assertForbidden();
    Livewire\Livewire::actingAs($stranger)->test(ServerPage::class, ['server' => $server])->call('saveLogo', true)->assertForbidden();
    auth()->setUser($admin);
    $stranger->delete();
    if (Looks::for($server)['logo'] !== null) {
        throw new RuntimeException('None did not remove the logo');
    }
    Looks::save($server, null, null);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $html = Livewire\Livewire::actingAs($admin)->test(Overview::class)->html();
    if (! str_contains($html, 'ps-card-logo') || ! str_contains($html, 'placeStyle(s.background_place)')) {
        throw new RuntimeException('the overview card has no logo place or background place');
    }
});
step('the server page renames the server, and someone without access cannot use it', function () use ($admin, $server) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    auth()->setUser($admin);
    Filament\Facades\Filament::setTenant($server);
    $name = $server->name;
    $page = Livewire\Livewire::actingAs($admin)->test(ServerPage::class, ['server' => $server]);
    if ($page->instance()->saveName('Smoke renamed')['name'] !== 'Smoke renamed' || $server->fresh()->name !== 'Smoke renamed') {
        throw new RuntimeException('the server was not renamed');
    }
    $page->instance()->saveName($name);
    if (($page->instance()->refresh()['uuid'] ?? null) !== $server->uuid) {
        throw new RuntimeException('the server page does not refresh its card');
    }
    $stranger = User::withoutEvents(fn () => User::factory()->create());
    Livewire\Livewire::actingAs($stranger)->test(ServerPage::class, ['server' => $server])->call('power', 'start')->assertForbidden();
    Livewire\Livewire::actingAs($stranger)->test(ServerPage::class, ['server' => $server])->call('saveName', 'Taken')->assertForbidden();
    auth()->setUser($admin);
    $stranger->delete();
});
step('a server an add-on locks shows only its console, without address, and Simplify\'s actions refuse', function ($app) use ($admin, $server) {
    $app->tag([LockAddon::class], AddonRegistry::TAG);
    $name = $server->name;
    $server->forceFill(['name' => 'Egg update test: Paper'])->saveQuietly();
    try {
        Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
        auth()->setUser($admin);
        Filament\Facades\Filament::setTenant($server);
        $page = Livewire\Livewire::actingAs($admin)->test(ServerPage::class, ['server' => $server]);
        $card = $page->instance()->initial()['server'];
        if (! ($card['locked'] ?? false) || $card['address'] !== null || $card['sftp'] !== null || $card['can_edit'] || $card['can_delete']) {
            throw new RuntimeException('the locked server still shows a way in: '.json_encode($card));
        }
        $html = $page->html();
        if (! str_contains($html, 'smoke-lock-actions') || ! str_contains($html, 'This test server is removed') || str_contains($html, 'ps-power-main')) {
            throw new RuntimeException('the locked server page does not show only the add-on\'s buttons and its line');
        }
        foreach ([['power', 'start'], ['saveName', 'Taken'], ['acceptEula']] as $call) {
            Livewire\Livewire::actingAs($admin)->test(ServerPage::class, ['server' => $server])->call(...$call)->assertStatus(423);
        }
        // Every other page of the server goes back to the console, also typed into the address bar.
        $console = route('filament.server.pages.console', ['tenant' => $server]);
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with((string) $route->getName(), 'filament.server.') && $route->getName() !== 'filament.server.pages.console' && in_array('GET', $route->methods(), true) && $route->parameterNames() === ['tenant']) {
                $url = route($route->getName(), ['tenant' => $server]);
                $response = visit($admin, $url);
                if ($response->isRedirect() && rtrim((string) $response->headers->get('Location'), '/') !== rtrim($console, '/')) {
                    throw new RuntimeException($url.' goes to '.$response->headers->get('Location').' instead of the console');
                }
                if (! $response->isRedirect() && $response->getStatusCode() < 400) {
                    throw new RuntimeException($url.' opens on a locked server');
                }
            }
        }
        expectOk(visit($admin, $console), $console);
    } finally {
        $server->forceFill(['name' => $name])->saveQuietly();
    }
});
step('panel settings are saved and a bad value is refused', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $bad = Livewire\Livewire::actingAs($admin)->test(Settings::class)->set('data.accent', 'red')->call('save');
    if ($bad->errors()->isEmpty()) {
        throw new RuntimeException('an accent colour that is not a colour was accepted');
    }
    try {
        PanelSettings::save(['overview_seconds' => 2]);
        throw new RuntimeException('a refresh of 2 seconds was accepted');
    } catch (ValidationException) {
    }
    // The refresh time is no longer on the settings page; a saved one stays when the page saves.
    PanelSettings::save(['overview_seconds' => 20]);
    noErrors(Livewire\Livewire::actingAs($admin)->test(Settings::class)->set('data.accent', '#336699')->call('save'));
    if (PanelSettings::get('overview_seconds') !== 20 || PanelSettings::get('accent') !== '#336699') {
        throw new RuntimeException('settings were not saved: '.json_encode(PanelSettings::all()));
    }
    $friends = PanelSettings::get('friends_mode');
    PanelSettings::save(['friends_mode' => true]);
    $on = PanelSettings::friendsMode();
    PanelSettings::save(['friends_mode' => false]);
    $off = PanelSettings::friendsMode();
    PanelSettings::save(['friends_mode' => (bool) $friends]);
    if ($on !== true || $off !== false) {
        throw new RuntimeException('friendsMode() does not follow the friends mode setting');
    }
});
step('Health limits: chosen on Health, red above yellow, and a node\'s state follows them (Khion 23-11)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    try {
        $wrong = Livewire\Livewire::actingAs($admin)->test(HealthLimits::class)->set('data.load_warning', 90)->set('data.load_critical', 80)->call('save');
        if ($wrong->errors()->isEmpty() || PanelSettings::get('load_critical') !== 95) {
            throw new RuntimeException('a red limit below the yellow one was accepted: '.json_encode([PanelSettings::get('load_warning'), PanelSettings::get('load_critical')]));
        }
        noErrors(Livewire\Livewire::actingAs($admin)->test(HealthLimits::class)->set('data.load_warning', 70)->set('data.load_critical', 80)->call('save'));
        $limits = HostHealth::limits();
        $node = ['maintenance' => false, 'stats' => ['cpu_percent' => 75, 'memory_used' => 85, 'memory_total' => 100, 'disk_used' => 10, 'disk_total' => 100]];
        $summary = HostHealth::summarize([$node]);
        $shown = HostHealth::present($summary + ['label_key' => 'healthy', 'nodes' => []]);
        if ($limits !== [70, 80] || $summary['metric_states']['cpu'] !== 'warning' || $summary['metric_states']['memory'] !== 'critical' || ($shown['limits'] ?? null) !== [70, 80]) {
            throw new RuntimeException('the node state does not follow the saved limits: '.json_encode([$limits, $summary['metric_states'], $shown['limits'] ?? null]));
        }
    } finally {
        PanelSettings::save(['load_warning' => 85, 'load_critical' => 95]);
    }
});
step('a save that changed a setting loads the settings again, so the top bar shows it (K-B76)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $name = PanelSettings::get('brand_name');
    try {
        $changed = Livewire\Livewire::actingAs($admin)->test(Settings::class)->set('data.brand_name', 'Changed name')->call('save');
        noErrors($changed);
        if (! str_contains((string) ($changed->effects['redirect'] ?? ''), parse_url(Settings::getUrl(panel: 'admin'), PHP_URL_PATH))) {
            throw new RuntimeException('after a changed name the page was not loaded again: the top bar keeps the old name');
        }
        // Save without a change stays where it is.
        $same = Livewire\Livewire::actingAs($admin)->test(Settings::class)->call('save');
        noErrors($same);
        if (isset($same->effects['redirect'])) {
            throw new RuntimeException('a save without changes loaded the page again');
        }
    } finally {
        PanelSettings::save(['brand_name' => $name]);
    }
});
step('with a logo, the settings page shows its size and what the top bar shows, not only the setup (K-B123)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $before = [PanelSettings::get('brand_logo'), PanelSettings::get('logo_height')];
    $logo = Brand::DIRECTORY.'/'.str_repeat('a', 40).'.png';
    Storage::disk('local')->put($logo, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    try {
        PanelSettings::save(['brand_logo' => $logo, 'logo_height' => 32]);
        $html = Livewire\Livewire::actingAs($admin)->test(Settings::class)->html();
        foreach (['class="s-size"' => 'the logo size', 'data.brand_show' => 'what the top bar shows'] as $part => $what) {
            if (! str_contains($html, $part)) {
                throw new RuntimeException("the settings page hides $what after the setup");
            }
        }
        noErrors(Livewire\Livewire::actingAs($admin)->test(Settings::class)->set('data.logo_height', 48)->call('save'));
        if ((int) PanelSettings::get('logo_height') !== 48) {
            throw new RuntimeException('the logo size from the settings page was not saved: '.json_encode(PanelSettings::get('logo_height')));
        }
    } finally {
        PanelSettings::save(['brand_logo' => $before[0], 'logo_height' => $before[1]]);
        Storage::disk('local')->delete($logo);
    }
});
step('the panel name\'s style can be changed on the settings page, not only in the setup (K-B141)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $before = PanelSettings::get('brand_effect');
    try {
        $page = Livewire\Livewire::actingAs($admin)->test(Settings::class);
        if (! str_contains($page->html(), 'class="s-style"')) {
            throw new RuntimeException('Settings › Appearance has no style for the panel name: after the setup it can no longer be changed');
        }
        $effect = $before === 'glow' ? 'shadow' : 'glow';
        noErrors($page->set('data.brand_effect', $effect)->call('save'));
        if (PanelSettings::get('brand_effect') !== $effect) {
            throw new RuntimeException('the name\'s style from the settings page was not saved: '.json_encode(PanelSettings::get('brand_effect')));
        }
    } finally {
        PanelSettings::save(['brand_effect' => $before]);
    }
});
step('what the setup sets can be changed afterwards: start page on General, checks on Health, add-ons to get (V68)', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
    $before = PanelSettings::get('start_page');
    try {
        $page = Livewire\Livewire::actingAs($admin)->test(Settings::class);
        $html = $page->html();
        if (! str_contains($html, 'data.start_page')) {
            throw new RuntimeException('Settings › General has no start page: it can only be chosen in the setup');
        }
        $other = $before === 'pelican' ? 'overview' : 'pelican';
        noErrors($page->set('data.start_page', $other)->call('save'));
        if (PanelSettings::get('start_page') !== $other) {
            throw new RuntimeException('the start page from the settings page was not saved: '.json_encode(PanelSettings::get('start_page')));
        }
        // Add-ons not installed are offered with their Hub page, as in the setup's first step.
        $missing = array_filter(Catalog::all(app(AddonRegistry::class)), fn (array $addon) => ! $addon['installed']);
        foreach ($missing as $addon) {
            if (! str_contains($html, 's-addons-available') || ! str_contains($html, e($addon['url']))) {
                throw new RuntimeException("Settings › Add-ons does not offer {$addon['name']}, which is not installed");
            }
        }
    } finally {
        PanelSettings::save(['start_page' => $before]);
    }
    $url = Health::getUrl(panel: 'admin');
    $response = visit($admin, $url);
    expectOk($response, $url);
    if (! str_contains($response->getContent(), 's-health-system') || ! str_contains($response->getContent(), e(__('simplify::setup.checks.title')))) {
        throw new RuntimeException('Health has no system diagnostics: they are only in the setup');
    }
});
step('the accent colour and refresh rate reach the panel', function () use ($admin) {
    $url = Overview::getUrl(panel: 'app');
    $response = visit($admin, $url);
    expectOk($response, $url);
    $html = $response->getContent();
    if (! str_contains($html, Color::hex('#336699')[500])) {
        throw new RuntimeException('the accent colour is not used');
    }
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    if (Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial()['performance']['overview_seconds'] !== 20) {
        throw new RuntimeException('the refresh rate is not used');
    }
});
step('an uploaded logo and panel name are shown and served', function () {
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    Storage::disk('local')->put(Brand::DIRECTORY.'/smoke-logo.png', $png);
    PanelSettings::save(['brand_name' => 'Smoke Panel', 'brand_logo' => Brand::DIRECTORY.'/smoke-logo.png']);
});
step('the panel uses the uploaded logo and name', function () use ($admin) {
    $url = Overview::getUrl(panel: 'app');
    $response = visit($admin, $url);
    expectOk($response, $url);
    if (! str_contains($response->getContent(), '/simplify/brand/smoke-logo.png')) {
        throw new RuntimeException('the logo is not used');
    }
    if (! str_contains($response->getContent(), 'Smoke Panel')) {
        throw new RuntimeException('the panel name is not used');
    }
    $logo = visit($admin, '/simplify/brand/smoke-logo.png');
    expectOk($logo, '/simplify/brand/smoke-logo.png');
    if (visit($admin, '/simplify/brand/missing.png')->getStatusCode() !== 404) {
        throw new RuntimeException('a missing logo is not a 404');
    }
});
step('settings with saved images can be saved again and keep them', function () use ($admin) {
    // Pelican 1.0.1 refuses a path in an upload field that is not the record's own; these forms have no record.
    $logo = PanelSettings::get('brand_logo');
    noErrors(Livewire\Livewire::actingAs($admin)->test(Settings::class)->call('save'));
    if ($logo === null || PanelSettings::get('brand_logo') !== $logo || ! Storage::disk('local')->exists($logo)) {
        throw new RuntimeException('saving the settings lost the logo');
    }
    $refused = Livewire\Livewire::actingAs($admin)->test(Settings::class)->set('data.brand_logo', ['file' => Brand::DIRECTORY.'/other.png'])->call('save');
    if ($refused->errors()->isEmpty() || PanelSettings::get('brand_logo') !== $logo) {
        PanelSettings::save(['brand_logo' => $logo]);
        throw new RuntimeException('a path that was not uploaded was taken as the logo');
    }
    $before = EmbedOptions::all();
    $file = EggLogo::DIRECTORY.'/smoke-page.png';
    Storage::disk('local')->put($file, Storage::disk('local')->get($logo));
    $egg = Egg::query()->whereHas('servers')->value('id');
    try {
        EmbedOptions::save([...$before, 'page_logo' => 'upload', 'page_logo_file' => $file, 'logos' => $egg === null ? [] : [$egg => $file]]);
        foreach (['status', 'style'] as $part) {
            noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => $part])->test(EmbedSettings::class)->call('save'));
            $now = EmbedOptions::all();
            if ($now['page_logo_file'] !== $file || ($egg !== null && ($now['logos'][$egg] ?? null) !== $file)) {
                throw new RuntimeException("saving the embed's {$part} lost a logo");
            }
        }
    } finally {
        EmbedOptions::save($before);
        Storage::disk('local')->delete($file);
    }
});
step('host health loads for a root admin and names a node that does not answer', function () use ($admin) {
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $health = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->refreshHostHealth();
    if (($health['hosts'] ?? 0) < 1 || $health['state'] !== 'unavailable' || ($health['nodes'][0]['problem'] ?? null) === null) {
        throw new RuntimeException('unexpected host health: '.json_encode($health));
    }
    // Also when the node does not answer: what its servers have reserved comes from the database (NodeReserved).
    $reserved = $health['nodes'][0]['reserved'] ?? null;
    if (! is_array($reserved) || ! isset($reserved['memory']['reserved'], $reserved['cpu']['state']) || ! array_key_exists('limit', $reserved['disk'])) {
        throw new RuntimeException('a node in Health has no reserved RAM, CPU and disk: '.json_encode($reserved));
    }
});
step('admin › Health shows every node, and why one does not answer', function () use ($admin) {
    $node = Node::query()->orderBy('name')->firstOrFail();
    $url = Health::getUrl(panel: 'admin');
    $response = visit($admin, $url);
    expectOk($response, $url);
    $html = $response->getContent();
    foreach (['s-health-nodes', 's-health-node ', e($node->name), e(__('simplify::dashboard.health.page.node_back'))] as $needle) {
        if (! str_contains($html, $needle)) {
            throw new RuntimeException("Health has no row for node {$node->id}: {$needle} is missing");
        }
    }
    // Every word on the rows is translated: a key that does not exist shows as the key itself.
    if (preg_match('/simplify::[a-z_.-]+|\b(reserved_of|reserved_no_limit|hosts_reporting)\b/', $html, $raw)) {
        throw new RuntimeException("Health shows an untranslated key: {$raw[0]}");
    }
});
step('the Health button knows when Pelican\'s health checks need attention', function () use ($admin) {
    // The page under the button counts the checks that failed, crashed or warn; the button gets that count's words.
    $store = fn (array $statuses) => app()->instance(ResultStore::class, new class($statuses) implements ResultStore
    {
        /** @param list<string> $statuses */
        public function __construct(private array $statuses) {}

        public function save(Collection $checkResults): void {}

        public function latestResults(): ?StoredCheckResults
        {
            return new StoredCheckResults(now(), collect($this->statuses)->map(
                fn (string $status, int $i) => new StoredCheckResult("Smoke$i", "Smoke $i", 'smoke', 'smoke', $status),
            ));
        }
    });
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    $attention = function () use ($admin) {
        Once::flush();

        $initial = Livewire\Livewire::actingAs($admin)->test(Overview::class)->instance()->initial();

        return array_key_exists('health_attention', $initial) ? $initial['health_attention'] : 'missing';
    };
    $store(['ok', 'warning', 'failed', 'skipped', 'crashed']);
    if ($attention() !== '3 need attention') {
        throw new RuntimeException('three checks need attention, the button got: '.json_encode($attention()));
    }
    $store(['ok', 'warning']);
    if ($attention() !== '1 needs attention') {
        throw new RuntimeException('one check needs attention, the button got: '.json_encode($attention()));
    }
    $store(['ok', 'skipped']);
    if ($attention() !== null) {
        throw new RuntimeException('every check is fine, the button got: '.json_encode($attention()));
    }
    $player = User::where('email', 'smoke-player@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-player@example.com']));
    $store(['failed']);
    Once::flush();
    if ((Livewire\Livewire::actingAs($player)->test(Overview::class)->instance()->initial()['health_attention'] ?? null) !== null) {
        throw new RuntimeException('someone who is no admin was told about the health checks');
    }
    // Only root admins have host health on the overview: an admin with another role is not sent the count either.
    $helper = User::where('email', 'smoke-helper@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-helper@example.com']));
    $role = Role::findOrCreate('Smoke helper', 'web');
    $role->givePermissionTo(Permission::findOrCreate('viewList server', 'web'));
    $helper->syncRoles($role);
    try {
        $helper = $helper->fresh();
        if (! $helper->isAdmin() || $helper->isRootAdmin()) {
            throw new RuntimeException('the smoke helper should be an admin who is no root admin');
        }
        Once::flush();
        if ((Livewire\Livewire::actingAs($helper)->test(Overview::class)->instance()->initial()['health_attention'] ?? null) !== null) {
            throw new RuntimeException('an admin who is no root admin was told about the health checks');
        }
        // V71: /admin opens the first page this role has, not Pelican's welcome page, and one page has its own name.
        Once::flush();
        $dashboard = Dashboard::getUrl(panel: 'admin');
        $first = visit($helper, $dashboard);
        if (! $first->isRedirect() || ! str_contains((string) $first->headers->get('Location'), '/admin/servers')) {
            throw new RuntimeException("$dashboard does not open the role's first page: HTTP ".$first->getStatusCode());
        }
    } finally {
        $helper->syncRoles([]);
        $role->delete();
        DB::table('users')->where('id', $helper->id)->delete();
    }
});
step('the panel can be installed as an app', function () use ($admin) {
    $manifest = visit($admin, '/simplify/manifest.webmanifest');
    expectOk($manifest, '/simplify/manifest.webmanifest');
    $data = json_decode($manifest->getContent(), true);
    if (($data['name'] ?? null) !== 'Smoke Panel' || count($data['icons'] ?? []) !== 3) {
        throw new RuntimeException('unexpected manifest: '.$manifest->getContent());
    }
    $worker = visit($admin, '/simplify-worker.js');
    expectOk($worker, '/simplify-worker.js');
    if (! str_contains((string) $worker->headers->get('Content-Type'), 'javascript') || str_contains($worker->getContent(), '__VERSION__')) {
        throw new RuntimeException('the worker is not served as filled-in JavaScript');
    }
    $url = Overview::getUrl(panel: 'app');
    $page = visit($admin, $url);
    expectOk($page, $url);
    if (! str_contains($page->getContent(), 'simplify/manifest.webmanifest') || ! str_contains($page->getContent(), 'simplify-worker.js')) {
        throw new RuntimeException('the page does not link the manifest and worker');
    }
});
step('app notifications: the bell sheet has every option, a device gets a message once and a dropped device is removed', function () use ($admin) {
    $url = Overview::getUrl(panel: 'app');
    $response = visit($admin, $url);
    expectOk($response, $url);
    foreach (["pushChoose('messages'", "pushChoose('pelican'", "pushChoose('updates'", 'ps-notify-devices', 'pushRemove('] as $part) {
        if (! str_contains($response->getContent(), $part)) {
            throw new RuntimeException("the bell sheet misses $part");
        }
    }
    if (Route::has('filament.app.pages.simplify-notifications')) {
        throw new RuntimeException('the separate notifications page is still registered');
    }
    $browser = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $subscription = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/smoke', 'keys' => ['p256dh' => WebPush::b64(WebPush::point($browser)), 'auth' => WebPush::b64(random_bytes(16))]];
    $removed = Push::subscribe($admin, $subscription, 'Smoke browser');
    Push::remove($admin, $removed->device);
    if (Push::current($admin, $subscription['endpoint']) !== null) {
        throw new RuntimeException('removing a device by its id kept it');
    }
    Push::subscribe($admin, $subscription, 'Smoke browser');
    // The push service takes the first message, then says the browser dropped the subscription.
    Http::fake(['fcm.googleapis.com/*' => Http::sequence()->push('', 201)->push('', 410)]);
    if (! Event::hasListeners('simplify.push')) {
        throw new RuntimeException('nobody listens to simplify.push');
    }
    $message = ['users' => [$admin->id], 'title' => 'Smoke', 'body' => 'Hello', 'url' => '/', 'tag' => 'smoke-1'];
    $first = array_sum(event('simplify.push', [$message]));
    $again = array_sum(event('simplify.push', [$message]));
    if ($first !== 1 || $again !== 0) {
        throw new RuntimeException("sent to $first and then $again devices, expected 1 and 0");
    }
    Http::assertSent(fn ($request) => $request->hasHeader('Content-Encoding', 'aes128gcm') && str_starts_with($request->header('Authorization')[0], 'vapid t='));
    if (array_sum(event('simplify.push', [[...$message, 'tag' => 'smoke-2']])) !== 0 || Push::devices($admin)->isNotEmpty()) {
        throw new RuntimeException('a device the browser dropped was kept');
    }
});
step('update notices tell root admins about a new Pelican once', function () use ($admin) {
    $browser = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $subscription = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/smoke-updates', 'keys' => ['p256dh' => WebPush::b64(WebPush::point($browser)), 'auth' => WebPush::b64(random_bytes(16))]];
    $device = Push::subscribe($admin, $subscription, 'Smoke browser');
    // Pelican up to rc.2 caches the latest versions under these keys, rc.3 and later the whole release.
    foreach (['panel:latest_version', 'wings:latest_version', 'panel:latest_release', 'wings:latest_release'] as $key) {
        cache()->forget($key);
    }
    Http::fake([
        'api.github.com/*' => Http::response(['tag_name' => 'v99.0.0', 'body' => '']),
        'fcm.googleapis.com/*' => Http::response('', 201),
        '*' => Http::response('', 500),
    ]);
    cache()->forget('simplify.update-notice.pelican-99.0.0');
    $bell = fn () => $admin->notifications()->where('data->title', 'Pelican 99.0.0 is available')->count();
    $admin->notifications()->where('data->title', 'Pelican 99.0.0 is available')->delete();
    if (Artisan::call('simplify:update-notices') !== 0 || ! in_array('pelican-99.0.0', $device->refresh()->received ?? [], true)) {
        throw new RuntimeException('no update notice: '.Artisan::output().json_encode($device->received));
    }
    if ($bell() !== 1) {
        throw new RuntimeException('the bell got '.$bell().' notices about the new Pelican, expected 1');
    }
    if (UpdateNotices::send() !== 0 || $bell() !== 1) {
        throw new RuntimeException('the same update was announced twice');
    }
    $device->delete();
    // The bell gets it without app notifications too: those are a choice per panel and per device.
    cache()->forget('simplify.update-notice.pelican-99.0.0');
    $admin->notifications()->where('data->title', 'Pelican 99.0.0 is available')->delete();
    PanelSettings::save(['push' => false]);
    try {
        UpdateNotices::send();
        if ($bell() !== 1) {
            throw new RuntimeException('with app notifications off the bell got '.$bell().' notices, expected 1');
        }
    } finally {
        PanelSettings::save(['push' => true]);
        $admin->notifications()->where('data->title', 'Pelican 99.0.0 is available')->delete();
    }
});
step('announcements: live bars show for the right people, and the admin list is for root admins', function () use ($admin) {
    $player = User::where('email', 'smoke-player@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-player@example.com']));
    Announcement::query()->delete();
    Announcement::create(['category' => 'warning', 'title' => 'Smoke maintenance tonight', 'ends_at' => now()->addHour(), 'button_url' => '/']);
    Announcement::create(['title' => 'Smoke for admins', 'audience' => 'admins']);
    Announcement::create(['title' => 'Smoke later', 'starts_at' => now()->addDay()]);
    // The overview is the start page: Pelican's list at / sends there.
    $home = Overview::getUrl(panel: 'app');
    $response = visit($player, $home);
    expectOk($response, $home);
    $page = $response->getContent();
    if (! str_contains($page, 'Smoke maintenance tonight') || str_contains($page, 'Smoke for admins') || str_contains($page, 'Smoke later')) {
        throw new RuntimeException('the wrong bars show for a player');
    }
    if (! str_contains(visit($admin, $home)->getContent(), 'Smoke for admins')) {
        throw new RuntimeException('an admin misses the admins-only bar');
    }
    $url = AnnouncementResource::getUrl(panel: 'admin');
    $list = visit($admin, $url);
    expectOk($list, $url);
    if (! str_contains($list->getContent(), 'Smoke later') || str_contains((string) visit($player, $url)->getContent(), 'Smoke later')) {
        throw new RuntimeException('the admin list is wrong or opens for a player');
    }
});
step('announcements: a server page shows them as short rows in the top bar, not as bars above the console', function () use ($admin, $server) {
    $note = Announcement::create(['title' => 'Smoke card note', 'body' => 'Short and in the card']);
    try {
        $url = Filament\Facades\Filament::getPanel('server')->getUrl($server);
        $response = visit($admin, $url);
        if ($response->isRedirect()) {
            $url = (string) $response->headers->get('Location');
            $response = visit($admin, $url);
        }
        expectOk($response, $url);
        $page = $response->getContent();
        if (! str_contains($page, 'class="ps-boot is-server"')) {
            throw new RuntimeException('the server page has no placeholders while it starts');
        }
        $card = strpos($page, 'ps-info-notes');
        if ($card === false || strpos($page, 'Smoke card note', $card) === false || str_contains($page, 'simplify-announcement-')) {
            throw new RuntimeException('the announcement is not a row in the top bar');
        }
    } finally {
        $note->delete();
    }
});
step('announcements: unpin moves a bar to the bell, pin brings it back, and the scheduler fills the bell once', function () {
    $player = User::where('email', 'smoke-player@example.com')->firstOrFail();
    $live = Announcement::query()->where('title', 'Smoke maintenance tonight')->firstOrFail();
    auth()->setUser($player);
    Livewire\Livewire::test(AnnouncementBars::class)->call('unpin', $live->id);
    if (Announcement::barsFor($player)->whereKey($live->id)->exists() || ! AnnouncementBell::has($live->id, $player)) {
        throw new RuntimeException('unpinning did not move the bar to the bell');
    }
    Livewire\Livewire::test(AnnouncementBars::class)->call('pin', $live->id);
    if (Announcement::barsFor($player)->whereKey($live->id)->doesntExist() || AnnouncementBell::has($live->id, $player)) {
        throw new RuntimeException('pinning did not bring the bar back');
    }
    $bell = Announcement::create(['title' => 'Smoke in the bell', 'in_bell' => true]);
    if (Artisan::call('simplify:announcements') !== 0) {
        throw new RuntimeException('the scheduler command failed: '.Artisan::output());
    }
    Artisan::call('simplify:announcements');
    if ($player->notifications()->where('data->viewData->simplify_announcement', $bell->id)->count() !== 1) {
        throw new RuntimeException('the bell item did not arrive exactly once');
    }
});
step('announcements: Email sends it once to each account that wants it, and the link in the email turns them off and on without signing in', function () use ($admin) {
    $player = User::where('email', 'smoke-player@example.com')->firstOrFail();
    $fail = fn (string $why) => throw new RuntimeException($why);
    // Without a mail server the toggle is off and says so.
    config(['mail.default' => 'log']);
    if (AnnouncementEmail::available()) {
        $fail('the log mailer counts as a mail server');
    }
    $settings = AnnouncementEmail::settingsUrl();
    $html = view('simplify::announcements.mail-missing', ['url' => $settings])->render();
    if ($settings === null || ! str_contains($settings, 'mail') || ! str_contains($html, e(__('simplify::announcements.form.email_missing'))) || ! str_contains($html, e($settings))) {
        $fail('the notice does not say mail is not set up, or does not link to the mail settings: '.var_export($settings, true));
    }
    // Where the test renders the create form, its Email part says so too.
    $form = Livewire\Livewire::actingAs($admin)->test(ManageAnnouncements::class)->call('mountAction', 'create')->html();
    if (str_contains($form, e(__('simplify::announcements.form.email_help'))) && ! str_contains($form, e(__('simplify::announcements.form.email_missing')))) {
        $fail('the form shows Email but not that mail is not set up');
    }
    config(['mail.default' => 'smtp', 'mail.from.address' => 'panel@example.com']);
    Mail::fake();
    // The link turns them off: opening it only shows a button, the button (or a mail app's one-click POST) turns them off.
    $link = AnnouncementEmail::unsubscribeUrl($player);
    $client = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $page = $client->get($link);
    if ($page->getStatusCode() !== 200 || ! str_contains((string) $page->getContent(), e(__('simplify::announcements.mail.stop')))) {
        $fail('the stop link does not open its page: '.$page->getStatusCode());
    }
    if (! AnnouncementEmail::wanted($player)) {
        $fail('opening the link turned the emails off; only the button may');
    }
    $page = $client->post($link);
    if ($page->getStatusCode() !== 200 || AnnouncementEmail::wanted($player)) {
        $fail('the button did not turn the emails off: '.$page->getStatusCode());
    }
    $tampered = [$client->post($link.'x')->getStatusCode(), $client->get(preg_replace('#/announcement-emails/\d+#', '/announcement-emails/'.$admin->id, $link))->getStatusCode()];
    if ($tampered !== [403, 403]) {
        $fail('a changed link is not refused: '.json_encode($tampered));
    }

    $mail = Announcement::create(['title' => 'Smoke by email', 'body' => 'Line one & <b>two</b>', 'in_bell' => false, 'push' => false, 'email' => true]);
    Artisan::call('simplify:announcements');
    Artisan::call('simplify:announcements');
    $sent = Mail::sent(AnnouncementMail::class);
    $to = fn (User $user) => $sent->filter(fn (AnnouncementMail $one) => $one->hasTo($user->email))->count();
    if ($to($admin) !== 1 || $to($player) !== 0) {
        $fail('the admin did not get it once, or the player who turned them off got it: '.$to($admin).'/'.$to($player));
    }
    $wanting = User::query()->get()->filter(fn (User $user) => filter_var((string) $user->email, FILTER_VALIDATE_EMAIL) && AnnouncementEmail::wanted($user))->count();
    if ($sent->count() !== $wanting) {
        $fail('not exactly one email per account that wants them: '.$sent->count().' for '.$wanting);
    }
    $mail->refresh();
    if ($mail->email_sent !== $wanting || $mail->email_total !== $wanting || $mail->email_failed) {
        $fail('the list does not count the emails: '.json_encode($mail->only(['email_sent', 'email_total', 'email_failed'])));
    }
    // Back on: the player gets it on the next minute, within a day after the start.
    $client->post($link, ['on' => '1']);
    Artisan::call('simplify:announcements');
    if (Mail::sent(AnnouncementMail::class)->filter(fn (AnnouncementMail $one) => $one->hasTo($player->email))->count() !== 1) {
        $fail('turned back on, the player did not get it');
    }
    // The email: escaped, with the stop link and the mail app's one-click header.
    $html = (new AnnouncementMail($mail, $player))->render();
    if (! str_contains($html, 'Smoke by email') || ! str_contains($html, '&lt;b&gt;two&lt;/b&gt;') || ! str_contains($html, '/simplify/announcement-emails/'.$player->id)) {
        $fail('the email misses its title, its stop link, or shows the message as HTML');
    }
    $headers = (new AnnouncementMail($mail, $player))->headers()->text;
    if (($headers['List-Unsubscribe-Post'] ?? '') !== 'List-Unsubscribe=One-Click' || ! str_contains($headers['List-Unsubscribe'] ?? '', '/announcement-emails/')) {
        $fail('the email has no one-click unsubscribe header');
    }
    $mail->delete();
});
step('settings: an own browser tab icon is on every page and the status page, as a 64 pixel PNG, and the app icon stands in without one', function () use ($admin) {
    if (! function_exists('imagecreatetruecolor')) {
        return;
    }
    $icons = function (string $html): array {
        preg_match_all('/<link\b[^>]*\brel="icon"[^>]*>/', $html, $links);

        return array_map(fn (string $link): string => preg_match('/\bhref="([^"]*)"/', $link, $href) ? html_entity_decode($href[1]) : '', $links[0]);
    };
    $image = imagecreatetruecolor(200, 120);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 40, 40));
    ob_start();
    imagepng($image);
    $file = Brand::DIRECTORY.'/smoke-favicon.png';
    Storage::disk('local')->put($file, (string) ob_get_clean());
    PanelSettings::save(['app_favicon' => $file]);
    $url = WebApp::favicon();
    if ($url === null || ! str_contains($url, '/simplify/favicon.png')) {
        throw new RuntimeException('no favicon address for an own favicon: '.var_export($url, true));
    }
    $png = WebApp::faviconPng();
    $size = $png === null ? false : getimagesizefromstring($png);
    if ($size === false || $size[0] !== WebApp::FAVICON || $size[1] !== WebApp::FAVICON) {
        throw new RuntimeException('the favicon is not a square PNG of '.WebApp::FAVICON.' pixels');
    }
    $page = (string) visit($admin, Settings::getUrl(panel: 'admin'))->getContent();
    if ($icons($page) !== [$url]) {
        throw new RuntimeException('the settings page has another icon than the own favicon: '.json_encode($icons($page)));
    }
    $status = visit($admin, '/status');
    if (! str_contains((string) $status->getContent(), '<link rel="icon" href="'.e($url).'">')) {
        throw new RuntimeException('the status page has no favicon');
    }
    // K-B181: one icon link on every page, the same on Simplify's pages and on Pelican's, with an own icon and without.
    $everywhere = function () use ($admin, $icons): array {
        $found = [];
        foreach ([Overview::getUrl(panel: 'app'), '/admin/servers', '/admin/users', Settings::getUrl(panel: 'admin')] as $address) {
            boot(); // Pages of two panels in one step: each its own application, see boot().
            $response = visit($admin, $address);
            expectOk($response, $address);
            $found[$address] = $icons((string) $response->getContent());
        }

        return $found;
    };
    foreach ($everywhere() as $address => $found) {
        if ($found !== [$url]) {
            throw new RuntimeException($address.' does not have just the own favicon: '.json_encode($found));
        }
    }
    PanelSettings::save(['app_favicon' => null]);
    if (! PanelSettings::get('app_icon')) {
        foreach ($everywhere() as $address => $found) {
            if ($found !== [Assets::url('favicon.svg')]) {
                throw new RuntimeException($address.' does not have just Simplify\'s favicon: '.json_encode($found));
            }
        }
        if (WebApp::tabIcon('/my-own.ico') !== '/my-own.ico') {
            throw new RuntimeException('an icon set in Pelican does not stay');
        }
    }
    if (WebApp::favicon() !== null && ! PanelSettings::get('app_icon')) {
        throw new RuntimeException('without an own favicon or app icon the panel keeps its own favicon');
    }
    Storage::disk('local')->delete($file);
});
step('announcement task: sends now to the owner once, and "when online" waits in the scheduler, then says it did not come online (K-B64)', function () use ($server) {
    $owner = User::query()->findOrFail($server->owner_id);
    $owner->notifications()->delete();
    $run = function (array $payload) use ($server) {
        $task = new Task(['payload' => TaskAnnouncement::encode($payload)]);
        $task->setRelation('server', $server);
        $task->setRelation('schedule', new Schedule(['name' => 'Smoke schedule']));
        (new AnnouncementTask)->runTask($task);
    };
    $run(['message' => 'Smoke task now', 'send' => 'now', 'notify' => true]);
    if ($owner->notifications()->where('data->body', 'Smoke task now')->count() !== 1) {
        throw new RuntimeException('"now" did not reach the owner exactly once');
    }
    $run(['message' => 'Smoke task online', 'send' => 'online', 'notify' => true]);
    $waits = fn () => DB::table(TaskWaits::TABLE)->where('server_id', $server->id);
    if ($waits()->count() !== 1) {
        throw new RuntimeException('"when online" did not wait in the table (the server has no Wings here, so it is offline)');
    }
    Artisan::call('simplify:announcements');
    if ($waits()->count() !== 1 || $owner->notifications()->where('data->body', 'Smoke task online')->exists()) {
        throw new RuntimeException('an offline server got the announcement, or stopped waiting before 10 minutes');
    }
    $waits()->update(['started_at' => time() - TaskAnnouncement::WAIT_SECONDS - 1]);
    Artisan::call('simplify:announcements');
    Artisan::call('simplify:announcements');
    $said = __('simplify::announcements.task.not_online', ['server' => $server->name], $owner->language ?: 'en');
    if ($waits()->exists() || $owner->notifications()->where('data->body', $said)->count() !== 1) {
        throw new RuntimeException('after 10 minutes the owner did not hear once that the server did not come online');
    }
});
step('announcements on a server start: no bar and no bell item at a time, the scheduler only remembers an offline server', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $announcement = Announcement::query()->create([
        'title' => 'Smoke back online', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id],
        'in_bell' => true, 'push' => false, 'in_game' => true, 'created_by' => $admin->id,
    ]);
    try {
        if (Announcement::barsFor($admin)->whereKey($announcement->id)->exists()) {
            throw new RuntimeException('an announcement for a server start shows as a bar');
        }
        Artisan::call('simplify:announcements');
        $announcement->refresh();
        if ($admin->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->exists()) {
            throw new RuntimeException('an announcement for a server start went to the bell before any start');
        }
        // Wings says the server is off: remembered as off, nothing sent.
        cache()->put("servers.$server->uuid.status", ContainerStatus::Offline, 60);
        cache()->forget('simplify-announcements.start.'.$announcement->id.'.'.intdiv(time(), 60));
        Artisan::call('simplify:announcements');
        $announcement->refresh();
        if ($announcement->start_seen != [$server->id => false] || $announcement->in_game_at !== null) {
            throw new RuntimeException('the scheduler did not remember the server as offline: '.json_encode($announcement->start_seen));
        }
        $announcement->update(['start_servers' => [$server->id, $server->id + 100000]]);
        if ($announcement->refresh()->start_seen !== null) {
            throw new RuntimeException('other servers did not make it look afresh');
        }
    } finally {
        $announcement->delete();
    }
});
step('announcements on a server start: a missed answer from Wings is no stop and start (K-B86)', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $announcement = Announcement::query()->create([
        'title' => 'Smoke never stopped', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id],
        'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $items = fn () => $admin->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->count();
    // One look of the scheduler with what Wings says about the server: Pelican keeps that answer in its cache.
    $look = function (ContainerStatus $status, int $uptime = 0) use ($announcement, $server) {
        cache()->put("servers.$server->uuid.status", $status, 60);
        cache()->put("servers.$server->uuid.resources", $uptime ? ['uptime' => $uptime * 1000] : [], 60);
        cache()->forget('simplify-announcements.start.'.$announcement->id.'.'.intdiv(time(), 60));
        Artisan::call('simplify:announcements');

        return $announcement->refresh()->start_seen;
    };
    try {
        $look(ContainerStatus::Running, 3600);
        $seen = $look(ContainerStatus::Missing);
        if (! is_int($seen[$server->id] ?? null)) {
            throw new RuntimeException('with no answer from Wings the running server was not kept as running: '.json_encode($seen));
        }
        $look(ContainerStatus::Running, 3660);
        if ($items() !== 0) {
            throw new RuntimeException('a server that never stopped got its start announcement after one missed answer from Wings');
        }
        // A real restart while Wings was silent still goes out, once.
        $look(ContainerStatus::Missing);
        $look(ContainerStatus::Running, 20);
        $look(ContainerStatus::Running, 80);
        if ($items() !== 1) {
            throw new RuntimeException('a restart during the silence went out '.$items().' times, expected once');
        }
    } finally {
        cache()->forget("servers.$server->uuid.status");
        cache()->forget("servers.$server->uuid.resources");
        $announcement->delete();
    }
});
step('announcements on a server start: only starts on the chosen days go out (Khion 15-11)', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $today = now()->utc()->isoWeekday();
    $announcement = Announcement::query()->create([
        'title' => 'Smoke started on days', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id],
        'weekly_days' => [$today % 7 + 1], 'weekly_zone' => 'UTC',
        'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $items = fn () => $admin->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->count();
    try {
        // What the scheduler does with a start it saw (StartAnnouncements::look).
        if (StartAnnouncements::startedToday($announcement, $server) || $items() !== 0) {
            throw new RuntimeException('a start on another day went out');
        }
        $announcement->update(['weekly_days' => [$today]]);
        if (! StartAnnouncements::startedToday($announcement->refresh(), $server) || $items() !== 1) {
            throw new RuntimeException('a start on a chosen day did not go out: '.$items());
        }
        $announcement->update(['weekly_days' => []]);
        if (! StartAnnouncements::startedToday($announcement->refresh(), $server) || $items() !== 1) {
            throw new RuntimeException('without days a start did not go out every day');
        }
    } finally {
        $announcement->delete();
    }
});
step('announcements on a server start: once per day sends the first start of each chosen day, in its hours, every week (K-B93)', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $now = now()->utc()->setTime(12, 0)->getTimestamp();
    $announcement = Announcement::query()->create([
        'title' => 'Smoke started once a day', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id], 'start_daily' => true,
        'weekly_days' => [], 'weekly_zone' => 'UTC', 'start_from' => '10:00', 'start_until' => '22:00',
        'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $items = fn () => $admin->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->count();
    try {
        if (StartAnnouncements::startedToday($announcement, $server, $now - 4 * 3600) || $items() !== 0) {
            throw new RuntimeException('a start before its hours went out');
        }
        if (! StartAnnouncements::startedToday($announcement->refresh(), $server, $now) || $items() !== 1) {
            throw new RuntimeException('the first start of the day did not go out: '.$items());
        }
        if (StartAnnouncements::startedToday($announcement->refresh(), $server, $now + 3600) || $items() !== 1) {
            throw new RuntimeException('a restart later that day went out again: '.$items());
        }
        if ($announcement->refresh()->state() === 'ended') {
            throw new RuntimeException('once per day ended the announcement, so it would not come back next week');
        }
        if (! StartAnnouncements::startedToday($announcement->refresh(), $server, $now + 7 * 86400) || $items() < 1) {
            throw new RuntimeException('the next chosen day it did not go out again');
        }
    } finally {
        $announcement->delete();
    }
});
step('announcements on a server start: one that goes out once keeps its bell item when it ends (K-B68)', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $announcement = Announcement::query()->create([
        'title' => 'Smoke started once', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id], 'start_once' => true,
        'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $items = fn () => $admin->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->count();
    try {
        // What the scheduler does on a start (StartAnnouncements::started): the bell item, then the end of a once-only one.
        StartAnnouncements::started($announcement, $server);
        if ($announcement->refresh()->state() !== 'ended') {
            throw new RuntimeException('an announcement that goes out once did not end after its start');
        }
        if ($items() !== 1) {
            throw new RuntimeException('the bell item of a server start was gone right after it was sent: '.$items());
        }
        // The list says Sent from then on: it kept saying "Waits for start" after the start had gone out (K-B89).
        if ($announcement->in_bell_at === null) {
            throw new RuntimeException('after its start went out the list still says the bell waits for a start');
        }
        // Ending it by hand keeps the message of the start as well; deleting it takes it away.
        $announcement->update(['ends_at' => now()->subMinute()]);
        if ($items() !== 1) {
            throw new RuntimeException('ending an announcement on a server start took its bell item away');
        }
    } finally {
        $announcement->delete();
    }
    if ($items() !== 0) {
        throw new RuntimeException('a deleted announcement left its bell item behind');
    }
});
step('announcements: Devices reached counts the devices of the latest sending, not every sending added up (K-B87)', function () use ($admin, $server) {
    $browser = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $device = Push::subscribe($admin, ['endpoint' => 'https://fcm.googleapis.com/fcm/send/smoke-reached', 'keys' => ['p256dh' => WebPush::b64(WebPush::point($browser)), 'auth' => WebPush::b64(random_bytes(16))]], 'Smoke browser');
    Http::fake(['fcm.googleapis.com/*' => Http::response('', 201), '*' => Http::response('', 500)]);
    $start = Announcement::query()->create([
        'title' => 'Smoke reached on a start', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id],
        'in_bell' => false, 'push' => true, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $turn = now()->utc()->subMinutes(2)->startOfMinute();
    $weekly = Announcement::query()->create([
        'title' => 'Smoke reached each week', 'send_on' => Weekly::SEND_ON, 'weekly_days' => [$turn->isoWeekday()], 'weekly_at' => $turn->format('H:i'),
        'weekly_zone' => 'UTC', 'weekly_hours' => 1, 'in_bell' => false, 'push' => true, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    try {
        // One device, three starts: the list said "Devices reached: 3" (Khion: 12, with one device).
        foreach ([1, 2, 3] as $nth) {
            StartAnnouncements::started($start->refresh(), $server);
            sleep(1);
        }
        if ($start->refresh()->pushed_to !== 1) {
            throw new RuntimeException('one device and three starts: Devices reached says '.$start->pushed_to);
        }
        // On days of the week: last week's turn reached 7 devices, this week's turn reaches the one there is now.
        $weekly->forceFill(['pushed_to' => 7, 'weekly_from' => $turn->clone()->subWeek(), 'weekly_until' => $turn->clone()->subWeek()->addHour()])->saveQuietly();
        WeeklyAnnouncements::runDue();
        Simplify\Core\Announcements\Services\Push::sendDue();
        Simplify\Core\Announcements\Services\Push::sendDue();
        if ($weekly->refresh()->pushed_to !== 1) {
            throw new RuntimeException('one device in this week\'s turn: Devices reached says '.$weekly->pushed_to);
        }
    } finally {
        $start->delete();
        $weekly->delete();
        $device->delete();
    }
});
step('announcements on days of the week: the form saves the days and time, each turn goes out once and shows the bar again (Khion 15-11)', function () use ($admin) {
    // The form: days, times, how long the bar stays and the author's time zone are saved as Simplify reads them.
    Livewire\Livewire::actingAs($admin)->test(ManageAnnouncements::class)
        ->call('mountAction', 'create')
        ->set('mountedActions.0.data.title', 'Smoke weekly form')
        ->set('mountedActions.0.data.when', FormData::WEEKLY)
        ->set('mountedActions.0.data.weekly_days', ['5', '1'])
        ->set('mountedActions.0.data.weekly_times', ['19:00', '12:00'])
        ->set('mountedActions.0.data.stay', 'for')
        ->set('mountedActions.0.data.stay_n', '30')
        ->set('mountedActions.0.data.stay_unit', 'minutes')
        ->call('callMountedAction')
        ->assertHasNoErrors();
    $saved = Announcement::query()->where('title', 'Smoke weekly form')->first();
    if (! $saved || $saved->send_on !== Weekly::SEND_ON || $saved->weekly_days !== [1, 5] || $saved->weekly_times !== ['12:00', '19:00'] || ! $saved->bar || $saved->stay !== 'for' || $saved->stay_minutes !== 30 || Weekly::zone($saved->weekly_zone) !== $saved->weekly_zone) {
        throw new RuntimeException('the form did not save an announcement for every week: '.json_encode($saved?->only(['send_on', 'weekly_days', 'weekly_times', 'bar', 'stay', 'stay_minutes', 'weekly_zone'])));
    }
    $saved->delete();

    // Its turn was two minutes ago, today (UTC): it goes out now, with the bar.
    $turn = now()->utc()->subMinutes(2)->startOfMinute();
    $announcement = Announcement::query()->create([
        'title' => 'Smoke weekly', 'send_on' => Weekly::SEND_ON, 'weekly_days' => [$turn->isoWeekday()], 'weekly_at' => $turn->format('H:i'),
        'weekly_zone' => 'UTC', 'weekly_hours' => 1, 'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $other = Announcement::query()->create([
        'title' => 'Smoke weekly tomorrow', 'send_on' => Weekly::SEND_ON, 'weekly_days' => [$turn->isoWeekday() % 7 + 1], 'weekly_at' => $turn->format('H:i'),
        'weekly_zone' => 'UTC', 'weekly_hours' => 1, 'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $items = fn () => $admin->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->count();
    $bars = fn () => Announcement::barsFor($admin)->pluck('id')->map(fn ($id) => (int) $id)->all();
    try {
        if (WeeklyAnnouncements::runDue() !== 1 || $announcement->refresh()->weekly_from?->getTimestamp() !== $turn->getTimestamp()) {
            throw new RuntimeException('today\'s turn did not start: '.json_encode($announcement->only(['weekly_from', 'weekly_until'])));
        }
        AnnouncementBell::deliverDue();
        if ($items() !== 1 || ! in_array($announcement->id, $bars(), true) || in_array($other->id, $bars(), true)) {
            throw new RuntimeException('a turn did not reach the bell and the bars, or another day showed: bell '.$items().' bars '.json_encode($bars()));
        }
        // The next minute: the same turn, nothing new.
        AnnouncementResource::deliverNow();
        if (WeeklyAnnouncements::runDue() !== 0 || $items() !== 1) {
            throw new RuntimeException('the same turn went out twice');
        }
        // Unpinned last week: this week's turn shows the bar again and puts one new item in the bell.
        $announcement->dismissedBy()->syncWithoutDetaching([$admin->id => ['created_at' => now()]]);
        $announcement->forceFill(['weekly_from' => $turn->clone()->subWeek(), 'weekly_until' => $turn->clone()->subWeek()->addHour()])->saveQuietly();
        if (in_array($announcement->id, $bars(), true)) {
            throw new RuntimeException('the bar showed outside its hours');
        }
        if (WeeklyAnnouncements::runDue() !== 1) {
            throw new RuntimeException('a new week did not start a new turn');
        }
        AnnouncementBell::deliverDue();
        if ($items() !== 1 || ! in_array($announcement->id, $bars(), true)) {
            throw new RuntimeException('a new turn did not bring the bar and one bell item back: bell '.$items().' bars '.json_encode($bars()));
        }
        // The list says when it goes out.
        $list = visit($admin, AnnouncementResource::getUrl(panel: 'admin'))->getContent();
        if (! str_contains((string) $list, $turn->format('H:i'))) {
            throw new RuntimeException('the list does not show the days and time');
        }
    } finally {
        $announcement->delete();
        $other->delete();
    }
});
step('announcements: the form asks what, when, where and who, and a server moment is stored as the scheduler reads it (V65)', function () use ($admin, $server) {
    Livewire\Livewire::actingAs($admin)->test(ManageAnnouncements::class)
        ->call('mountAction', 'create')
        ->set('mountedActions.0.data.title', 'Smoke form stop')
        ->set('mountedActions.0.data.when', FormData::SERVER)
        ->set('mountedActions.0.data.start_event', 'stop')
        ->set('mountedActions.0.data.start_servers', [(string) $server->id])
        ->set('mountedActions.0.data.often', FormData::DAY)
        ->set('mountedActions.0.data.bar', true)
        ->set('mountedActions.0.data.stay', 'for')
        ->set('mountedActions.0.data.stay_n', '2')
        ->set('mountedActions.0.data.stay_unit', 'hours')
        ->set('mountedActions.0.data.in_bell', true)
        ->set('mountedActions.0.data.audience', Rules::SERVER_AUDIENCE)
        ->call('callMountedAction')
        ->assertHasNoErrors();
    $saved = Announcement::query()->where('title', 'Smoke form stop')->first();
    try {
        $want = ['send_on' => StartTrigger::START, 'start_event' => 'stop', 'start_servers' => [(int) $server->id], 'start_daily' => true, 'start_once' => false, 'bar' => true, 'stay' => 'for', 'stay_minutes' => 120, 'audience' => Rules::SERVER_AUDIENCE, 'in_game_target' => 'started'];
        if (! $saved || $saved->only(array_keys($want)) != $want || $saved->starts_at !== null) {
            throw new RuntimeException('the form did not save a server moment: '.json_encode($saved?->only([...array_keys($want), 'starts_at'])));
        }
        // What the form shows when it is opened again, and the sentence in the list.
        $shown = FormData::fill($saved->attributesToArray());
        if ($shown['when'] !== FormData::SERVER || $shown['often'] !== FormData::DAY || $shown['stay_n'] !== 2 || $shown['stay_unit'] !== 'hours') {
            throw new RuntimeException('a saved server moment does not open as it was filled in: '.json_encode($shown));
        }
        $list = (string) visit($admin, AnnouncementResource::getUrl(panel: 'admin'))->getContent();
        $sentence = __('simplify::announcements.summary.stop_day', ['servers' => $server->name]);
        if (! str_contains(html_entity_decode($list, ENT_QUOTES), $sentence)) {
            throw new RuntimeException('the list does not say what the announcement does: '.$sentence);
        }
        // A new form starts as "now, with a bar, for everyone", and an example fills in its answers.
        Livewire\Livewire::actingAs($admin)->test(ManageAnnouncements::class)
            ->call('mountAction', 'create')
            ->assertSet('mountedActions.0.data.when', FormData::NOW)
            ->assertSet('mountedActions.0.data.bar', true)
            ->assertSet('mountedActions.0.data.stay', 'ended')
            ->assertSet('mountedActions.0.data.audience', 'everyone')
            ->assertSet('mountedActions.0.data.in_bell', true)
            // Testlab 22-11: a click on the choice that is on emptied it, and Create refused.
            ->set('mountedActions.0.data.when', null)
            ->assertSet('mountedActions.0.data.when', FormData::NOW)
            ->set('mountedActions.0.data.audience', null)
            ->assertSet('mountedActions.0.data.audience', 'everyone')
            // Maintenance tonight comes with its date filled in.
            ->set('mountedActions.0.data.example', 'maintenance')
            ->assertSet('mountedActions.0.data.when', FormData::DATE)
            ->assertNotSet('mountedActions.0.data.starts_at', null)
            ->set('mountedActions.0.data.example', 'weekend')
            ->assertSet('mountedActions.0.data.when', FormData::SERVER)
            ->assertSet('mountedActions.0.data.often', FormData::DAY)
            ->assertSet('mountedActions.0.data.bar', false)
            ->assertSet('mountedActions.0.data.start_from', '10:00')
            ->assertSet('mountedActions.0.data.audience', Rules::SERVER_AUDIENCE);
    } finally {
        $saved?->delete();
    }
});
step('announcements on a server moment: "people with access to the server" reaches the owner and subusers only, in the bell and as a bar (K-B94)', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $owner = User::query()->findOrFail($server->owner_id);
    $player = User::where('email', 'smoke-player@example.com')->firstOrFail();
    $guest = User::where('email', 'smoke-guest@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-guest@example.com']));
    DB::table('subusers')->where('server_id', $server->id)->whereIn('user_id', [$player->id, $guest->id])->delete();
    DB::table('subusers')->insert(['server_id' => $server->id, 'user_id' => $guest->id, 'permissions' => '[]', 'created_at' => now(), 'updated_at' => now()]);
    $announcement = Announcement::query()->create([
        'title' => 'Smoke for the server', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id], 'audience' => Rules::SERVER_AUDIENCE,
        'bar' => true, 'stay' => 'for', 'stay_minutes' => 30, 'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $items = fn (User $user) => $user->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->count();
    $bar = fn (User $user) => Announcement::barsFor($user)->whereKey($announcement->id)->exists();
    try {
        if ($bar($owner) || $bar($guest)) {
            throw new RuntimeException('the bar of a server moment shows before the moment');
        }
        StartAnnouncements::started($announcement, $server);
        // An account without access got the notice with the server's name in it: it went to everyone on the panel.
        if ($items($player) !== 0 || $bar($player)) {
            throw new RuntimeException('an account without access to the server got the announcement: bell '.$items($player).' bar '.json_encode($bar($player)));
        }
        if ($items($owner) !== 1 || $items($guest) !== 1 || ! $bar($owner) || ! $bar($guest)) {
            throw new RuntimeException('the owner or a subuser missed it: owner '.$items($owner).' subuser '.$items($guest).' bars '.json_encode([$bar($owner), $bar($guest)]));
        }
        if ($announcement->refresh()->state() === 'ended' || $announcement->weekly_until?->getTimestamp() !== $announcement->weekly_from?->getTimestamp() + 1800) {
            throw new RuntimeException('the bar does not stay for its 30 minutes: '.json_encode($announcement->only(['weekly_from', 'weekly_until', 'ends_at'])));
        }
        // Its time is up: the bar is gone, the announcement waits for the next moment.
        $announcement->forceFill(['weekly_from' => now()->subHour(), 'weekly_until' => now()->subMinutes(30)])->saveQuietly();
        if ($bar($owner) || $announcement->refresh()->state() !== 'live') {
            throw new RuntimeException('the bar stayed after its time, or the announcement ended with it');
        }
    } finally {
        $announcement->delete();
        DB::table('subusers')->where('server_id', $server->id)->where('user_id', $guest->id)->delete();
    }
});
step('announcements on a server moment: a stop goes out when the server stops, a crash only when nobody asked for the stop', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $make = fn (string $event) => Announcement::query()->create([
        'title' => 'Smoke '.$event, 'send_on' => StartTrigger::START, 'start_event' => $event, 'start_servers' => [$server->id],
        'in_bell' => true, 'push' => false, 'in_game' => false, 'created_by' => $admin->id,
    ]);
    $stop = $make('stop');
    $crash = $make('crash');
    $items = fn (Announcement $announcement) => $admin->notifications()->where('data->viewData->simplify_announcement', $announcement->id)->count();
    $look = function (ContainerStatus $status, int $uptime = 0) use ($stop, $crash, $server) {
        cache()->put("servers.$server->uuid.status", $status, 60);
        cache()->put("servers.$server->uuid.resources", $uptime ? ['uptime' => $uptime * 1000] : [], 60);
        foreach ([$stop, $crash] as $announcement) {
            cache()->forget('simplify-announcements.start.'.$announcement->id.'.'.intdiv(time(), 60));
        }
        Artisan::call('simplify:announcements');
    };
    // The stop the scheduler saw a while ago: Wings has had its minute to say who asked for it.
    $waited = function () use ($crash, $server) {
        $pending = $crash->refresh()->start_pending;
        if (! is_array($pending) || ! isset($pending[$server->id])) {
            throw new RuntimeException('a stop was not kept to be looked at: '.json_encode($pending));
        }
        $pending[$server->id] = time() - StartTrigger::CRASH_WAIT - 1;
        $crash->forceFill(['start_pending' => $pending])->saveQuietly();
    };
    // What earlier steps did to this server is not part of this one.
    DB::table('activity_logs')->where('timestamp', '>=', now()->subMinutes(20))->where(fn ($q) => $q->where('event', 'like', 'server:power.%')->orWhere('event', 'server:console.command'))->update(['timestamp' => now()->subHour()]);
    try {
        $look(ContainerStatus::Running, 3600);
        if ($items($stop) !== 0 || $items($crash) !== 0) {
            throw new RuntimeException('a running server counted as a stop or a crash');
        }
        // Nobody pressed Stop: a stop right away, a crash after the wait.
        $look(ContainerStatus::Offline);
        if ($items($stop) !== 1 || $items($crash) !== 0) {
            throw new RuntimeException('a stop did not go out once, or a crash went out before the wait: stop '.$items($stop).' crash '.$items($crash));
        }
        $waited();
        $look(ContainerStatus::Offline);
        if ($items($crash) !== 1 || $items($stop) !== 1 || $crash->refresh()->start_pending !== null) {
            throw new RuntimeException('a stop nobody asked for is no crash: crash '.$items($crash).' stop '.$items($stop));
        }
        // Stopped from the panel: a stop, no crash.
        $look(ContainerStatus::Running, 30);
        $look(ContainerStatus::Offline);
        DB::table('activity_logs')->insert(['event' => 'server:power.stop', 'ip' => '127.0.0.1', 'actor_type' => $admin->getMorphClass(), 'actor_id' => $admin->id, 'properties' => '{}', 'timestamp' => now()]);
        DB::table('activity_log_subjects')->insert(['activity_log_id' => DB::getPdo()->lastInsertId(), 'subject_type' => $server->getMorphClass(), 'subject_id' => $server->id]);
        $waited();
        $look(ContainerStatus::Offline);
        if ($items($crash) !== 1) {
            throw new RuntimeException('a stop from the panel went out as a crash');
        }
        // Testlab 22-11: started again and crashed within ten minutes of that Stop. The Stop was for the earlier run.
        DB::table('activity_logs')->where('event', 'server:power.stop')->where('ip', '127.0.0.1')->where('actor_id', $admin->id)->update(['timestamp' => now()->subMinutes(5)]);
        AnnouncementBell::forget($crash->id);
        $look(ContainerStatus::Running, 100);
        $look(ContainerStatus::Offline);
        $waited();
        $look(ContainerStatus::Offline);
        if ($items($crash) !== 1) {
            throw new RuntimeException('a crash within ten minutes of a Stop from the panel was not told');
        }
    } finally {
        cache()->forget("servers.$server->uuid.status");
        cache()->forget("servers.$server->uuid.resources");
        DB::table('activity_logs')->where('event', 'server:power.stop')->where('ip', '127.0.0.1')->where('actor_id', $admin->id)->delete();
        $stop->delete();
        $crash->delete();
    }
});
step('announcements: the update keeps what each announcement did, and a server start now reaches the people of that server (V65)', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $old = fn (array $fields) => tap(Announcement::query()->create(['in_bell' => true, 'created_by' => $admin->id, ...$fields]), fn (Announcement $made) => DB::table('simplify_core_announcements')->where('id', $made->id)->update(['bar' => true, 'stay' => null, 'stay_minutes' => 180, 'in_game_target' => null, 'weekly_times' => null]));
    $timed = $old(['title' => 'Smoke old timed', 'ends_at' => now()->addDay()]);
    $open = $old(['title' => 'Smoke old open']);
    $weekly = $old(['title' => 'Smoke old weekly', 'send_on' => Weekly::SEND_ON, 'weekly_days' => [1], 'weekly_at' => '19:30', 'weekly_zone' => 'UTC', 'weekly_hours' => 6]);
    $start = $old(['title' => 'Smoke old start', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id], 'start_daily' => true]);
    $forAdmins = $old(['title' => 'Smoke old start for admins', 'send_on' => StartTrigger::START, 'start_servers' => [$server->id], 'audience' => 'admins']);
    $row = fn (Announcement $made) => (array) DB::table('simplify_core_announcements')->where('id', $made->id)->first(['bar', 'stay', 'stay_minutes', 'in_game_target', 'weekly_times', 'audience', 'start_daily']);
    try {
        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_11_22_000002_add_open_model_to_simplify_core_announcements.php';
        $migration->up();
        $got = array_map($row, ['timed' => $timed, 'open' => $open, 'weekly' => $weekly, 'start' => $start, 'admins' => $forAdmins]);
        $ok = (int) $got['timed']['bar'] === 1 && $got['timed']['stay'] === 'until' && $got['timed']['in_game_target'] === 'servers'
            && (int) $got['open']['bar'] === 1 && $got['open']['stay'] === 'ended'
            && (int) $got['weekly']['bar'] === 1 && $got['weekly']['stay'] === 'for' && (int) $got['weekly']['stay_minutes'] === 360 && json_decode((string) $got['weekly']['weekly_times'], true) === ['19:30']
            && (int) $got['start']['bar'] === 0 && $got['start']['in_game_target'] === 'started' && $got['start']['audience'] === Rules::SERVER_AUDIENCE && (int) $got['start']['start_daily'] === 1
            && $got['admins']['audience'] === 'admins';
        if (! $ok) {
            throw new RuntimeException('old announcements were not carried over: '.json_encode($got));
        }
        // A second run changes nothing, also not what an admin chose since.
        DB::table('simplify_core_announcements')->where('id', $start->id)->update(['audience' => 'everyone', 'bar' => true]);
        $migration->up();
        if ($row($start)['audience'] !== 'everyone' || (int) $row($start)['bar'] !== 1) {
            throw new RuntimeException('running the migration again changed an announcement an admin had edited');
        }
    } finally {
        Announcement::query()->whereKey([$timed->id, $open->id, $weekly->id, $start->id, $forAdmins->id])->delete();
    }
});
step('test announcements: the check sends nothing, says a timed bell item came on time, and the tests make real announcements', function () use ($server) {
    $admin = User::query()->whereHas('roles')->firstOrFail();
    $timed = Announcement::create(['title' => 'Smoke diagnose', 'in_bell' => true, 'starts_at' => now()->subSeconds(20)]);
    Artisan::call('simplify:announcements');
    $count = Announcement::query()->count();
    $bell = DB::table('notifications')->count();
    $report = Diagnose::run($admin, 'Europe/Berlin');
    if (Announcement::query()->count() !== $count || DB::table('notifications')->count() !== $bell) {
        throw new RuntimeException('the check changed something');
    }
    $line = collect($report['checks'])->firstWhere('title', '"Smoke diagnose" (at a time)');
    if (! $line || ! str_contains($line['detail'], 'arrived') || ! str_contains($report['log'], 'on time')) {
        throw new RuntimeException('the check did not show when the bell item arrived: '.json_encode($line).' '.$report['log']);
    }
    if (! str_contains($report['log'], 'trace (last scheduler runs') || ! str_contains($report['log'], 'run bell=')) {
        throw new RuntimeException('the log has no scheduler runs: '.$report['log']);
    }
    if (Artisan::call('simplify:announcements', ['--diagnose' => true]) !== 0 || ! str_contains(Artisan::output(), 'Smoke diagnose')) {
        throw new RuntimeException('simplify:announcements --diagnose failed');
    }
    Diagnose::scheduleTest($admin, null);
    Diagnose::startTest($admin, (int) $server->id);
    $tests = Announcement::query()->where('title', Diagnose::TEST_TITLE)->get();
    if ($tests->count() !== 2 || $tests->where('send_on', StartTrigger::START)->first()?->start_servers !== [(int) $server->id] || $tests->where('send_on', StartTrigger::TIME)->first()?->starts_at?->isFuture() !== true) {
        throw new RuntimeException('the tests did not make a timed and a start announcement');
    }
    Announcement::query()->whereKey([...$tests->pluck('id'), $timed->id])->delete();
});
step('notifications: mark read, mark as unread, Clear read and ✕ move them to Archived and back', function () {
    $player = User::where('email', 'smoke-player@example.com')->firstOrFail();
    $player->notifications()->delete();
    Preferences::set($player, 'notifications.archive', []);
    foreach (['Smoke backup done', 'Smoke install done', 'Smoke subuser added'] as $title) {
        $player->notifyNow(Notification::make()->title($title)->toDatabase());
    }
    $keys = fn (array $page) => array_column($page['items'], 'title', 'key');
    $find = fn (string $title) => (string) $player->notifications()->where('data->title', $title)->value('id');
    [$backup, $install, $subuser] = [$find('Smoke backup done'), $find('Smoke install done'), $find('Smoke subuser added')];
    OverviewBell::mark($player, [$backup], true);
    if ($player->unreadNotifications()->count() !== 2) {
        throw new RuntimeException('Mark read did not mark one notification read');
    }
    OverviewBell::mark($player, [$backup], false);
    OverviewBell::mark($player, [$backup], true);
    OverviewBell::archiveNotifications($player);
    $page = OverviewBell::page($player);
    if (isset($keys($page)[$backup]) || count($page['items']) !== 2 || ! $page['archived'] || ! isset($keys(OverviewBell::page($player, 1, true))[$backup])) {
        throw new RuntimeException('Clear read did not move the read notification to Archived');
    }
    OverviewBell::archiveNotifications($player, [$install]);
    $archived = $keys(OverviewBell::page($player, 1, true));
    if (! isset($archived[$install]) || $player->unreadNotifications()->count() !== 1 || isset($keys(OverviewBell::page($player))[$install])) {
        throw new RuntimeException('✕ did not move one notification to Archived, read');
    }
    OverviewBell::mark($player, [$install, $backup], false);
    $page = OverviewBell::page($player);
    if (count($page['items']) !== 3 || OverviewBell::page($player, 1, true)['items'] !== [] || ! isset($keys($page)[$subuser])) {
        throw new RuntimeException('Mark as unread did not bring notifications back from Archived');
    }
    $player->notifications()->delete();
    Preferences::set($player, 'notifications.archive', []);
});
step('notifications: an announcement pinned to everyone\'s notifications stays on top, also after Clear read', function () {
    $player = User::where('email', 'smoke-player@example.com')->firstOrFail();
    $player->notifications()->delete();
    $pinned = Announcement::create(['title' => 'Smoke pinned in the bell', 'in_bell' => true, 'bell_pinned' => true]);
    try {
        Artisan::call('simplify:announcements');
        $player->notifyNow(Notification::make()->title('Smoke ordinary notification')->toDatabase());
        $page = OverviewBell::page($player);
        if (array_column($page['pinned'], 'title') !== ['Smoke pinned in the bell'] || in_array('Smoke pinned in the bell', array_column($page['items'], 'title'), true)) {
            throw new RuntimeException('the pinned announcement is not on top of the bell');
        }
        OverviewBell::mark($player, [], true);
        OverviewBell::archiveNotifications($player);
        $page = OverviewBell::page($player);
        if (count($page['pinned']) !== 1 || $page['items'] !== [] || $page['pinned'][0]['unread']) {
            throw new RuntimeException('Clear read moved the pinned announcement away');
        }
        $pinned->update(['bell_pinned' => false]);
        if (OverviewBell::page($player)['pinned'] !== []) {
            throw new RuntimeException('an unpinned announcement stays on top');
        }
    } finally {
        $pinned->delete();
        $player->notifications()->delete();
        Preferences::set($player, 'notifications.archive', []);
    }
});
step('embed: the server owner opens Website, and the settings page shows the code for a website', function () use ($admin, $server) {
    $url = EmbedWebsite::getUrl(panel: 'server', tenant: $server);
    expectOk(visit($admin, $url), $url);
    $url = EmbedSettings::getUrl(['part' => 'code'], panel: 'admin');
    $response = visit($admin, $url);
    expectOk($response, $url);
    if (! str_contains($response->getContent(), 'simplify/embed.js')) {
        throw new RuntimeException('the code for a website is missing');
    }
});
step('embed: the public list shows only servers put on the website, without private details', function () use ($server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    EmbedServers::replace([]);
    $empty = $guest->get('/simplify/embed/servers.json');
    expectOk($empty, 'servers.json');
    if ($empty->headers->get('Access-Control-Allow-Origin') !== '*' || $empty->json('servers') !== []) {
        throw new RuntimeException('the empty list is wrong: '.$empty->getContent());
    }
    EmbedServers::setVisible($server, true);
    try {
        $servers = $guest->get('/simplify/embed/servers.json')->json('servers');
        if (count($servers) !== 1 || $servers[0]['name'] !== $server->name || array_key_exists('uuid', $servers[0]) || array_key_exists('node', $servers[0])) {
            throw new RuntimeException('unexpected list: '.json_encode($servers));
        }
        expectOk($guest->get('/simplify/embed.js'), 'embed.js');
        $page = $guest->get('/simplify/embed?page=1&style=dark&server=abc');
        expectOk($page, 'embed page');
        if (! str_contains($page->getContent(), 'data-server="abc"')) {
            throw new RuntimeException('the option did not reach the script');
        }
        // The list carries the panel's own name from Simplify's settings; it said Pelican (K-B91).
        $old = PanelSettings::get('brand_name');
        PanelSettings::save(['brand_name' => 'Smoke Hosting']);
        try {
            $name = $guest->get('/simplify/embed/servers.json')->json('name');
            if ($name !== 'Smoke Hosting' || ! str_contains($guest->get('/simplify/embed?page=1')->getContent(), 'Smoke Hosting')) {
                throw new RuntimeException('the list on a website names the panel '.json_encode($name).', not Smoke Hosting');
            }
        } finally {
            PanelSettings::save(['brand_name' => $old]);
        }
    } finally {
        EmbedServers::replace([]);
    }
});
step('embed: an add-on dresses the status page (head and body), only the page itself, and the page then follows the device', function ($app) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $plain = $guest->get('/simplify/embed?page=1')->getContent();
    $app->tag([StatusThemeAddon::class], AddonRegistry::TAG);
    $app->forgetInstance(AddonRegistry::class);
    StatusThemeAddon::$on = true;
    $old = EmbedOptions::all();
    EmbedOptions::save([...$old, 'page_style' => 'dark', 'page_accent' => '#ff0000']);
    try {
        $html = $guest->get('/simplify/embed?page=1')->getContent();
        $head = strpos($html, '<style data-smoke-theme>');
        $body = strpos($html, '<script data-smoke-theme');
        if ($head === false || $head > strpos($html, '</head>') || $body === false || $body < strpos($html, '<body>') || $body > strpos($html, '</body>')) {
            throw new RuntimeException('the add-on\'s head and body are not on the status page in their places');
        }
        // Themes gives light and dark colours: a fixed theme or accent of the page would take only one half.
        if (str_contains($html, 'data-style="dark"') || str_contains($html, 'data-accent=')) {
            throw new RuntimeException('with an add-on\'s head the page still fixes its own theme or accent');
        }
        // The address may still ask for one.
        if (! str_contains($guest->get('/simplify/embed?page=1&style=light')->getContent(), 'data-style="light"')) {
            throw new RuntimeException('the address could not ask for a theme');
        }
        // The list inside another website stays the website's own.
        if (str_contains($guest->get('/simplify/embed?server=abc')->getContent(), 'data-smoke-theme')) {
            throw new RuntimeException('the add-on\'s part reached the list inside another website');
        }
        if (str_contains($plain, 'data-smoke-theme')) {
            throw new RuntimeException('the page had the add-on\'s part before the add-on was there');
        }
    } finally {
        StatusThemeAddon::$on = false;
        EmbedOptions::save($old);
    }
});
step('embed: the Website page of a server saves what the website shows, only on Save', function () use ($admin, $server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    auth()->setUser($admin);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    Filament\Facades\Filament::setTenant($server);
    EmbedServers::replace([]);
    try {
        expectOk(visit($admin, EmbedWebsite::getUrl(panel: 'server', tenant: $server)), 'Website page');
        $page = Livewire\Livewire::actingAs($admin)->test(EmbedWebsite::class)->set('data.visible', true);
        if (EmbedServers::visible($server)) {
            throw new RuntimeException('the switch saved before Save');
        }
        noErrors($page->set('data.description', "Build together\nwith quests")->set('data.download', 'https://modrinth.com/modpack/smoke/version/abc')
            ->set('data.address2', 'bedrock.example.com:19132')->set('data.position', 2)->set('data.banner', 'scene:bg-harbor.jpg')->call('save'));
        $entry = $guest->get('/simplify/embed/servers.json')->json('servers.0');
        if (! EmbedServers::visible($server) || ($entry['description'] ?? null) !== 'Build together with quests' || ($entry['download'] ?? null) !== 'https://modrinth.com/modpack/smoke/version/abc'
            || ($entry['address2'] ?? null) !== 'bedrock.example.com:19132' || ($entry['position'] ?? null) !== 2 || EmbedDetails::for($server)['banner'] !== 'scene:bg-harbor.jpg'
            // Only https links are published: on a test panel without https the image is left out.
            || (str_starts_with(url('/'), 'https://') ? ! str_contains((string) ($entry['banner'] ?? ''), 'bg-harbor') : ($entry['banner'] ?? null) !== null)) {
            throw new RuntimeException('unexpected entry: '.json_encode($entry));
        }
        Livewire\Livewire::actingAs($admin)->test(EmbedWebsite::class)->set('data.address2', '192.168.1.5:19132')->call('save')->assertHasErrors(['data.address2']);
        Livewire\Livewire::actingAs($admin)->test(EmbedWebsite::class)->set('data.download', 'http://example.com/a.zip')->call('save')->assertHasErrors(['data.download']);
        if ($guest->get('/simplify/embed/banners/'.str_repeat('a', 40).'.png')->getStatusCode() !== 404) {
            throw new RuntimeException('an unknown banner did not answer 404');
        }
    } finally {
        EmbedDetails::save($server, []);
        EmbedServers::replace([]);
    }
});
step('embed: Settings › Website saves the order, uptime, online first and the status address, which shows only the list', function () use ($admin, $server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    if (! array_key_exists('simplify:embed-uptime', Artisan::all())) {
        throw new RuntimeException('the uptime command is not registered');
    }
    $before = EmbedOptions::all();
    EmbedServers::replace([]);
    // This step is the panel without Cloudflare. A panel updated from PelicanSimplify 0.7.0 has its token taken over
    // (checks.yml, from070): put it aside, so Save asks Cloudflare nothing and the steps by hand show (K-B160).
    $token = DB::table(SubdomainSettings::TABLE)->where('key', 'token')->value('value');
    DB::table(SubdomainSettings::TABLE)->where('key', 'token')->delete();
    SubdomainSettings::flush();
    try {
        Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
        // Six pages, each with its own Save (V72): a page never touches what another one holds.
        EmbedOptions::save([...EmbedOptions::all(), 'page_title' => 'Kept title', 'corners' => 'square']);
        $page = Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'servers'])->test(EmbedSettings::class)->set('data.servers', [(int) $server->id])->set('data.options.online_first', true);
        if (EmbedServers::visible($server)) {
            throw new RuntimeException('the list saved before Save');
        }
        noErrors($page->call('save'));
        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'style'])->test(EmbedSettings::class)->set('data.options.style', 'light')->call('save'));
        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'status'])->test(EmbedSettings::class)->set('data.options.status_host', 'Status.Smoke.test')->call('save'));
        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'alerts'])->test(EmbedSettings::class)->call('save'));
        if (EmbedOptions::all()['page_title'] !== 'Kept title' || EmbedOptions::all()['corners'] !== 'square') {
            throw new RuntimeException('a page saved over the settings of another one: '.json_encode(EmbedOptions::all()));
        }
        $options = EmbedOptions::all();
        if (! EmbedServers::visible($server) || EmbedDetails::for($server)['position'] !== 1 || ! $options['online_first'] || $options['status_host'] !== 'status.smoke.test') {
            throw new RuntimeException('not saved: '.json_encode([EmbedDetails::for($server), $options]));
        }
        // How to set it up, filled in with the real addresses (Khion 26-11: the record alone was not enough).
        $settings = visit($admin, EmbedSettings::getUrl(['part' => 'status'], panel: 'admin'))->getContent();
        // Without Cloudflare: the offer to set it up, the address that always works and the steps by hand.
        foreach (['Simplify can set this all up for you', 'Connect Cloudflare under Settings › Website › Domains', 'Open Domains', url('/status'), 'Set it up by hand', 'server_name '.StatusAddress::panelHost().' status.smoke.test;', '-d status.smoke.test', '<code>*.smoke.test</code>', 'ServerAlias status.smoke.test'] as $text) {
            if (! str_contains($settings, e($text)) && ! str_contains($settings, $text)) {
                throw new RuntimeException('the steps for the status address miss '.$text);
            }
        }
        // An answer that is not remembered goes over the internet: the page shows first and asks after it (Jeroen 29-11).
        if (str_contains($settings, 'wire:init="checkStatus"')) {
            throw new RuntimeException('the status address waits although the save remembered its state');
        }
        StatusAddress::forget('status.smoke.test');
        $settings = visit($admin, EmbedSettings::getUrl(['part' => 'status'], panel: 'admin'))->getContent();
        if (! str_contains($settings, 'wire:init="checkStatus"') || ! str_contains($settings, 'Checking the address') || StatusAddress::known('status.smoke.test')) {
            throw new RuntimeException('the settings page checked the status address before it showed');
        }
        $checked = Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'status'])->test(EmbedSettings::class)->call('checkStatus')->html();
        if (str_contains($checked, 'wire:init="checkStatus"') || str_contains($checked, 'Checking the address')) {
            throw new RuntimeException('the status address was not checked after the page showed');
        }
        // The panel's own address would show only the list there: refused.
        Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'status'])->test(EmbedSettings::class)->set('data.options.status_host', StatusAddress::panelHost() ?: 'localhost')
            ->call('save')->assertHasErrors(['data.options.status_host']);

        Uptime::record([(int) $server->id => true], time() - 120);
        Uptime::record([(int) $server->id => true], time());
        $summary = Uptime::summary([(int) $server->id], time())[(int) $server->id];
        if ($summary['online'] !== true || $summary['since'] === null || count($summary['days']) !== Uptime::DAYS || end($summary['days']) !== 100.0) {
            throw new RuntimeException('unexpected uptime: '.json_encode($summary));
        }
        $entry = $guest->get('/simplify/embed/servers.json')->json('servers.0');
        $list = $guest->get('/simplify/embed/servers.json')->json();
        if (! is_array($entry['uptime'] ?? null) || count($entry['uptime']['days']) !== Uptime::DAYS || ! array_key_exists('logo', $entry)
            || array_key_exists('logos', (array) ($list['options'] ?? [])) || array_key_exists('status_host', (array) ($list['options'] ?? []))) {
            throw new RuntimeException('unexpected list: '.json_encode($list));
        }

        $status = $guest->get('http://status.smoke.test/');
        expectOk($status, 'status address');
        if ($status->headers->get(StatusAddress::HEADER) !== '1' || ! str_contains($status->getContent(), 'simplify/embed.js') || ! str_contains($status->getContent(), '<h1>')) {
            throw new RuntimeException('the status address does not show the list as a page');
        }
        // HEAD as GET, without the body (K-B100): before, HEAD / answered 404 there.
        $head = $guest->call('HEAD', 'http://status.smoke.test/');
        if ($head->getStatusCode() !== 200 || $head->headers->get(StatusAddress::HEADER) !== '1') {
            throw new RuntimeException('HEAD / on the status address answers HTTP '.$head->getStatusCode());
        }
        // The long address of the page goes to the clean one there, keeping the other choices; on the panel it stays.
        $long = $guest->get('http://status.smoke.test/simplify/embed?page=1&style=dark');
        if ($long->getStatusCode() !== 301 || $long->headers->get('Location') !== 'http://status.smoke.test/?style=dark') {
            throw new RuntimeException('?page=1 on the status address answers HTTP '.$long->getStatusCode().' to '.$long->headers->get('Location'));
        }
        expectOk($guest->get('/simplify/embed?page=1'), 'the page on the panel\'s own address');
        // /status on the panel's own address: always on.
        $always = $guest->get('/status');
        expectOk($always, '/status on the panel');
        if ($always->headers->get(StatusAddress::HEADER) !== '1' || ! str_contains($always->getContent(), '<h1>')) {
            throw new RuntimeException('/status does not show the list as a page');
        }
        expectOk($guest->get('http://status.smoke.test/simplify/embed/servers.json'), 'list on the status address');

        // The status page's own look (Jeroen 26-11): title, intro, logo, theme, accent and cleaned own CSS, on the page only.
        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'status'])->test(EmbedSettings::class)
            ->set('data.options.page_title', 'Smoke <i>servers</i>')->set('data.options.page_intro', "Line one\nLine <b>two</b>")
            ->set('data.options.page_logo', 'none')->call('save'));
        $look = Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'style'])->test(EmbedSettings::class)->set('data.options.page_style', 'dark')->set('data.options.page_accent', '#e8590c')
            ->set('data.css_open', true)->set('data.options.page_css', '@import url(https://example.com/x.css); h1{letter-spacing:2px} .x{background:url(https://example.com/x.png)}');
        $look->call('save');
        noErrors($look);
        $saved = EmbedOptions::all();
        if ($saved['page_title'] !== 'Smoke servers' || $saved['page_intro'] !== "Line one\nLine two" || $saved['page_style'] !== 'dark'
            || $saved['page_css'] !== 'h1{letter-spacing:2px} .x{background:blocked()}' || $look->get('data.options.page_css') !== $saved['page_css']) {
            throw new RuntimeException('the page look was not saved as cleaned: '.json_encode(array_slice($saved, 10)));
        }
        foreach (['/status', 'http://status.smoke.test/'] as $address) {
            $styled = $guest->get($address);
            expectOk($styled, $address);
            $html = $styled->getContent();
            $policy = (string) $styled->headers->get('Content-Security-Policy');
            foreach (['<title>Smoke servers</title>', '<h1>Smoke servers</h1>', '<p class="page-intro">Line one'."\n".'Line two</p>', '<style>h1{letter-spacing:2px}', 'data-style="dark"', 'data-accent="#e8590c"'] as $text) {
                if (! str_contains($html, $text)) {
                    throw new RuntimeException("$address misses $text");
                }
            }
            if (str_contains($html, 'example.com') || str_contains($html, 'class="page-logo"') || ! str_contains($policy, "default-src 'none'") || str_contains($policy, 'unsafe-eval')) {
                throw new RuntimeException("$address loads from elsewhere or has the wrong policy: $policy");
            }
        }
        // The list on other websites keeps its Look: no own title, CSS or strict policy there.
        $framed = $guest->get('/simplify/embed');
        if (str_contains($framed->getContent(), 'letter-spacing') || str_contains($framed->getContent(), 'Smoke servers') || $framed->headers->get('Content-Security-Policy') !== 'frame-ancestors *') {
            throw new RuntimeException('the page look reached the list for other websites');
        }
        foreach (['/login', '/admin', '/simplify/brand/x.png'] as $path) {
            $code = $guest->get('http://status.smoke.test'.$path)->getStatusCode();
            if ($code !== 404) {
                throw new RuntimeException("the status address answers $path with HTTP $code, not 404");
            }
        }

        // Cloudflare: a new proxied CNAME to the panel, the same record again on a second save, never a record of someone else.
        $made = [];
        $send = function (string $method, string $path, ?array $body) use (&$made): array {
            if (str_starts_with($path, '/zones?')) {
                return ['success' => true, 'result' => [['id' => str_repeat('b', 32)]]];
            }
            if ($method === 'GET') {
                return ['success' => true, 'result' => array_values($made)];
            }
            $made['r1'] = $body + ['id' => 'r1'];

            return ['success' => true];
        };
        if (($problem = StatusAddress::connect('status.example.com', $send)) !== null || ($made['r1']['type'] ?? '') !== 'CNAME' || ($made['r1']['proxied'] ?? false) !== true
            || ($problem = StatusAddress::connect('status.example.com', $send)) !== null || count($made) !== 1) {
            throw new RuntimeException('the status record was not made: '.json_encode([$problem, $made]));
        }
        $made['r1']['comment'] = 'someone else';
        if (StatusAddress::connect('status.example.com', $send) === null) {
            throw new RuntimeException('a record of someone else was overwritten');
        }

        // Save with Cloudflare: record, check, an SSL rule for that address only when the certificate does not fit,
        // and on a new address everything Simplify made for the old one removed, nothing else.
        $zone = '/zones/'.str_repeat('c', 32);
        $cf = ['records' => [['id' => 'theirs', 'name' => 'other.example.com', 'comment' => 'someone else']], 'ruleset' => null, 'calls' => [], 'deny' => ''];
        $cloudflare = function (string $method, string $path, ?array $body) use (&$cf, $zone): array {
            $cf['calls'][] = $method.' '.strtok($path, '?');
            if ($cf['deny'] !== '' && str_contains($path, $cf['deny'])) {
                return ['success' => false, 'errors' => [['code' => 10000, 'message' => 'Authentication error']]];
            }
            if (str_starts_with($path, '/zones?')) {
                return ['success' => true, 'result' => [['id' => str_repeat('c', 32)]]];
            }
            if (str_starts_with($path, $zone.'/dns_records')) {
                // parse_str would turn name.exact into name_exact.
                $name = preg_match('/[?&]name\.exact=([^&]+)/', $path, $match) === 1 ? rawurldecode($match[1]) : '';
                $id = basename((string) parse_url($path, PHP_URL_PATH));

                return match ($method) {
                    'GET' => ['success' => true, 'result' => array_values(array_filter($cf['records'], fn ($r) => $r['name'] === $name))],
                    'POST' => ['success' => true, 'result' => $cf['records'][] = $body + ['id' => 'r'.count($cf['records'])]],
                    'PUT' => ['success' => true],
                    'DELETE' => (function () use (&$cf, $id) {
                        $cf['records'] = array_values(array_filter($cf['records'], fn ($r) => $r['id'] !== $id));

                        return ['success' => true];
                    })(),
                };
            }
            if (str_ends_with($path, '/entrypoint')) {
                if ($method === 'PUT') {
                    $cf['ruleset'] = ['id' => 'rs', 'rules' => array_map(fn ($r) => $r + ['id' => 'rule1'], $body['rules'])];
                }

                return $cf['ruleset'] === null ? ['success' => false, 'errors' => [['code' => 10003, 'message' => 'not found']]] : ['success' => true, 'result' => $cf['ruleset']];
            }
            if (str_contains($path, '/rulesets/rs/rules')) {
                if ($method === 'DELETE') {
                    $cf['ruleset']['rules'] = array_values(array_filter($cf['ruleset']['rules'], fn ($r) => ! str_ends_with($path, '/'.$r['id'])));
                } elseif ($method === 'POST') {
                    $cf['ruleset']['rules'][] = $body + ['id' => 'rule2'];
                }

                return ['success' => true];
            }

            return ['success' => false, 'errors' => [['code' => 1, 'message' => 'unexpected '.$path]]];
        };
        $answers = [];
        // By reference: each test below queues its answers.
        $probe = function (string $host) use (&$answers): array {
            return array_shift($answers) ?? ['status' => 200, 'header' => '1', 'location' => null];
        };
        $answers = [['status' => 526, 'header' => null, 'location' => null], ['status' => 200, 'header' => '1', 'location' => null]];
        $result = StatusAddress::apply('', 'status.example.com', $cloudflare, $probe);
        $rule = $cf['ruleset']['rules'][0] ?? [];
        if ($result['state'] !== 'live' || count($cf['records']) !== 2 || ($rule['ref'] ?? '') !== StatusAddress::RULE
            || ($rule['action_parameters']['ssl'] ?? '') !== 'full' || ($rule['expression'] ?? '') !== '(http.host eq "status.example.com")') {
            throw new RuntimeException('Save with Cloudflare did not set the address up: '.json_encode([$result, $cf]));
        }
        if (StatusAddress::state('status.example.com')['state'] !== 'live') {
            throw new RuntimeException('the settings page does not show the state of the save');
        }
        // Saved again with the rule in place: the rule is changed, not added.
        $cf['calls'] = [];
        $answers = [['status' => 526, 'header' => null, 'location' => null]];
        StatusAddress::apply('status.example.com', 'status.example.com', $cloudflare, $probe);
        if (! in_array('PATCH '.$zone.'/rulesets/rs/rules/rule1', $cf['calls'], true) || count($cf['ruleset']['rules']) !== 1) {
            throw new RuntimeException('the SSL rule was not reused: '.json_encode($cf['calls']));
        }
        // A catch-all redirect is a problem with where it goes, not "works".
        $answers = [['status' => 301, 'header' => null, 'location' => 'https://example.com/']];
        $result = StatusAddress::apply('status.example.com', 'status.example.com', $cloudflare, $probe);
        if ($result['state'] !== 'redirect' || $result['to'] !== 'https://example.com/' || ! str_contains(StatusAddress::message($result, 'status.example.com'), 'https://example.com/')) {
            throw new RuntimeException('a redirect was not reported: '.json_encode($result));
        }
        // Moved: the old record and rule go, the record of someone else stays.
        StatusAddress::apply('status.example.com', 'live.example.com', $cloudflare, $probe);
        $names = array_column($cf['records'], 'name');
        sort($names);
        if ($names !== ['live.example.com', 'other.example.com'] || $cf['ruleset']['rules'] !== []) {
            throw new RuntimeException('the old address was not cleaned up: '.json_encode($cf));
        }
        // Without the permission for rules: the state names the permission to add.
        $cf['deny'] = '/rulesets';
        $answers = [['status' => 526, 'header' => null, 'location' => null]];
        $result = StatusAddress::apply('live.example.com', 'live.example.com', $cloudflare, $probe);
        if ($result['state'] !== 'permission' || $result['error'] !== StatusAddress::PERMISSION_RULES) {
            throw new RuntimeException('a missing permission was not reported: '.json_encode($result));
        }
        // K-B140: the message says what the rule is for, that it is not DNS or Zone Settings, and the way without it.
        $text = StatusAddress::message($result, 'live.example.com');
        if (! str_contains($text, StatusAddress::PERMISSION_RULES) || ! str_contains($text, 'Zone Settings') || ! str_contains($text, 'Full')) {
            throw new RuntimeException('the Config Rules permission message does not explain itself: '.$text);
        }
        if (str_contains(StatusAddress::message(['state' => 'permission', 'code' => 0, 'to' => '', 'error' => StatusAddress::PERMISSION_DNS]), 'Configuration Rule')) {
            throw new RuntimeException('the DNS permission message talks about the SSL rule');
        }
        // K-B158: under that message the steps in Cloudflare's token page (with its link) and the rule made by hand.
        $rules = StatusAddress::rulesSteps($result, 'live.example.com');
        if ($rules === null || count($rules['steps']) !== 3 || ! str_contains($rules['steps'][0], 'API Tokens')
            || ! str_contains($rules['steps'][1], StatusAddress::PERMISSION_RULES) || ! str_contains($rules['steps'][1], 'Search for permission groups')
            || ! str_contains($rules['manual'], 'live.example.com') || ! str_contains($rules['manual'], 'Configuration Rule')) {
            throw new RuntimeException('the Config Rules steps are missing or unclear: '.json_encode($rules));
        }
        if (StatusAddress::rulesSteps(['state' => 'permission', 'code' => 0, 'to' => '', 'error' => StatusAddress::PERMISSION_DNS], 'live.example.com') !== null) {
            throw new RuntimeException('the DNS permission shows the Config Rules steps');
        }
        // Read, not rendered: rendering a page view outside a request breaks Filament's components for later steps.
        $view = (string) file_get_contents(dirname(__DIR__, 2).'/resources/views/embed/status.blade.php');
        if (! str_contains($view, 'data-rules-steps') || ! str_contains($view, 'StatusAddress::TOKENS_URL') || ! str_contains($view, "\$rules['manual']")) {
            throw new RuntimeException('the settings page does not show the Config Rules steps with the link');
        }
        $cf['deny'] = '';
        // Removed: nothing of Simplify is left.
        if (StatusAddress::apply('live.example.com', '', $cloudflare, $probe)['state'] !== 'none' || array_column($cf['records'], 'name') !== ['other.example.com']) {
            throw new RuntimeException('removing the address left a record: '.json_encode($cf['records']));
        }
        StatusAddress::forget('status.example.com');
    } finally {
        if ($token !== null) {
            DB::table(SubdomainSettings::TABLE)->insert(['key' => 'token', 'value' => $token]);
            SubdomainSettings::flush();
        }
        EmbedOptions::save($before);
        StatusAddress::forget();
        DB::table(Uptime::TABLE)->where('server_id', $server->id)->delete();
        EmbedDetails::save($server, []);
        EmbedServers::replace([]);
    }
});
step('embed: an unreachable server opens an incident, alerts Discord, the bell and the feed, and closes when it is back', function () use ($admin, $server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $before = EmbedOptions::all();
    $id = (int) $server->id;
    $token = str_repeat('k', 40);
    $hook = 'https://discord.com/api/webhooks/123456789012345678/'.$token;
    $posts = [];
    Http::fake(['discord.com/*' => function ($request) use (&$posts) {
        $posts[] = ['method' => $request->method(), 'url' => $request->url(), 'data' => $request->data()];

        return Http::response(['id' => '998877665544332211'], 200);
    }]);
    DB::table(Uptime::TABLE)->where('server_id', $id)->delete();
    DB::table(Incidents::TABLE)->where('server_id', $id)->delete();
    try {
        Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
        // Settings: pinned, the webhook (kept encrypted, never shown again) and the minutes.
        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'servers'])->test(EmbedSettings::class)->set('data.servers', [$id])->set('data.options.pinned', [$id])->call('save'));
        $page = Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'alerts'])->test(EmbedSettings::class)->set('data.webhook', $hook)
            ->set('data.options.incident_after', 3)->set('data.options.banner_after', 0)->set('data.options.planned_stops', false);
        noErrors($page->call('save'));
        $raw = (string) DB::table(EmbedOptions::TABLE)->where('key', Incidents::WEBHOOK)->value('value');
        if (Incidents::webhook() !== $hook || str_contains($raw, $token) || $page->get('data.webhook') !== '' || EmbedOptions::all()['pinned'] !== [$id]) {
            throw new RuntimeException('the webhook or pin was not saved as it should be');
        }
        if (str_contains(visit($admin, EmbedSettings::getUrl(['part' => 'alerts'], panel: 'admin'))->getContent(), $token)) {
            throw new RuntimeException('the settings page shows the webhook\'s token');
        }
        Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'alerts'])->test(EmbedSettings::class)->set('data.webhook', 'https://evil.example/api/webhooks/123456/'.$token)
            ->call('save')->assertHasErrors(['data.webhook']);
        $page->call('testWebhook');
        if (count($posts) !== 1 || ! str_ends_with($posts[0]['url'], '?wait=true') || ($posts[0]['data']['allowed_mentions'] ?? null) !== ['parse' => []]) {
            throw new RuntimeException('the test did not reach the webhook as expected: '.json_encode($posts));
        }
        $posts = [];
        $bell = DB::table('notifications')->where('notifiable_id', $admin->id)->count();

        // Already off when Simplify began to watch it: no incident, nobody told (K-B109).
        $t = time();
        $servers = Server::query()->whereKey($id)->get();
        Uptime::record([$id => false], $t - 900);
        Uptime::record([$id => false], $t - 300);
        Incidents::follow([$id => false], $servers, $t - 300);
        if (DB::table(Incidents::TABLE)->where('server_id', $id)->exists() || $posts !== []) {
            throw new RuntimeException('a server that was already off when watched opened an incident');
        }
        DB::table(Uptime::TABLE)->where('server_id', $id)->delete();

        // Unreachable for 4 minutes: an incident opens where it went down, Discord and the bell are told once.
        Uptime::record([$id => true], $t - 240);
        Uptime::record([$id => false], $t - 180);
        Uptime::record([$id => false], $t);
        Incidents::follow([$id => false], $servers, $t);
        Incidents::follow([$id => false], $servers, $t);
        $rows = DB::table(Incidents::TABLE)->where('server_id', $id)->get();
        $incident = $rows->first();
        if ($rows->count() !== 1 || (int) $incident->started_at !== $t - 240 || $incident->ended_at !== null || (bool) $incident->planned || $incident->message !== '998877665544332211') {
            throw new RuntimeException('unexpected incident: '.json_encode($rows));
        }
        if (count($posts) !== 1 || $posts[0]['method'] !== 'POST' || ! str_contains((string) ($posts[0]['data']['embeds'][0]['title'] ?? ''), $server->name)) {
            throw new RuntimeException('Discord was not told once: '.json_encode($posts));
        }
        if (DB::table('notifications')->where('notifiable_id', $admin->id)->count() !== $bell + 1) {
            throw new RuntimeException('the bell did not get the incident');
        }
        // The public list: the incident and the pin, never the private options.
        $list = $guest->get('/simplify/embed/servers.json')->json();
        $public = $list['incidents'][0] ?? [];
        if (($public['server'] ?? null) !== $server->uuid_short || ! array_key_exists('ended', $public) || $public['ended'] !== null || array_key_exists('id', $public)
            || ($list['servers'][0]['pinned'] ?? false) !== true || ($list['options']['banner_after'] ?? null) !== 0
            || array_intersect(['pinned', 'bell', 'planned_stops'], array_keys((array) $list['options'])) !== []) {
            throw new RuntimeException('unexpected public list: '.json_encode($list));
        }
        $feed = $guest->get('/status/feed.xml');
        expectOk($feed, '/status/feed.xml');
        $xml = simplexml_load_string($feed->getContent());
        if (! str_contains((string) $feed->headers->get('Content-Type'), 'rss') || $xml === false || count($xml->channel->item) !== 1) {
            throw new RuntimeException('unexpected feed: '.$feed->getContent());
        }
        if (! str_contains($guest->get('/status')->getContent(), 'application/rss+xml')) {
            throw new RuntimeException('the status page does not name its feed');
        }

        // Back a minute later: closed where it came back, the same Discord message edited.
        Uptime::record([$id => true], $t + 60);
        Incidents::follow([$id => true], $servers, $t + 60);
        $incident = DB::table(Incidents::TABLE)->where('server_id', $id)->first();
        if ((int) $incident->ended_at !== $t || count($posts) !== 2 || $posts[1]['method'] !== 'PATCH' || ! str_ends_with($posts[1]['url'], '/messages/998877665544332211')) {
            throw new RuntimeException('the incident did not close as expected: '.json_encode([$incident, $posts]));
        }
        if (count(simplexml_load_string($guest->get('/status/feed.xml')->getContent())->channel->item) !== 2) {
            throw new RuntimeException('the feed does not say it is back');
        }
        // Down again soon after: the same incident opens again, no second one.
        Uptime::record([$id => false], $t + 120);
        Uptime::record([$id => false], $t + 240);
        Incidents::follow([$id => false], $servers, $t + 240);
        if (DB::table(Incidents::TABLE)->where('server_id', $id)->count() !== 1 || DB::table(Incidents::TABLE)->where('server_id', $id)->value('ended_at') !== null) {
            throw new RuntimeException('a crash loop opened a second incident');
        }

        // The admin's note and Planned mark, saved with Save, as plain text.
        $edit = Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'alerts'])->test(EmbedSettings::class)
            ->set('data.incidents.'.$incident->id.'.note', '<b>Out of memory</b>')->set('data.incidents.'.$incident->id.'.planned', true);
        noErrors($edit->call('save'));
        $incident = DB::table(Incidents::TABLE)->where('id', $incident->id)->first();
        if ($incident->note !== 'Out of memory' || ! (bool) $incident->planned) {
            throw new RuntimeException('the note was not saved as plain text: '.json_encode($incident));
        }

        // A Stop pressed in the panel just before: Planned, and nobody is told.
        DB::table(Incidents::TABLE)->where('server_id', $id)->delete();
        DB::table(Uptime::TABLE)->where('server_id', $id)->delete();
        EmbedOptions::save([...EmbedOptions::all(), 'planned_stops' => true]);
        $posts = [];
        $t = time() + 3600;
        DB::table('activity_logs')->insert(['event' => 'server:power.stop', 'ip' => '127.0.0.1', 'actor_type' => $admin->getMorphClass(), 'actor_id' => $admin->id, 'properties' => '{}', 'timestamp' => now()->addSeconds(3600 - 250)]);
        DB::table('activity_log_subjects')->insert(['activity_log_id' => DB::getPdo()->lastInsertId(), 'subject_type' => $server->getMorphClass(), 'subject_id' => $server->id]);
        Uptime::record([$id => true], $t - 240);
        Uptime::record([$id => false], $t - 180);
        Uptime::record([$id => false], $t);
        Incidents::follow([$id => false], $servers, $t);
        if (! (bool) DB::table(Incidents::TABLE)->where('server_id', $id)->value('planned') || $posts !== []) {
            throw new RuntimeException('a stop from the panel was not planned: '.json_encode($posts));
        }

        // The feed can be turned off; removing the webhook leaves nothing behind.
        EmbedOptions::save(array_replace_recursive(EmbedOptions::all(), ['share' => ['incidents' => ['feed' => false]]]));
        if ($guest->get('/status/feed.xml')->getStatusCode() !== 404) {
            throw new RuntimeException('the feed answers while it is off');
        }
        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'alerts'])->test(EmbedSettings::class)->set('data.remove_webhook', true)->call('save'));
        if (Incidents::webhook() !== '' || DB::table(EmbedOptions::TABLE)->where('key', Incidents::WEBHOOK)->exists()) {
            throw new RuntimeException('the webhook was not removed');
        }
    } finally {
        DB::table('activity_logs')->where('event', 'server:power.stop')->where('ip', '127.0.0.1')->where('timestamp', '>', now()->addMinutes(30))->delete();
        Incidents::saveWebhook('');
        EmbedOptions::save($before);
        DB::table(Incidents::TABLE)->where('server_id', $id)->delete();
        DB::table(Uptime::TABLE)->where('server_id', $id)->delete();
        EmbedDetails::save($server, []);
        EmbedServers::replace([]);
    }
});
step('embed: a node that does not answer is one incident and one alert for all its servers, and closes when it is back (K-B186)', function () use ($admin, $server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $before = EmbedOptions::all();
    $others = [];
    foreach (['Second <b>server</b>', 'Third server'] as $name) {
        $others[] = Server::factory()->create(['owner_id' => $admin->id, 'node_id' => $server->node_id, 'egg_id' => $server->egg_id, 'name' => $name]);
    }
    $all = [$server, ...$others];
    foreach ($all as $one) {
        $one->forceFill(['status' => null])->saveQuietly();
    }
    $ids = array_map(fn (Server $one) => (int) $one->id, $all);
    $node = $server->node;
    $nodeName = $node->name;
    $node->forceFill(['name' => 'Secret-Falcon-7', 'maintenance_mode' => false])->saveQuietly();
    $posts = [];
    $wings = 'up';
    $off = [];
    Http::fake(['discord.com/*' => function ($request) use (&$posts) {
        $posts[] = ['method' => $request->method(), 'data' => $request->data()];

        return Http::response(['id' => '998877665544332211'], 200);
    }, '*/api/servers' => function () use (&$wings, &$off, $all) {
        return $wings === 'up'
            ? Http::response(array_map(fn (Server $one) => ['configuration' => ['uuid' => $one->uuid], 'state' => in_array($one->id, $off, true) ? 'offline' : 'running'], $all), 200)
            : Http::response('', 502);
    }, '*' => Http::response('', 502)]);
    $clean = function () use ($ids) {
        DB::table(Uptime::TABLE)->whereIn('server_id', $ids)->delete();
        DB::table(Incidents::TABLE)->whereIn('server_id', $ids)->delete();
        DB::table(Incidents::TABLE)->whereNull('server_id')->delete();
        DB::table(EmbedOptions::TABLE)->where('key', 'node_looks')->delete();
    };
    // One look of the scheduler, a minute after the last: everything noted before moves a minute back.
    $minute = function (int $seconds = 60) use ($node) {
        foreach ([Uptime::TABLE => ['started_at', 'seen_at'], Incidents::TABLE => ['started_at', 'ended_at']] as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->whereNotNull($column)->decrement($column, $seconds);
            }
        }
        $looks = json_decode((string) DB::table(EmbedOptions::TABLE)->where('key', 'node_looks')->value('value'), true) ?: [];
        foreach ($looks as $id => $look) {
            foreach (['since', 'looked', 'away'] as $key) {
                $looks[$id][$key] = $look[$key] === null ? null : $look[$key] - $seconds;
            }
        }
        DB::table(EmbedOptions::TABLE)->where('key', 'node_looks')->update(['value' => json_encode($looks)]);
        cache()->forget('simplify.node-usage.'.$node->id);
        Artisan::call('simplify:embed-uptime');
    };
    $incidents = fn () => DB::table(Incidents::TABLE)->orderBy('id')->get();
    $clean();
    try {
        EmbedServers::replace($ids);
        EmbedOptions::save([...EmbedOptions::all(), 'incident_after' => 3, 'banner_after' => 0, 'pinned' => $ids, 'bell' => true, 'planned_stops' => true]);
        Incidents::saveWebhook('https://discord.com/api/webhooks/123456789012345678/'.str_repeat('k', 40));
        $bell = fn () => DB::table('notifications')->where('notifiable_id', $admin->id)->count();
        $told = $bell();
        $earlier = DB::table('notifications')->where('notifiable_id', $admin->id)->pluck('id')->all();

        // Away when Simplify first looks at it: when and why is unknown, so nobody is told (as K-B109).
        $wings = 'away';
        foreach (range(1, 6) as $i) {
            $minute();
        }
        if ($incidents()->isNotEmpty() || $posts !== []) {
            throw new RuntimeException('a node that was already away opened an incident: '.json_encode($incidents()));
        }
        $wings = 'up';
        $minute();
        $minute();

        // Two minutes without an answer: nothing yet.
        $wings = 'away';
        $minute();
        $minute();
        if ($incidents()->isNotEmpty() || $posts !== []) {
            throw new RuntimeException('a node that was away for a moment opened an incident');
        }
        // The third: one incident for the node, one message on Discord and one in the bell for its three servers.
        $minute();
        $minute();
        $rows = $incidents();
        if ($rows->count() !== 1 || (int) $rows[0]->node_id !== (int) $node->id || $rows[0]->server_id !== null || $rows[0]->ended_at !== null || abs(time() - 240 - (int) $rows[0]->started_at) > 5) {
            throw new RuntimeException('expected one incident for the node: '.json_encode($rows));
        }
        $said = json_encode($posts[0]['data'] ?? null, JSON_UNESCAPED_UNICODE);
        if (count($posts) !== 1 || $posts[0]['method'] !== 'POST' || ! str_contains($said, $server->name) || ! str_contains($said, 'Third server')) {
            throw new RuntimeException('Discord was not told once with the servers: '.json_encode($posts));
        }
        $note = (string) DB::table('notifications')->where('notifiable_id', $admin->id)->whereNotIn('id', $earlier)->value('data');
        if ($bell() !== $told + 1 || ! str_contains($note, 'Secret-Falcon-7') || ! str_contains($note, 'Third server')) {
            throw new RuntimeException('the bell does not name the node once: '.($bell() - $told).' '.$note);
        }
        // What anyone may read (the list, the status page, the feed) names the servers, and the node only on Discord (V75).
        $list = $guest->get('/simplify/embed/servers.json');
        $public = $list->json()['incidents'][0] ?? [];
        $feed = $guest->get('/status/feed.xml')->getContent();
        if (count($list->json()['incidents']) !== 1 || ($public['server'] ?? null) !== '' || count($public['servers'] ?? []) !== 3 || ! array_key_exists('node', $public) || $public['node'] !== null || array_key_exists('id', $public)
            || count(simplexml_load_string($feed)->channel->item) !== 1 || ! str_contains($feed, 'Third server')) {
            throw new RuntimeException('unexpected public incident: '.json_encode($public).' '.$feed);
        }
        if (str_contains($list->getContent().$guest->get('/simplify/embed/servers.json?page=1')->getContent().$feed, 'Falcon') || ! str_contains($said, 'Secret-Falcon-7')) {
            throw new RuntimeException('the name of the node is public, or not on Discord');
        }
        // The admin sees which node it was, as text.
        Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
        $page = visit($admin, EmbedSettings::getUrl(['part' => 'alerts'], panel: 'admin'))->getContent();
        if (! str_contains($page, 'Secret-Falcon-7') || str_contains($page, 'Second <b>server</b>')) {
            throw new RuntimeException('Settings does not name the node, or shows a name as markup');
        }

        // Back, with one server that does not start with it: the node's message turns green, nothing else yet.
        $wings = 'up';
        $off = [$ids[2]];
        $minute();
        $minute();
        $minute();
        $rows = $incidents();
        if ($rows->count() !== 1 || $rows[0]->ended_at === null || count($posts) !== 2 || $posts[1]['method'] !== 'PATCH' || $bell() !== $told + 2) {
            throw new RuntimeException('the incident of the node did not close with one message: '.json_encode([$rows, $posts]));
        }
        // Still off three minutes after its node came back: that server gets an incident of its own.
        $minute();
        $rows = $incidents();
        if ($rows->count() !== 2 || (int) $rows[1]->server_id !== $ids[2] || count($posts) !== 3) {
            throw new RuntimeException('a server that stayed off after its node came back has no incident: '.json_encode([$rows, $posts]));
        }
        $off = [];
        $minute();

        // In maintenance a node is not asked, so its silence tells nobody.
        $clean();
        $posts = [];
        $minute();
        $minute();
        $node->forceFill(['maintenance_mode' => true])->saveQuietly();
        $wings = 'away';
        foreach (range(1, 6) as $i) {
            $minute();
        }
        if ($incidents()->isNotEmpty() || $posts !== []) {
            throw new RuntimeException('a node in maintenance opened an incident');
        }
    } finally {
        $node->forceFill(['name' => $nodeName, 'maintenance_mode' => false])->saveQuietly();
        cache()->forget('simplify.node-usage.'.$node->id);
        Incidents::saveWebhook('');
        EmbedServers::replace([]);
        $clean();
        EmbedOptions::save($before);
        foreach ($others as $other) {
            DB::table('servers')->where('id', $other->id)->delete();
        }
    }
});
step('embed: Visibility decides per place what leaves the panel, and what is off is nowhere to be found (V75)', function () use ($admin, $server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $before = EmbedOptions::all();
    $id = (int) $server->id;
    $posts = [];
    $sent = [];
    Http::fake(['discord.com/*' => function ($request) use (&$posts) {
        $posts[] = ['method' => $request->method(), 'data' => json_encode($request->data())];

        return Http::response(['id' => '998877665544332211'], 200);
    }, '*' => Http::response('', 502)]);
    // An add-on of someone else with a detail and a place of its own.
    $addon = new class extends Addon
    {
        public static bool $on = false;

        public function id(): string
        {
            return 'smoke-share';
        }

        public function name(): string
        {
            return 'Smoke share';
        }

        public function shareItems(): array
        {
            return self::$on ? [['key' => 'season', 'label' => 'Season', 'places' => ['web', 'status']]] : [];
        }

        public function sharePlaces(): array
        {
            return self::$on ? [['key' => 'chat', 'label' => 'Smoke chat', 'items' => ['incidents', 'node']]] : [];
        }
    };
    app()->instance($addon::class, $addon);
    app()->tag([$addon::class], AddonRegistry::TAG);
    $addon::$on = true;
    app()->forgetInstance(AddonRegistry::class);
    $facts = ['players' => 7, 'max_players' => 70, 'software' => 'Secret-software', 'version' => 'secret-version', 'motd' => 'Secret-motd', 'address' => 'secret-join.example.com:25565',
        'icon' => 'https://cdn.example.com/secret-pack.png', 'modpack' => ['name' => 'Secret-pack', 'icon' => 'https://cdn.example.com/secret-pack.png', 'download' => 'https://cdn.example.com/secret-pack.zip']];
    Event::listen(ServerList::EVENT, function () use (&$addon, $facts) {
        return $addon::$on ? [...$facts, 'extra' => ['smoke-share:season' => 'Secret-season']] : [];
    });
    Event::listen(Incidents::EVENT, function (string $place, array $incident) use (&$sent) {
        $sent[] = [$place, $incident];
    });
    $list = function (string $query = '') use ($guest) {
        SafeCache::forget(ServerList::CACHE);
        SafeCache::forget(ServerList::INCIDENTS);

        return $guest->get('/simplify/embed/servers.json'.$query);
    };
    $clean = function () use ($id) {
        DB::table(Incidents::TABLE)->where('server_id', $id)->delete();
        DB::table(Uptime::TABLE)->where('server_id', $id)->delete();
    };
    try {
        $clean();
        $server->forceFill(['status' => null])->saveQuietly();
        EmbedServers::replace([$id]);
        EmbedDetails::save($server, ['description' => 'Secret-about', 'address2' => 'secret-second.example.com:19132', 'download' => 'https://cdn.example.com/secret-own.zip']);
        Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
        $share = fn () => Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'share'])->test(EmbedSettings::class);

        // The page: a box where a place can show a detail, none where it cannot, and the add-on's row and place unticked.
        $html = visit($admin, EmbedSettings::getUrl(['part' => 'share'], panel: 'admin'))->getContent();
        foreach (['players.web', 'players.status', 'node.discord', 'incidents.feed', 'smoke-share:season.web', 'node.smoke-share:chat'] as $box) {
            if (! str_contains($html, 'data-share="'.$box.'"')) {
                throw new RuntimeException("Visibility has no box $box");
            }
        }
        foreach (['players.feed', 'about.status', 'upcoming.discord', 'note.smoke-share:chat', 'smoke-share:season.discord'] as $box) {
            if (str_contains($html, 'data-share="'.$box.'"')) {
                throw new RuntimeException("Visibility offers $box, which that place cannot show");
            }
        }
        // Every page it touches says where the choice stands (V75), the server's own page to a root admin only.
        $address = e(EmbedSettings::getUrl(['part' => 'share'], panel: 'admin'));
        foreach (array_diff(EmbedSettings::PARTS, ['share']) as $part) {
            if (! preg_match('~class="ps-about">.*?href="'.preg_quote($address, '~').'"~s', visit($admin, EmbedSettings::getUrl(['part' => $part], panel: 'admin'))->getContent())) {
                throw new RuntimeException("Website › $part does not point to Visibility");
            }
        }
        $page = $share();
        if ($page->get('data.options.share')['smoke-share:season']['web'] !== false || $page->get('data.options.share')['players']['web'] !== true) {
            throw new RuntimeException('unexpected start of Visibility: '.json_encode($page->get('data.options.share')));
        }

        // Everything ticked for the website, nothing for the status page: only the website gets it, until Save nobody.
        $all = array_map(fn (array $places) => [...$places, 'web' => true, ...array_key_exists('status', $places) ? ['status' => false] : []], $page->get('data.options.share'));
        $page->set('data.options.share', $all);
        if (str_contains($list()->getContent(), 'Secret-season')) {
            throw new RuntimeException('Visibility worked before Save');
        }
        noErrors($page->call('save'));
        $web = $list()->getContent();
        foreach (['Secret-pack', 'Secret-about', 'secret-second', 'Secret-season'] as $text) {
            if (! str_contains($web, $text)) {
                throw new RuntimeException("the website does not get $text although it is ticked: $web");
            }
        }
        $status = $list('?page=1');
        if (preg_match('/secret/i', $status->getContent())) {
            throw new RuntimeException('the status page gets what is not ticked: '.$status->getContent());
        }
        // The other way round, and no field goes away.
        noErrors($share()->set('data.options.share', array_map(fn (array $places) => [...$places, 'web' => false, ...array_key_exists('status', $places) ? ['status' => true] : []], $all))->call('save'));
        $web = $list();
        if (preg_match('/secret/i', $web->getContent()) || ! str_contains($list('?page=1')->getContent(), 'Secret-pack')) {
            throw new RuntimeException('servers.json holds what is not ticked: '.$web->getContent());
        }
        $entry = $web->json('servers.0');
        if (($entry['name'] ?? null) !== $server->name || array_diff(['players', 'max_players', 'software', 'version', 'motd', 'address', 'address2', 'icon', 'uptime', 'modpack', 'description', 'banner', 'download', 'extra'], array_keys($entry)) !== []
            || $entry['players'] !== null || $entry['address'] !== null || $entry['uptime'] !== null || array_key_exists('plain', $entry) || array_key_exists('share', $web->json('options'))) {
            throw new RuntimeException('a field went away or is still filled: '.json_encode($entry));
        }

        // Incidents: Discord with the note, the add-on's place without it, and nothing where it is off.
        Incidents::saveWebhook('https://discord.com/api/webhooks/123456789012345678/'.str_repeat('k', 40));
        $servers = Server::query()->whereKey($id)->get();
        $down = function () use ($id, $servers, $clean) {
            $clean();
            Uptime::record([$id => true], time() - 300);
            Uptime::record([$id => false], time() - 240);
            Uptime::record([$id => false], time());
            Incidents::follow([$id => false], $servers, time());
        };
        EmbedOptions::save(array_replace_recursive(EmbedOptions::all(), ['planned_stops' => false, 'share' => ['incidents' => ['discord' => false, 'smoke-share:chat' => false]]]));
        $down();
        if (DB::table(Incidents::TABLE)->where('server_id', $id)->count() !== 1 || $posts !== [] || $sent !== []) {
            throw new RuntimeException('a place that is off was told: '.json_encode([$posts, $sent]));
        }
        EmbedOptions::save(array_replace_recursive(EmbedOptions::all(), ['share' => ['incidents' => ['discord' => true, 'smoke-share:chat' => true], 'note' => ['discord' => true]]]));
        $down();
        if (count($posts) !== 1 || count($sent) !== 1 || $sent[0][0] !== 'smoke-share:chat' || ! str_contains($sent[0][1]['title'], $server->name) || $sent[0][1]['ended'] !== null) {
            throw new RuntimeException('the ticked places were not told once: '.json_encode([$posts, $sent]));
        }
        $incident = (int) DB::table(Incidents::TABLE)->where('server_id', $id)->value('id');
        Incidents::edit([$incident => ['note' => 'Secret-note', 'planned' => false]]);
        if (count($posts) !== 2 || $posts[1]['method'] !== 'PATCH' || ! str_contains($posts[1]['data'], 'Secret-note') || count($sent) !== 1) {
            throw new RuntimeException('the note did not reach the message on Discord: '.json_encode([$posts, $sent]));
        }
        Incidents::edit([$incident => ['note' => 'Secret-note', 'planned' => false]]);
        if (count($posts) !== 2) {
            throw new RuntimeException('saving the same note told Discord again');
        }
        if (! str_contains($guest->get('/status/feed.xml')->getContent(), 'Secret-note')) {
            throw new RuntimeException('the feed misses the note although it is ticked');
        }
        EmbedOptions::save(array_replace_recursive(EmbedOptions::all(), ['share' => ['note' => ['feed' => false]]]));
        if (str_contains($guest->get('/status/feed.xml')->getContent(), 'Secret-note')) {
            throw new RuntimeException('the feed has the note although it is not ticked');
        }
    } finally {
        $addon::$on = false;
        app()->forgetInstance(AddonRegistry::class);
        Incidents::saveWebhook('');
        EmbedDetails::save($server, []);
        EmbedServers::replace([]);
        $clean();
        EmbedOptions::save($before);
        SafeCache::forget(ServerList::CACHE);
        SafeCache::forget(ServerList::INCIDENTS);
    }
});
step('embed: Settings › Website can turn off /status on the panel and let only root admins put servers on the website (VoiceCrack93 3-12)', function () use ($admin, $server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $customer = User::query()->where('email', 'smoke-customer@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['username' => 'smoke-customer', 'email' => 'smoke-customer@example.com']));
    $owner = $server->owner_id;
    $before = EmbedOptions::all();
    try {
        // Both on by default: nothing changes for a panel that never touched them.
        if (! $before['owners'] || ! $before['panel_status']) {
            throw new RuntimeException('a new switch is off by default: '.json_encode(['owners' => $before['owners'], 'panel_status' => $before['panel_status']]));
        }
        $server->forceFill(['owner_id' => $customer->id])->saveQuietly();
        $server->refresh();
        auth()->setUser($customer);
        if (! EmbedServers::canManage($server)) {
            throw new RuntimeException('the owner cannot choose while owners may');
        }
        expectOk(visit($customer, EmbedWebsite::getUrl(panel: 'server', tenant: $server)), 'Website page for the owner');
        EmbedOptions::save([...$before, 'status_host' => 'status.smoke.test']);
        StatusAddress::forget();
        expectOk($guest->get('/status/feed.xml'), 'the feed on the panel while /status is on');

        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'servers'])->test(EmbedSettings::class)->set('data.options.owners', false)->call('save'));
        noErrors(Livewire\Livewire::actingAs($admin)->withQueryParams(['part' => 'status'])->test(EmbedSettings::class)->set('data.options.panel_status', false)->call('save'));
        $saved = EmbedOptions::all();
        if ($saved['owners'] || $saved['panel_status']) {
            throw new RuntimeException('the switches were not saved off');
        }
        StatusAddress::forget();
        // Only root admins choose: the owner no longer has the page, a root admin still has it.
        auth()->setUser($customer);
        if (EmbedServers::canManage($server)) {
            throw new RuntimeException('the owner can still choose while only root admins may');
        }
        $code = visit($customer, EmbedWebsite::getUrl(panel: 'server', tenant: $server))->getStatusCode();
        if ($code !== 403 && $code !== 404) {
            throw new RuntimeException("the owner still opens the Website page: HTTP $code");
        }
        auth()->setUser($admin);
        if (! EmbedServers::canManage($server)) {
            throw new RuntimeException('a root admin cannot choose any more');
        }
        // /status on the panel is gone, with its feed and the long address; the address of its own keeps the page.
        foreach (['/status', '/status/feed.xml', '/simplify/embed?page=1'] as $path) {
            $code = $guest->get($path)->getStatusCode();
            if ($code !== 404) {
                throw new RuntimeException("$path on the panel answers HTTP $code while it is off");
            }
        }
        expectOk($guest->get('/simplify/embed'), 'the list for other websites while /status is off');
        expectOk($guest->get('/simplify/embed/servers.json'), 'servers.json while /status is off');
        $own = $guest->get('http://status.smoke.test/');
        expectOk($own, 'the status address while /status on the panel is off');
        if ($own->headers->get(StatusAddress::HEADER) !== '1') {
            throw new RuntimeException('the status address does not show the page while /status on the panel is off');
        }
        expectOk($guest->get('http://status.smoke.test/feed.xml'), 'the feed on the status address');
        if (StatusAddress::pageUrl() !== 'https://status.smoke.test/') {
            throw new RuntimeException('links still go to /status on the panel: '.StatusAddress::pageUrl());
        }
        $settings = visit($admin, EmbedSettings::getUrl(['part' => 'status'], panel: 'admin'))->getContent();
        if (str_contains($settings, e(url('/status'))) || str_contains($settings, e(url('/simplify/embed?page=1')))) {
            throw new RuntimeException('Settings › Website still offers /status on the panel');
        }
    } finally {
        EmbedOptions::save($before);
        StatusAddress::forget();
        $server->forceFill(['owner_id' => $owner])->saveQuietly();
        auth()->setUser($admin);
    }
});
step('embed: the status page speaks the visitor\'s language and shows the coming restart from Schedules', function () use ($admin, $server) {
    $guest = new class(app())
    {
        use MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $before = EmbedOptions::all();
    $schedule = null;
    // The page shows one coming restart per server, the soonest. A schedule the panel already has on this server (the
    // lab's demo data restarts at 04:01) would win between 01:01 and 04:01, so it waits during this step (K-B154).
    $paused = $server->schedules()->where('is_active', true)->pluck('id')->all();
    try {
        $server->schedules()->whereIn('id', $paused)->update(['is_active' => false]);
        EmbedServers::replace([(int) $server->id]);
        EmbedOptions::save($before);
        $schedule = $server->schedules()->create(['name' => 'Smoke nightly restart', 'cron_minute' => '0', 'cron_hour' => '4', 'cron_day_of_month' => '*',
            'cron_month' => '*', 'cron_day_of_week' => '*', 'is_active' => true, 'is_processing' => false, 'only_when_online' => false, 'next_run_at' => now()->addHours(3)]);
        $schedule->tasks()->create(['sequence_id' => 1, 'action' => 'power', 'payload' => 'restart', 'time_offset' => 0, 'continue_on_failure' => false]);
        SafeCache::forget(ServerList::UPCOMING);
        $list = $guest->get('/simplify/embed/servers.json', ['Accept-Language' => 'de-DE,de;q=0.9,en;q=0.5']);
        expectOk($list, 'servers.json in German');
        $data = $list->json();
        $next = $data['upcoming'][0] ?? [];
        if (($next['server'] ?? null) !== $server->uuid_short || ($next['action'] ?? null) !== 'restart' || abs(($next['at'] ?? 0) - now()->addHours(3)->getTimestamp()) > 5
            || array_diff(array_keys($next), ['server', 'name', 'action', 'at', 'when_online']) !== []) {
            throw new RuntimeException('the coming restart is not listed as expected: '.json_encode($data['upcoming'] ?? null));
        }
        if (($data['texts']['planned'] ?? null) !== 'Wartung' || ($data['texts']['upcoming'] ?? null) !== 'Demnächst · nächste 24 Stunden' || ! str_contains((string) $list->headers->get('Vary'), 'Accept-Language')) {
            throw new RuntimeException('the list does not speak the visitor\'s language: '.json_encode($data['texts'] ?? null));
        }
        $page = $guest->get('/status', ['Accept-Language' => 'nl']);
        expectOk($page, '/status in Dutch');
        if (! str_contains($page->getContent(), '<html lang="nl"') || ! str_contains($page->getContent(), 'Incidenten volgen') || ! str_contains($page->getContent(), 'data-simplify-copy')) {
            throw new RuntimeException('the status page does not speak Dutch or has no RSS panel');
        }
        $english = $guest->get('/simplify/embed/servers.json', ['Accept-Language' => 'xx'])->json();
        if (($english['texts']['planned'] ?? null) !== __('simplify::embed-list.planned', [], (string) config('app.locale', 'en'))) {
            throw new RuntimeException('an unknown language does not fall back to the panel\'s');
        }
        // A language picked under Settings › Website wins over the visitor's browser.
        EmbedOptions::save([...EmbedOptions::all(), 'page_language' => 'de']);
        if (($guest->get('/simplify/embed/servers.json', ['Accept-Language' => 'nl'])->json()['texts']['planned'] ?? null) !== 'Wartung'
            || ! str_contains($guest->get('/status', ['Accept-Language' => 'nl'])->getContent(), '<html lang="de"')) {
            throw new RuntimeException('the picked page language does not win over the browser');
        }
        // Settings shows an incident's time in the admin's own time zone, as the status page does in the visitor's.
        $zone = $admin->timezone;
        $at = CarbonImmutable::now('UTC')->subDay()->setTime(23, 1)->getTimestamp();
        DB::table(Incidents::TABLE)->insert(['server_id' => $server->id, 'started_at' => $at, 'ended_at' => $at + 600, 'planned' => true]);
        try {
            $admin->forceFill(['timezone' => 'Europe/Berlin'])->save();
            Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
            $html = visit($admin->fresh(), EmbedSettings::getUrl(['part' => 'alerts'], panel: 'admin'))->getContent();
            if (! str_contains($html, '00:01') || str_contains($html, '23:01')) {
                throw new RuntimeException('the incident time in Settings is not in the admin\'s time zone');
            }
        } finally {
            $admin->forceFill(['timezone' => $zone])->save();
            DB::table(Incidents::TABLE)->where('server_id', $server->id)->where('started_at', $at)->delete();
        }
        // Turned off: nothing about the schedules reaches the page.
        EmbedOptions::save(array_replace_recursive(EmbedOptions::all(), ['share' => ['upcoming' => ['web' => false]]]));
        if (($guest->get('/simplify/embed/servers.json')->json()['upcoming'] ?? null) !== []) {
            throw new RuntimeException('coming restarts show while turned off');
        }
    } finally {
        $schedule?->tasks()->delete();
        $schedule?->delete();
        $server->schedules()->whereIn('id', $paused)->update(['is_active' => true]);
        EmbedOptions::save($before);
        EmbedServers::replace([]);
        SafeCache::forget(ServerList::UPCOMING);
    }
});
// Cloudflare in memory for the subdomain steps: every call is kept, every write succeeds.
$records = [];
$calls = [];
Subdomains::$transport = function (string $method, string $path, ?array $body) use (&$records, &$calls): array {
    $calls[] = $method.' '.strtok($path, '?');
    if (str_starts_with($path, '/zones?')) {
        return ['success' => true, 'result' => [['id' => str_repeat('a', 32)]]];
    }
    if ($method === 'GET') {
        parse_str((string) parse_url($path, PHP_URL_QUERY), $query);

        return ['success' => true, 'result' => array_values(array_filter($records, fn ($r) => ($r['comment'] ?? '') === ($query['comment_exact'] ?? $r['comment'] ?? '')
            && $r['name'] === ($query['name_exact'] ?? $r['name']) && $r['zone'] === explode('/', $path)[2]))];
    }
    $id = $method === 'POST' ? 'r'.count($calls) : basename($path);
    if ($method === 'DELETE') {
        unset($records[$id]);
    } else {
        $records[$id] = $body + ['id' => $id, 'zone' => explode('/', $path)[2]];
    }

    return ['success' => true];
};
step('subdomains: until Cloudflare is set up, a root admin sees the steps and the way there, an owner nothing', function () use ($admin, $server) {
    SubdomainSettings::save(['domain' => 'example.com', 'target' => 'play.example.com', 'port_min' => 1, 'port_max' => 65535, 'zone_id' => '', 'token' => ''], true);
    SubdomainSettings::flush();
    if (Subdomains::ready()) {
        throw new RuntimeException('still ready without a token');
    }
    // The server panel first, as the other server steps do: in one process a page of another panel stays current.
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    $settings = AutomaticSubdomains::getUrl(panel: 'admin');
    $url = ServerSubdomain::getUrl(panel: 'server', tenant: $server);
    $page = visit($admin, $url);
    expectOk($page, $url);
    if (! str_contains($page->getContent(), 'Set up subdomains') || ! str_contains($page->getContent(), e($settings))) {
        throw new RuntimeException('the server page has no button to the settings');
    }
    $customer = User::query()->where('email', 'smoke-customer@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['username' => 'smoke-customer', 'email' => 'smoke-customer@example.com']));
    $owner = $server->owner_id;
    $server->forceFill(['owner_id' => $customer->id])->saveQuietly();
    try {
        $status = visit($customer, $url)->getStatusCode();
        if ($status !== 403) {
            throw new RuntimeException('the owner gets HTTP '.$status.' before Cloudflare is set up, not 403');
        }
    } finally {
        $server->forceFill(['owner_id' => $owner])->saveQuietly();
    }
    $page = visit($admin, $settings);
    expectOk($page, $settings);
    foreach (['https://dash.cloudflare.com/profile/api-tokens', 'Still missing: Cloudflare token, zone ID (press Test).'] as $text) {
        if (! str_contains($page->getContent(), $text)) {
            throw new RuntimeException('the settings page misses '.$text);
        }
    }
    // K-B36: the browser must not fill in the panel password as the Cloudflare token (that showed Changes made).
    if (! preg_match('/<input[^>]*type="password"[^>]*>/', $page->getContent(), $field) || ! str_contains($field[0], 'autocomplete="new-password"')) {
        throw new RuntimeException('the token field lets the browser fill in a saved password: '.($field[0] ?? 'no field'));
    }
});
step('subdomains: the settings and server pages open, and the token is stored encrypted', function () use ($admin, $server) {
    SubdomainSettings::save(['domain' => 'Example.com', 'target' => 'play.example.com', 'port_min' => 1, 'port_max' => 65535, 'zone_id' => str_repeat('a', 32), 'token' => 'smoke-token']);
    SubdomainSettings::flush();
    $stored = (string) DB::table(SubdomainSettings::TABLE)->where('key', 'token')->value('value');
    if (! Subdomains::ready() || SubdomainSettings::domain() !== 'example.com' || $stored === '' || str_contains($stored, 'smoke-token')) {
        throw new RuntimeException('settings not saved right: missing '.implode(', ', SubdomainSettings::missing()));
    }
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    foreach ([ServerSubdomain::getUrl(panel: 'server', tenant: $server), AutomaticSubdomains::getUrl(panel: 'admin')] as $url) {
        expectOk(visit($admin, $url), $url);
    }
});
step('subdomains: a subdomain reaches Cloudflare and shows on the server card', function () use ($admin, $server, &$calls) {
    auth()->setUser($admin);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('server'));
    Filament\Facades\Filament::setTenant($server);
    $calls = [];
    // Without a subdomain the field is empty, the suggestion only its placeholder: a removed subdomain showed the
    // server's name in the field after a reload (K-B105).
    $empty = Livewire\Livewire::actingAs($admin)->test(ServerSubdomain::class);
    if (Subdomain::of($server->uuid) === null && $empty->get('data.name') !== '') {
        throw new RuntimeException('a server without a subdomain shows a name in the field: '.json_encode($empty->get('data.name')));
    }
    noErrors(Livewire\Livewire::actingAs($admin)->test(ServerSubdomain::class)->set('data.name', 'smoke-oak')->call('save'));
    if (! in_array('POST /zones/'.str_repeat('a', 32).'/dns_records', $calls, true) || Subdomain::of($server->uuid)?->status !== Subdomain::ACTIVE) {
        throw new RuntimeException('not connected: '.json_encode($calls));
    }
    $badge = (string) (collect(Listing::for($admin))->firstWhere('uuid', $server->uuid)['badges'][0] ?? '');
    if (! str_starts_with($badge, 'smoke-oak.example.com')) {
        throw new RuntimeException('no address on the card: '.$badge);
    }
    // The server page shows only the subdomain as its address (K-B43): no game address with port next to it.
    $page = Listing::one($admin, $server->fresh(['allocation', 'egg']));
    if (! str_starts_with((string) $page['address'], 'smoke-oak.example.com') || preg_grep('/smoke-oak/', $page['badges']) !== []) {
        throw new RuntimeException('server page address: '.json_encode(['address' => $page['address'], 'badges' => $page['badges']]));
    }
    if (Artisan::call('simplify:subdomains') !== 0) {
        throw new RuntimeException('the sync command failed: '.Artisan::output());
    }
});
step('subdomains: another domain or zone makes the records again, and then takes the old ones away (K-B163)', function () use ($server, &$records) {
    $names = function () use (&$records): array {
        return array_values(array_unique(array_map(fn (array $r) => $r['zone'][0].' '.substr($r['name'], (int) strpos($r['name'], 'smoke-oak')), $records)));
    };
    $save = ['target' => 'play.example.com', 'port_min' => 1, 'port_max' => 65535];
    $records['manual'] = ['id' => 'manual', 'type' => 'CNAME', 'name' => 'by-hand.example.com', 'content' => 'x', 'comment' => '', 'zone' => str_repeat('a', 32)];
    foreach ([['new.example', 'a'], ['new.example', 'b'], ['last.example', 'c']] as [$domain, $zone]) {
        SubdomainSettings::save($save + ['domain' => $domain, 'zone_id' => str_repeat($zone, 32)]);
        if (Subdomains::address($server) !== null) {
            throw new RuntimeException("$domain shows as working before Cloudflare has it");
        }
        Subdomains::tick();
        $manual = $records['manual'] ?? throw new RuntimeException('a record made by hand was removed');
        unset($records['manual']);
        if ($names() !== ["$zone smoke-oak.$domain"] || ! str_starts_with((string) Subdomains::address($server), "smoke-oak.$domain")) {
            throw new RuntimeException("after $domain in zone $zone: ".json_encode([$names(), Subdomains::address($server)]));
        }
        $records['manual'] = $manual;
    }
    unset($records['manual']);
    if (SubdomainSettings::changed() || SubdomainSettings::oldZones() !== []) {
        throw new RuntimeException('the move is not finished');
    }
});
step('subdomains: forgetting a server removes its records', function () use ($server, &$records) {
    Subdomains::forget($server->uuid);
    if ($records !== [] || Subdomain::of($server->uuid) !== null) {
        throw new RuntimeException('records left: '.json_encode($records));
    }
});
step('subdomains: settings and subdomains from PelicanSimplify 0.6 and 0.7 are taken over', function () {
    Subdomain::query()->delete();
    DB::table(SubdomainSettings::TABLE)->delete();
    $disk = Storage::disk('local');
    $disk->put('simplify/subdomains.json', json_encode(['domain' => 'old.example', 'target' => 'play.old.example', 'port_min' => 25565, 'port_max' => 25600, 'zone_id' => str_repeat('b', 32), 'token' => encrypt('old-token')]));
    $disk->put('simplify/subdomains/dddddddd-0000-0000-0000-000000000004.json', json_encode(['name' => 'oak', 'status' => 'active', 'port' => 25566]));
    try {
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_29_000004_import_pelicansimplify_subdomains.php')->up();
        SubdomainSettings::flush();
        if (SubdomainSettings::domain() !== 'old.example' || SubdomainSettings::credentials()[0] !== 'old-token' || Subdomain::of('dddddddd-0000-0000-0000-000000000004')?->name !== 'oak') {
            throw new RuntimeException('not taken over');
        }
    } finally {
        $disk->deleteDirectory('simplify/subdomains');
        $disk->delete('simplify/subdomains.json');
        Subdomain::query()->delete();
        DB::table(SubdomainSettings::TABLE)->delete();
        SubdomainSettings::flush();
    }
});
step('after an update the compiled pages of the previous version are thrown away once (K-B57)', function () {
    $files = app('files');
    $view = dirname(__DIR__, 2).'/resources/views/pages/overview.blade.php';
    $compiled = app('blade.compiler')->getCompiledPath($view);
    $files->ensureDirectoryExists(dirname($compiled));
    // What a 1.5.x panel had compiled: an overview that asks for a view 2.0 no longer has.
    $files->put($compiled, "<?php echo \$__env->make('simplify::dashboard.host')->render(); ?>");
    $files->put(FreshViews::marker(), '1.5.5');
    FreshViews::boot(Assets::version());
    if ($files->exists($compiled) || ! str_starts_with(trim((string) $files->get(FreshViews::marker())), Assets::version().'+')) {
        throw new RuntimeException('the old compiled overview was kept');
    }
    app('blade.compiler')->compile($view);
    FreshViews::boot(Assets::version());
    if (! $files->exists($compiled)) {
        throw new RuntimeException('the current compiled overview was thrown away again');
    }
});
step('a component missing right after an update opens the page once more instead of a 500 (K-B63)', function (Application $app) {
    $handler = $app->make(ExceptionHandler::class);
    $missing = new ComponentNotFoundException('Unable to find component: [simplify-hosting-settings-form]');
    $page = $handler->render(Request::create('/admin/simplify-settings?tab=addons'), new ViewException('in a view', 0, 1, 'addon-list.blade.php', 1, $missing));
    if ($page->getStatusCode() !== 302 || ! str_ends_with((string) $page->headers->get('Location'), '?tab=addons&'.StaleCode::RETRIED.'=1')) {
        throw new RuntimeException('the page was not opened once more: '.$page->getStatusCode());
    }
    $again = $handler->render(Request::create('/admin/simplify-settings?'.StaleCode::RETRIED.'=1'), $missing);
    if ($again->getStatusCode() < 500) {
        throw new RuntimeException('the second try did not show the error, so it could loop: '.$again->getStatusCode());
    }
    $call = Request::create('/livewire/update', 'POST');
    $call->headers->set('X-Livewire', 'true');
    if ($handler->render($call, $missing)->getStatusCode() !== 419) {
        throw new RuntimeException('a Livewire call did not ask to load the page again');
    }
});
step('maintenance mode closes the panel pages for everyone but root admins and "bypass maintenance", and turns off by itself', function () use ($admin) {
    $player = User::where('email', 'smoke-player@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-player@example.com']));
    $helper = User::where('email', 'smoke-bypass@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-bypass@example.com']));
    $role = Role::findOrCreate('Smoke bypass', 'web');
    $role->givePermissionTo(Permission::findOrCreate(Maintenance::PERMISSION, 'web'));
    $helper->syncRoles($role);
    $guest = new class(app())
    {
        use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $overview = Overview::getUrl(panel: 'app');
    try {
        PanelSettings::save(['maintenance' => true, 'maintenance_message' => 'Smoke maintenance message', 'maintenance_until' => null, 'maintenance_auto_off' => false]);
        // First as a guest: visit() signs in for this application, after which the sign-in page sends you on.
        // Signing in stays open, so whoever may pass can get in; the panel itself is closed to guests.
        $login = Filament\Facades\Filament::getPanel('app')->getLoginUrl();
        // Only the gate is checked here: drawing Pelican's sign-in page needs Blade's anonymous components, which a
        // script without a browser request does not set up ("No hint path defined for [__components]").
        if ($guest->get($login)->getStatusCode() === 503) {
            throw new RuntimeException('maintenance mode closed the sign-in page');
        }
        if ($guest->get($overview)->getStatusCode() !== 503) {
            throw new RuntimeException('a guest was not shown the maintenance page');
        }
        // The API is no panel page: it still answers as it always does.
        if ($guest->get('/api/application/servers')->getStatusCode() === 503) {
            throw new RuntimeException('maintenance mode closed the API');
        }
        $closed = visit($player, $overview);
        if ($closed->getStatusCode() !== 503 || ! str_contains((string) $closed->getContent(), 'Smoke maintenance message')) {
            throw new RuntimeException('a player was not shown the maintenance page: HTTP '.$closed->getStatusCode());
        }
        if (! str_contains((string) $closed->getContent(), (string) __('simplify::maintenance.sign_out'))) {
            throw new RuntimeException('the maintenance page has no way to sign out');
        }
        expectOk(visit($admin, $overview), $overview);
        expectOk(visit($helper->fresh(), $overview), $overview);
        $settings = Settings::getUrl(['tab' => 'maintenance'], panel: 'admin');
        $page = visit($admin, $settings);
        expectOk($page, $settings);
        if (! str_contains((string) $page->getContent(), 'data-simplify-maintenance')) {
            throw new RuntimeException('a root admin got no maintenance bar');
        }
        // "Turn off" in the bar turns maintenance off at once, for root admins only (rc.5 test lab: it only linked to
        // Settings › General, where it did nothing).
        $off = route('simplify.maintenance.off');
        if (! str_contains((string) $page->getContent(), 'action="'.$off.'"')) {
            throw new RuntimeException('the maintenance bar has no Turn off that turns it off');
        }
        $post = function (User $user) use ($off): TestResponse {
            $client = new class(app())
            {
                use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

                public function __construct(public $app) {}
            };
            app('session')->flush();
            app('auth')->forgetGuards();

            return $client->actingAs($user)->withSession(['_token' => 'smoke-token'])->post($off, ['_token' => 'smoke-token']);
        };
        if ($post($helper->fresh())->getStatusCode() !== 403 || ! PanelSettings::get('maintenance')) {
            throw new RuntimeException('someone who is no root admin could turn maintenance off');
        }
        if (! $post($admin)->isRedirect() || PanelSettings::get('maintenance')) {
            throw new RuntimeException('Turn off in the maintenance bar did not turn maintenance off');
        }
        PanelSettings::save(['maintenance' => true]);
        // At the expected end with "Turn off automatically" the panel opens again and root admins are told.
        $admin->notifications()->where('data->title', __('simplify::maintenance.ended'))->delete();
        PanelSettings::save(['maintenance_until' => now()->subMinute()->format('Y-m-d H:i:s'), 'maintenance_auto_off' => true]);
        expectOk(visit($player, $overview), $overview);
        if (PanelSettings::get('maintenance') || $admin->notifications()->where('data->title', __('simplify::maintenance.ended'))->count() !== 1) {
            throw new RuntimeException('maintenance did not turn off by itself with one notice to the root admin');
        }
        // Without "Turn off automatically" it stays on past the end: the page says it is taking longer.
        PanelSettings::save(['maintenance' => true, 'maintenance_auto_off' => false]);
        $late = visit($player, $overview);
        if ($late->getStatusCode() !== 503 || ! str_contains((string) $late->getContent(), (string) __('simplify::maintenance.longer'))) {
            throw new RuntimeException('maintenance past its end without auto-off did not stay on');
        }
    } finally {
        PanelSettings::save(['maintenance' => false, 'maintenance_message' => null, 'maintenance_until' => null, 'maintenance_auto_off' => false]);
        $helper->syncRoles([]);
        $role->delete();
        DB::table('users')->where('id', $helper->id)->delete();
    }
});
step('emails: Pelican\'s, the sign-in and Simplify\'s emails share one look with the panel\'s name, colour and own line (Settings › Emails)', function () use ($admin) {
    $keys = ['brand_name', 'accent', ...MailLook::SETTINGS];
    $before = array_intersect_key(PanelSettings::all(), array_flip($keys));
    $player = User::where('email', 'smoke-player@example.com')->first()
        ?? User::withoutEvents(fn () => User::factory()->create(['email' => 'smoke-player@example.com']));
    try {
        PanelSettings::save([
            'brand_name' => 'Smoke Mail Panel', 'accent' => '#336699', 'mail_name' => null, 'mail_picture' => 'icon', 'mail_colour' => 'accent',
            'mail_colour_own' => null, 'mail_footer' => null, 'mail_extra' => ['reset_password' => 'Ask [us](https://evil.example) on <b>Discord</b>'],
        ]);
        config(['mail.default' => 'array']);
        $sent = fn () => app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        // Pelican's own email: the panel's name from Simplify, its colour, no "Regards, <app name>".
        $player->notifyNow(new MailTested($player));
        $html = (string) $sent()->getHtmlBody();
        $text = (string) $sent()->getTextBody();
        foreach (['Smoke Mail Panel' => 'the panel name', 'simplify-mail-body' => 'the Simplify layout', 'Sent by Smoke Mail Panel' => 'the footer'] as $want => $what) {
            if (! str_contains($html, $want)) {
                throw new RuntimeException("Pelican's test email misses $what: ".substr(strip_tags($html), 0, 300));
            }
        }
        if (str_contains($html, 'Regards') || str_contains($html, 'All rights reserved') || ! str_contains($text, 'Smoke Mail Panel')) {
            throw new RuntimeException("Pelican's test email still has Laravel's closing or its text part lacks the name");
        }
        // Filament's reset email: the button in the accent, and the admin's own line as typed, never as a link or HTML.
        $reset = new ResetPassword('smoke-token');
        $reset->url = url('/smoke-reset');
        $player->notifyNow($reset);
        $html = (string) $sent()->getHtmlBody();
        if (! preg_match('/background:\s*#336699/i', $html) || ! str_contains($html, '/smoke-reset')) {
            throw new RuntimeException('the reset email has no button in the panel accent');
        }
        if (! str_contains(html_entity_decode(strip_tags($html)), 'Ask [us](https://evil.example) on <b>Discord</b>') || str_contains($html, 'href="https://evil.example"') || str_contains($html, '<b>Discord</b>')) {
            throw new RuntimeException('the own line of the reset email is missing or became a link or HTML');
        }
        if (! str_contains(html_entity_decode((string) $sent()->getTextBody()), 'Ask [us](https://evil.example)')) {
            throw new RuntimeException('the own line is missing from the text part');
        }
        // The own line is for its kind only: Pelican's test email has none.
        $player->notifyNow(new MailTested($player));
        if (str_contains((string) $sent()->getHtmlBody(), 'evil.example')) {
            throw new RuntimeException('the own line of the reset email showed in another email');
        }
        // An own colour, picture "None", an own name and footer; a light colour gets dark text.
        PanelSettings::save(['mail_colour' => 'own', 'mail_colour_own' => '#f4a6b8', 'mail_picture' => 'none', 'mail_name' => 'Own Mail Name', 'mail_footer' => 'Smoke own footer']);
        $player->notifyNow(new MailTested($player));
        $html = (string) $sent()->getHtmlBody();
        if (! str_contains($html, 'Own Mail Name') || ! str_contains($html, 'Smoke own footer') || str_contains($html, 'app-icon')) {
            throw new RuntimeException('the own name, footer or "no picture" did not reach the email');
        }
        if (MailLook::onAccent('#f4a6b8') !== '#111118' || MailLook::onAccent('#336699') !== '#ffffff') {
            throw new RuntimeException('the text on the button does not follow the colour');
        }
        // The announcement email: the same top and bottom.
        $announcement = Announcement::create(['title' => 'Smoke same look', 'body' => 'Body', 'in_bell' => false, 'push' => false, 'email' => false]);
        $html = (new AnnouncementMail($announcement, $player))->render();
        $announcement->delete();
        if (! str_contains($html, 'Own Mail Name') || ! str_contains($html, 'Smoke own footer') || ! str_contains($html, '#f4a6b8')) {
            throw new RuntimeException('the announcement email does not share the look of the other emails');
        }
        // The settings page: the Emails tab with its example, which follows a field before Save, and Save keeps it.
        $page = Livewire\Livewire::actingAs($admin)->test(Settings::class)->set('data.mail_name', 'Preview Mail Name');
        if (! str_contains($page->html(), 'Preview Mail Name') || ! str_contains($page->html(), 's-mail-preview-frame')) {
            throw new RuntimeException('Settings › Emails has no example that follows the fields');
        }
        // K-B131: the example is drawn while Livewire renders the page; its greeting is still a heading, not "# Hello",
        // and its picture is in the example itself (its frame has no origin of its own).
        $example = $page->set('data.mail_picture', 'icon')->html();
        if (! str_contains($example, '&lt;h1') || preg_match('/#\s*Hello/', html_entity_decode($example))) {
            throw new RuntimeException('the example email shows its Markdown as text: '.substr(strip_tags(html_entity_decode($example)), 0, 200));
        }
        if (! str_contains($example, 'src=&quot;data:image/png;base64,')) {
            throw new RuntimeException('the example email loads its picture from the panel instead of carrying it');
        }
        noErrors($page->set('data.mail_extra.added_to_server', 'Smoke own line')->call('save'));
        if (PanelSettings::get('mail_name') !== 'Preview Mail Name' || (PanelSettings::get('mail_extra')['added_to_server'] ?? null) !== 'Smoke own line') {
            throw new RuntimeException('Settings › Emails did not save: '.json_encode(array_intersect_key(PanelSettings::all(), array_flip(MailLook::SETTINGS))));
        }
        $bad = Livewire\Livewire::actingAs($admin)->test(Settings::class)->set('data.mail_extra.added_to_server', str_repeat('x', 301))->call('save');
        if ($bad->errors()->isEmpty()) {
            throw new RuntimeException('an own line longer than 300 characters was saved');
        }
        if (! in_array('settings:emails', collect(Settings::menu())->pluck('key')->all(), true)) {
            throw new RuntimeException('Emails is not a leaf of the Admin menu');
        }
    } finally {
        PanelSettings::save($before);
    }
});
if ($failed || $passed === 0) {
    exit(1);
}
echo "All steps passed\n";
