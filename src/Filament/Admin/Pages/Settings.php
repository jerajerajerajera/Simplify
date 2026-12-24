<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin\Pages;

use App\Filament\Admin\Pages\Settings as PelicanSettings;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;
use Simplify\Core\Addons\Catalog;
use Simplify\Core\Embed\Filament\EmbedSettings;
use Simplify\Core\Filament\Admin\SettingsFields;
use Simplify\Core\Health\HostHealth;
use Simplify\Core\Server\Looks;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\PanelSettings;

/**
 * Simplify's settings for the whole panel. Each tab is a line of the admin menu under Settings (AdminTree, V72), with
 * Pelican's own settings about the same thing on the same page (PelicanPart). Every add-on with settings has a line of
 * its own under Settings › Plugins (?addon=<id>).
 */
final class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    /** The tabs of this page, in the order of the form (form()). */
    public const TABS = ['appearance', 'general', 'maintenance', 'emails', 'signin', 'advanced', 'app', 'addons'];

    protected static ?string $slug = 'simplify';

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-layout-dashboard';

    protected static ?int $navigationSort = 1;

    protected string $view = 'simplify::pages.settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** The add-on whose settings this page shows (?addon=<id>), or null for Simplify's own settings and the add-on list. */
    #[Locked]
    public ?string $addon = null;

    /** The tab in the address: Pelican's part of a page is only built on that page. */
    #[Locked]
    public string $open = 'appearance';

    public static function canAccess(): bool
    {
        return (bool) user()?->isRootAdmin();
    }

    /** Simplify's own group in Pelican's menu, shared with the add-ons (ADDONS.md, "Admin menu"). */
    public static function getNavigationGroup(): ?string
    {
        return 'Simplify';
    }

    public static function getNavigationLabel(): string
    {
        return __('simplify::settings.title');
    }

    public function getTitle(): string|Htmlable
    {
        return $this->pageName() ?? __('simplify::settings.title');
    }

    public function getHeading(): string|Htmlable
    {
        return self::logoHeading($this->pageName() ?? __('simplify::settings.page_title'));
    }

    /** The name of the line, or of the add-on, whose settings this page shows. */
    private function pageName(): ?string
    {
        return $this->addon === null ? null : collect(self::addonRows())->firstWhere('id', $this->addon)['name'] ?? null;
    }

    /** A page title beside Simplify's logo, as on the settings page and the setup. */
    public static function logoHeading(string $title): HtmlString
    {
        return new HtmlString(sprintf(
            '<span class="s-heading"><span class="s-logo-tile"><img class="s-logo" src="%s" alt=""></span>%s</span>',
            e(Assets::url('logo.svg')),
            e($title),
        ));
    }

    public function mount(): void
    {
        // The first visit on a new panel walks through the setup; the settings page is for changes afterwards.
        if (! PanelSettings::get('setup_done') && ! PanelSettings::configured()) {
            $this->redirect(Setup::getUrl(panel: 'admin'));

            return;
        }
        $asked = request()->query('tab');
        $this->open = in_array($asked, self::TABS, true) ? $asked : 'appearance';
        // All settings of one add-on: only of an add-on that is installed.
        $asked = request()->query('addon');
        $this->addon = is_string($asked) && collect(self::addonRows())->contains(fn (array $row) => $row['id'] === $asked && $row['form']) ? $asked : null;
        $this->form->fill(PanelSettings::all());
    }

    protected function getHeaderActions(): array
    {
        return [
            // Save in the head of the page; it presses the form's own button, which also saves a Pelican tab (settings.blade.php).
            // With changes in an add-on's settings it saves every form with changes, this page's own among them (unsaved.js).
            Action::make('save')->label(__('simplify::settings.save'))->icon('tabler-device-floppy')->extraAttributes(['class' => 's-save-button'])
                ->alpineClickHandler("window.SimplifyUnsaved?.dirty() ? window.SimplifyUnsaved.save() : document.querySelector('.s-settings > .s-bar button[type=submit]')?.click()"),
        ];
    }

    public function form(Schema $schema): Schema
    {
        // Simplify's settings are leaves of the Admin menu; the page name in the breadcrumb switches between them (Jeroen
        // 29-11, admin-side.blade.php). These tabs' own row stays hidden. Settings that left the screen keep their saved values.
        return $schema->statePath('data')->components([
            Tabs::make()->persistTabInQueryString()->columnSpanFull()->extraAttributes(['class' => 's-settings-tabs'])->tabs([
                Tab::make(__('simplify::menu.pages.interface'))->key('appearance')->icon('tabler-palette')->schema([
                    SettingsFields::look(),
                    ...$this->pelican('appearance', 'interface'),
                    SettingsFields::banners(),
                ]),
                Tab::make(__('simplify::menu.pages.general'))->key('general')->icon('tabler-adjustments')->schema([
                    // The setup's start page, so nothing it sets is out of reach afterwards (V68).
                    SettingsFields::startPage(),
                    SettingsFields::visibility(),
                    SettingsFields::support(),
                    // Only here, not in the head of every tab (Jeroen 3-11), as a section of its own (Jeroen 5-11).
                    SettingsFields::setupAgain(),
                ]),
                // A page of its own: who looks for it is in a hurry, and "Turn off" on the maintenance bar lands here.
                Tab::make(__('simplify::menu.pages.maintenance'))->key('maintenance')->icon('tabler-barrier-block')->schema([
                    SettingsFields::maintenance(),
                ]),
                // First that email works (Pelican), then how it looks (Simplify).
                Tab::make(__('simplify::menu.pages.email'))->key('emails')->icon('tabler-mail')->schema([
                    ...$this->pelican('emails', 'email'),
                    SettingsFields::emails(),
                    SettingsFields::emailTexts(),
                ]),
                Tab::make(__('simplify::menu.pages.signin'))->key('signin')->icon('tabler-key')->schema($this->pelican('signin', 'signin')),
                Tab::make(__('simplify::menu.pages.advanced'))->key('advanced')->icon('tabler-tool')->schema($this->pelican('advanced', 'advanced')),
                Tab::make(__('simplify::menu.pages.app'))->key('app')->icon('tabler-device-mobile')->schema([
                    SettingsFields::app(),
                ]),
                Tab::make(__('simplify::settings.addons.heading'))->key('addons')->icon('tabler-puzzle')->schema([
                    View::make('simplify::partials.addon-list')->viewData(['only' => $this->addon]),
                ]),
            ]),
        ]);
    }

    /**
     * Pelican's own settings that belong on this tab (PelicanPart), only while that tab is open: its form reads Pelican's
     * whole configuration.
     *
     * @return list<View>
     */
    private function pelican(string $tab, string $part): array
    {
        return $this->open === $tab && PelicanSettings::canAccess()
            ? [View::make('simplify::partials.pelican-part')->viewData(['part' => $part])]
            : [];
    }

    /**
     * The settings as lines of the admin menu (AdminTree): Simplify's tabs, the parts of the website and the add-ons.
     *
     * @return list<array{key: string, label: string, url: string, group?: string, icon?: string, under?: string, ours?: bool}>
     */
    public static function menu(): array
    {
        $line = fn (string $key, string $label, string $tab, string $icon) => ['key' => 'settings:'.$key, 'group' => 'settings', 'label' => __('simplify::menu.pages.'.$label), 'icon' => $icon, 'url' => self::getUrl(['tab' => $tab], panel: 'admin')];
        $pelican = PelicanSettings::canAccess();
        $website = array_map(
            fn (string $part) => ['key' => 'website:'.$part, 'group' => 'website', 'label' => EmbedSettings::partLabel($part), 'icon' => 'web', 'url' => EmbedSettings::getUrl(['part' => $part], panel: 'admin')],
            EmbedSettings::PARTS,
        );

        return [
            $line('general', 'general', 'general', 'settings'),
            $line('maintenance', 'maintenance', 'maintenance', 'tool'),
            $line('emails', 'email', 'emails', 'mail'),
            ...$pelican ? [$line('signin', 'signin', 'signin', 'key'), $line('advanced', 'advanced', 'advanced', 'tool')] : [],
            $line('appearance', 'interface', 'appearance', 'palette'),
            $line('app', 'app', 'app', 'image'),
            ...$website,
            // The add-ons not installed yet: an address, not a line.
            ['key' => 'settings:addons', 'under' => 'pluginresource', 'label' => __('simplify::settings.addons.heading'), 'url' => self::getUrl(['tab' => 'addons'], panel: 'admin')],
            ...self::addonPages(),
        ];
    }

    /**
     * The add-ons' lines: every add-on with settings one line under Settings › Plugins, by its name, and every page it
     * opens for itself (Addon::adminPages with a "url") under Plugins. Someone who may not open the settings gets only
     * those pages.
     *
     * @return list<array{key: string, label: string, url: string, group: string, icon: string, ours: bool}>
     */
    public static function addonPages(bool $settings = true): array
    {
        $pages = [];
        foreach (self::addonRows() as $row) {
            $ours = isset(Catalog::ADDONS[$row['id']]);
            $url = $settings ? self::addonLeafUrl($row) : null;
            $own = array_values(array_filter($row['pages'], fn (array $page) => is_string($page['url'] ?? null) && $page['url'] !== ''));
            // An add-on whose settings address is a page it already has under Plugins stands there once.
            if ($url !== null && ! in_array($url, array_column($own, 'url'), true)) {
                $pages[] = ['key' => 'addon:'.$row['id'], 'group' => 'addons', 'label' => $row['name'], 'icon' => 'plugins', 'url' => $url, 'ours' => $ours];
            }
            foreach ($own as $page) {
                $pages['page:'.$page['key']] ??= ['key' => 'page:'.$page['key'], 'group' => 'plugins', 'label' => trim((string) ($page['label'] ?? '')) ?: $row['name'], 'icon' => 'plugins', 'url' => $page['url'], 'ours' => $ours];
            }
        }

        return array_values($pages);
    }

    /** @return list<string> the namespaces of the add-ons that place their pages in the admin menu themselves */
    public static function namespaces(): array
    {
        return array_values(array_unique(app(AddonRegistry::class)->collect(
            fn (Addon $addon) => $addon->adminPages() === [] ? [] : [implode('\\', array_slice(explode('\\', $addon::class), 0, 2)).'\\'],
        )));
    }

    /**
     * A link to one tab of Pelican's own settings (general, captcha, mail, backup, oauth, misc). Filament keys a tab in
     * the address by the slug of its label in the visitor's language (Tab::setUp: "E-Mail" in German is
     * "e-mail::data::tab"), so a fixed "mail::data::tab" opened General in every language with another word for it
     * (K-B161, Markus).
     */
    public static function pelicanTabUrl(string $key): string
    {
        $slug = Str::slug(Str::transliterate((string) __('admin/setting.navigation.'.$key), strict: true));

        return PelicanSettings::getUrl(['tab' => ($slug !== '' ? $slug : $key).'::data::tab'], panel: 'admin');
    }

    /** Removes an uploaded server banner; its servers go back to their automatic scene. */
    public function deleteBanner(string $file): void
    {
        abort_unless(self::canAccess(), 403);
        Looks::forget($file);
        Notification::make()->title(__('simplify::settings.appearance.banner_removed'))->success()->send();
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $before = PanelSettings::all();
        PanelSettings::saveForm($this->form->getState());
        Notification::make()->title(__('simplify::settings.saved'))->success()->send();
        // The top bar and the menu stay while you click through the pages, so they kept the old name, logo, colour or
        // support link until a reload (K-B76): a save that changed something loads this page again, on the same tab.
        if ([PanelSettings::get('load_warning'), PanelSettings::get('load_critical')] !== [$before['load_warning'], $before['load_critical']]) {
            HostHealth::forget();
        }
        if (PanelSettings::all() != $before) {
            $own = self::getUrl(panel: 'admin');
            $from = (string) request()->header('referer');
            $query = parse_url($from, PHP_URL_PATH) === parse_url($own, PHP_URL_PATH) ? (string) parse_url($from, PHP_URL_QUERY) : '';
            $this->redirect($own.($query === '' ? '' : '?'.$query));
        }
    }

    /**
     * Every add-on with its explanation, its settings form or the address of its settings page, and its own pages. One that
     * throws is reported and left out, so the page still opens.
     *
     * @return list<array{id: string, name: string, description: string, icon: string, url: ?string, form: ?string, pages: list<array<string, mixed>>}>
     */
    public static function addonRows(): array
    {
        return app(AddonRegistry::class)->collect(function (Addon $addon) {
            $form = method_exists($addon, 'settingsForm') ? $addon->settingsForm() : null;

            return [[
                'id' => $addon->id(), 'name' => $addon->name(), 'description' => $addon->description(), 'icon' => $addon->icon(),
                'url' => $addon->settingsUrl(),
                'form' => is_string($form) && is_subclass_of($form, Component::class) ? $form : null,
                'pages' => self::validPages($addon->adminPages()),
            ]];
        });
    }

    /**
     * What an add-on gave as its pages, without what is no page; another plugin's code is not ours to trust.
     *
     * @param  array<mixed>  $pages
     * @return list<array<string, mixed>>
     */
    private static function validPages(array $pages): array
    {
        return array_values(array_filter($pages, fn (mixed $page) => is_array($page) && is_string($page['key'] ?? null)));
    }

    /** All settings of one add-on on one page; for links to an add-on's settings. */
    public static function addonUrl(string $id): string
    {
        return self::getUrl(['tab' => 'addons', 'addon' => $id], panel: 'admin');
    }

    /**
     * Where an add-on's button in the list of add-ons goes: its settings form, else its own page.
     *
     * @param  array{id: string, url: ?string, form: ?string}  $row
     */
    public static function addonLeafUrl(array $row): ?string
    {
        return $row['form'] ? self::addonUrl($row['id']) : $row['url'];
    }
}
