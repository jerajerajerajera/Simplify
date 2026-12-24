<?php

declare(strict_types=1);

namespace Simplify\Core\Providers;

use App\Extensions\Tasks\TaskService;
use App\Models\Server;
use Filament\Tables\Table;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Simplify\Core\Addons\AddonRegistry;
use Simplify\Core\Announcements\Console\DeliverAnnouncements;
use Simplify\Core\Announcements\Livewire\AnnouncementBars;
use Simplify\Core\Announcements\Models\Announcement;
use Simplify\Core\Announcements\Policies\AnnouncementPolicy;
use Simplify\Core\Announcements\Tasks\AnnouncementTask;
use Simplify\Core\Console\UpdateNoticesCommand;
use Simplify\Core\Embed\Console\RecordUptime;
use Simplify\Core\Embed\EmbedController;
use Simplify\Core\Filament\Admin\HealthLimits;
use Simplify\Core\Filament\Admin\PelicanPart;
use Simplify\Core\Filament\Admin\PluginBatch;
use Simplify\Core\Filament\Admin\PluginFeeds;
use Simplify\Core\Filament\Admin\SlowLists;
use Simplify\Core\Http\Controllers\AnnouncementEmailsController;
use Simplify\Core\Http\Controllers\AssetController;
use Simplify\Core\Http\Controllers\BannerController;
use Simplify\Core\Http\Controllers\BrandController;
use Simplify\Core\Http\Controllers\MaintenanceController;
use Simplify\Core\Http\Controllers\WebAppController;
use Simplify\Core\Http\Middleware\StatusHost;
use Simplify\Core\Mail\MailLook;
use Simplify\Core\Problems\InstallProblems;
use Simplify\Core\Problems\StatusProblems;
use Simplify\Core\Push\PelicanNotices;
use Simplify\Core\Push\Push;
use Simplify\Core\Server\FilesMenu;
use Simplify\Core\Server\Looks;
use Simplify\Core\Server\ServerActions;
use Simplify\Core\Subdomains\Console\SyncSubdomains;
use Simplify\Core\Subdomains\Subdomains;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\Brand;
use Simplify\Core\Support\FreshViews;
use Simplify\Core\Support\Maintenance;
use Simplify\Core\Support\StaleCode;
use Throwable;

final class SimplifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AddonRegistry::class, fn (Container $app) => new AddonRegistry(
            // The container has no public list of a tag's class names. Reading them lets one add-on fail to build
            // without hiding the add-ons after it, which iterating $app->tagged() would do.
            fn () => (fn () => $this->tags[AddonRegistry::TAG] ?? [])->call($app),
            fn (string $class) => $app->make($class),
            fn (Throwable $error) => report($error),
        ));
        // The log behind Simplify's own errors, for an add-on such as Explain (ADDONS.md, Errors).
        $this->app->tag([InstallProblems::class, StatusProblems::class], 'simplify.problems');
        // Every email of the panel in Simplify's look (Settings › Emails), before anything renders one.
        MailLook::register($this->app);
    }

    public function boot(): void
    {
        // After an update, Laravel could keep running the previous version's pages (K-B57).
        FreshViews::boot(Assets::version());
        // The first request after an update can still run old classes: a missing component gets one fresh try (K-B63).
        StaleCode::register($this->app);
        // Which email is being sent, for its own line (Settings › Emails).
        MailLook::boot();

        // Admin › Plugins shows at once; the table follows once the update feeds are asked together (K-B110).
        Table::configureUsing(fn (Table $table) => PluginFeeds::table($table));
        // Admin › Plugins: tick plugins with an update and "Update selected", or "Update all" (PluginBatch).
        Table::configureUsing(fn (Table $table) => PluginBatch::table($table));
        // Admin › Servers and Nodes show at once; their rows follow once the nodes have answered (SlowLists).
        Table::configureUsing(fn (Table $table) => SlowLists::table($table));

        // "Announcement" as an action in Pelican's schedules (Pelican 1.0 beta38 and later have TaskService).
        if (class_exists(TaskService::class)) {
            $this->callAfterResolving(TaskService::class, fn (TaskService $tasks) => $tasks->register(new AnnouncementTask));
        }

        Route::get('/simplify/assets/{name}', AssetController::class)
            ->where('name', '[a-z0-9.-]+')
            ->name('simplify.asset');
        Route::get('/simplify/brand/{file}', BrandController::class)
            ->where('file', Brand::FILE_PATTERN)
            ->name('simplify.brand');
        Route::middleware(['web', 'auth'])->post('/simplify/maintenance/off', MaintenanceController::class)
            ->name('simplify.maintenance.off');
        Route::middleware(['web', 'auth'])->get('/simplify/banners/{file}', BannerController::class)
            ->where('file', Looks::FILE_PATTERN)
            ->name('simplify.banner');
        Route::get('/simplify/manifest.webmanifest', [WebAppController::class, 'manifest'])->name('simplify.manifest');
        Route::get('/simplify/app-icon-{size}.png', [WebAppController::class, 'icon'])->whereIn('size', ['180', '192', '512'])->name('simplify.app-icon');
        Route::get('/simplify/favicon.png', [WebAppController::class, 'favicon'])->name('simplify.favicon');
        // At the root, so the worker's scope can be the whole panel.
        Route::get('/simplify-worker.js', [WebAppController::class, 'worker'])->name('simplify.worker');

        // The link in each announcement email: no session and no login, the signature is the account's own (no expiry,
        // like any unsubscribe link). POST is a mail app's one-click unsubscribe, which sends no CSRF token.
        Route::match(['GET', 'POST'], '/simplify/announcement-emails/{user}', AnnouncementEmailsController::class)
            ->whereNumber('user')->middleware(['signed:relative', 'throttle:30,1'])->name('simplify.announcement-emails');

        // Embed: public and read-only, without a session, so any website can show the list. These are the addresses
        // PelicanSimplify used, so websites that show the list keep working. The controller answers 404 while the
        // part is off.
        Route::get('/simplify/embed/servers.json', [EmbedController::class, 'servers'])->middleware('throttle:120,1')->name('simplify.embed.servers');
        Route::get('/simplify/embed/banners/{file}', [EmbedController::class, 'banner'])->where('file', Looks::FILE_PATTERN)
            ->middleware('throttle:120,1')->name('simplify.embed.banner');
        Route::get('/simplify/embed/logos/{file}', [EmbedController::class, 'logo'])->where('file', Looks::FILE_PATTERN)
            ->middleware('throttle:120,1')->name('simplify.embed.logo');
        Route::get('/simplify/embed.js', [EmbedController::class, 'script'])->name('simplify.embed.script');
        Route::get('/simplify/embed', [EmbedController::class, 'frame'])->middleware('throttle:120,1')->name('simplify.embed.frame');
        // The status page on the panel's own address: the list as a page of its own (on unless Settings › Website turned it off).
        Route::get('/status', [EmbedController::class, 'status'])->middleware('throttle:120,1')->name('simplify.embed.status');
        // Its incidents as an RSS feed (Settings › Website › Incidents and alerts).
        Route::get('/status/feed.xml', [EmbedController::class, 'panelFeed'])->middleware('throttle:120,1')->name('simplify.embed.feed');
        // The status page on its own address: that host only shows the list (Settings › Website › Status page).
        $this->app->make(HttpKernel::class)->prependMiddleware(StatusHost::class);

        // Add-ons check Event::hasListeners('simplify.push'), so there is no listener while an admin turned push off.
        if (Push::enabled()) {
            Event::listen('simplify.push', fn (array $message) => Push::fromEvent($message));
            Event::listen(NotificationSent::class, [PelicanNotices::class, 'handle']);
        }
        // Pelican's Health page in Simplify's look: this folder only holds views that replace one of Pelican's.
        $this->app['view']->getFinder()->prependLocation(dirname(__DIR__, 2).'/resources/overrides');
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        // "Bypass maintenance" in People › Roles: who may use the panel during maintenance mode.
        Maintenance::registerPermission();
        Livewire::component('simplify-core-announcement-bars', AnnouncementBars::class);
        Livewire::component('simplify-core-pelican-part', PelicanPart::class);
        Livewire::component('simplify-core-health-limits', HealthLimits::class);
        // Files: a file's Delete goes into its ⋯ menu, once Pelican's page has built its table (on its first load and on
        // every later request).
        \Livewire\after('mount', fn ($component) => FilesMenu::tidy($component));
        \Livewire\after('hydrate', fn ($component) => FilesMenu::tidy($component));
        // The other lists of a server: names on buttons, and why a button is off (ServerActions).
        \Livewire\after('mount', fn ($component) => ServerActions::tidy($component));
        \Livewire\after('hydrate', fn ($component) => ServerActions::tidy($component));
        // Plugins: a gear on Simplify's add-ons and the way to the list of them.
        \Livewire\after('mount', fn ($component) => PluginBatch::settings($component));
        \Livewire\after('hydrate', fn ($component) => PluginBatch::settings($component));

        // A deleted server's records leave Cloudflare after the response, so deleting never waits for it; the sync retries.
        Server::deleted(function (Server $server) {
            $uuid = (string) $server->uuid;
            $this->app->terminating(function () use ($uuid) {
                try {
                    Subdomains::forget($uuid);
                } catch (Throwable $error) {
                    report($error);
                }
            });
        });

        $this->commands([UpdateNoticesCommand::class, DeliverAnnouncements::class, SyncSubdomains::class, RecordUptime::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command(UpdateNoticesCommand::class)->hourly()->withoutOverlapping();
            // Every minute, so an announcement with a later start reaches the bell, devices and game chats on time.
            $schedule->command(DeliverAnnouncements::class)->everyMinute()->withoutOverlapping(10);
            // Retries subdomains that are not connected, follows port changes and removes records of deleted servers.
            $schedule->command(SyncSubdomains::class)->everyFiveMinutes()->withoutOverlapping(10);
            // The uptime of the servers on the website (Settings › Website › Uptime).
            $schedule->command(RecordUptime::class)->everyMinute()->withoutOverlapping(5);
        });
    }
}
