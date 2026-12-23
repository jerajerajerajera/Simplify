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
use Simplify\Core\Filament\Admin\SettingsFields;
use Simplify\Core\Health\HostHealth;
use Simplify\Core\Server\Looks;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\PanelSettings;

/**
 * Simplify's settings for the whole panel. Each tab is a line of the admin menu, by subject (AdminTree, V71), and so is
 * every part of the add-ons' settings (?page=<key>, Addon::adminPages). All settings of one add-on together
 * (?addon=<id>) open from the list of add-ons, for who looks by name.
 */
final class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    /** The tabs of this page, in the order of the form (form()). */
    public const TABS = ['appearance', 'general', 'app', 'emails', 'addons'];

    protected static ?string $slug = 'simplify';

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-layout-dashboard';

    protected static ?int $navigationSort = 1;

    protected string $view = 'simplify::pages.settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** The add-on whose settings this page shows (?addon=<id>), or null for Simplify's own settings and the add-on list. */
    #[Locked]
    public ?string $addon = null;

    /** The line of the admin menu whose parts of the add-ons' settings this page shows (?page=<key>, Addon::adminPages). */
    #[Locked]
    public ?string $page = null;

    /** Lines that more than one add-on fills carry Simplify's own name, so it never depends on who is installed. */
    private const SHARED = ['new-servers' => 'new_servers', 'game-sites' => 'game_sites'];

    /** Parts without a line of their own stand at the end of Start page & maintenance. */
    private const START = 'start';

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
        if ($this->page !== null) {
            return collect(self::addonPages())->firstWhere('key', 'page:'.$this->page)['label'] ?? null;
        }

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
        // A line of the menu with parts of the add-ons' settings, or all settings of one add-on: only what is installed.
        $asked = request()->query('page');
        $this->page = is_string($asked) && $asked !== self::START && self::parts($asked) !== [] ? $asked : null;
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
                Tab::make(__('simplify::settings.appearance.tab'))->key('appearance')->icon('tabler-palette')->schema([
                    SettingsFields::look(),
                ]),
                Tab::make(__('simplify::settings.general.tab'))->key('general')->icon('tabler-adjustments')->schema([
                    // The setup's start page, so nothing it sets is out of reach afterwards (V68).
                    SettingsFields::startPage(),
                    // High up, so "Turn off" on the maintenance bar lands near the switch (VoiceCrack93's request, Jeroen 30-11).
                    SettingsFields::maintenance(),
                    SettingsFields::support(),
                    SettingsFields::visibility(),
                    SettingsFields::health(),
                    SettingsFields::banners(),
                    View::make('simplify::partials.addon-parts')->viewData(['parts' => self::parts(self::START)])->visible(fn () => self::parts(self::START) !== []),
                    // Only here, not in the head of every tab (Jeroen 3-11), as a section of its own (Jeroen 5-11).
                    SettingsFields::setupAgain(),
                ]),
                Tab::make(__('simplify::settings.appearance.app'))->key('app')->icon('tabler-device-mobile')->schema([
                    SettingsFields::app(),
                ]),
                Tab::make(__('simplify::mail.tab'))->key('emails')->icon('tabler-mail')->schema([
                    View::make('simplify::partials.email-tabs')->viewData(['sending' => false]),
                    SettingsFields::emails(),
                ]),
                Tab::make(__('simplify::settings.addons.heading'))->key('addons')->icon('tabler-puzzle')->schema([
                    $this->page !== null
                        ? View::make('simplify::partials.addon-parts')->viewData(['parts' => self::parts($this->page)])
                        : View::make('simplify::partials.addon-list')->viewData(['only' => $this->addon]),
                ]),
            ]),
        ]);
    }

    /**
     * The settings as lines of the admin menu (AdminTree), each with its group: Simplify's tabs, Pelican's tabs and the
     * add-ons' pages. An entry with "under" is no line: its address belongs to that line.
     *
     * @return list<array{key: string, label: string, url: string, group?: string, icon?: string, under?: string}>
     */
    public static function menu(): array
    {
        $line = fn (string $key, string $group, string $label, string $icon, string $url) => ['key' => 'settings:'.$key, 'group' => $group, 'label' => __('simplify::menu.pages.'.$label), 'icon' => $icon, 'url' => $url];
        $tab = fn (string $key) => self::getUrl(['tab' => $key], panel: 'admin');
        $pelican = array_column(self::pelicanTabs(), 'url', 'key');
        $items = [
            $line('general', 'settings', 'start', 'settings', $tab('general')),
            $line('appearance', 'look', 'appearance', 'palette', $tab('appearance')),
            $line('app', 'look', 'app', 'image', $tab('app')),
            // Sending is Pelican's page and the design Simplify's: one line, with a switch on both (email-tabs).
            $line('emails', 'settings', 'email', 'mail', $pelican['pelican-mail'] ?? $tab('emails')),
            ['key' => 'settings:emails-design', 'under' => 'settings:emails', 'label' => '', 'url' => $tab('emails')],
            ['key' => 'settings:addons', 'under' => 'pluginresource', 'label' => __('simplify::settings.addons.heading'), 'url' => $tab('addons')],
        ];
        foreach (['oauth' => 'key', 'captcha' => 'shield', 'backup' => 'backups', 'general' => 'home', 'misc' => 'tool'] as $key => $icon) {
            if (isset($pelican['pelican-'.$key])) {
                $items[] = $line('pelican-'.$key, 'settings', 'pelican_'.$key, $icon, $pelican['pelican-'.$key]);
            }
        }

        return [...$items, ...self::addonPages()];
    }

    /**
     * The add-ons' lines (Addon::adminPages), one per key: add-ons that use the same key share the page. Every add-on
     * with a settings form also keeps its own address (?addon=<id>); without lines that is its line under Simplify
     * add-ons. Someone who may not open the settings gets only the add-ons' own pages.
     *
     * @return list<array{key: string, label: string, url: string, group?: string, icon?: string, under?: string}>
     */
    public static function addonPages(bool $settings = true): array
    {
        $pages = [];
        foreach (self::addonRows() as $row) {
            $url = $settings ? self::addonLeafUrl($row) : null;
            if ($row['pages'] === []) {
                $pages[] = $url === null ? null : ['key' => 'addon:'.$row['id'], 'group' => 'addons', 'label' => $row['name'], 'icon' => 'plugins', 'url' => $url];

                continue;
            }
            $under = 'pluginresource';
            foreach ($row['pages'] as $page) {
                $under = $page['under'] ?? $under;
                $link = $page['url'] ?? ($settings && $row['form'] && isset($page['part']) ? self::getUrl(['tab' => 'addons', 'page' => $page['key']], panel: 'admin') : null);
                if (isset($page['under']) && isset($page['part']) && $link !== null) {
                    // A part that opens from another page (a gear there) belongs to that line.
                    $pages[] = ['key' => 'page:'.$page['key'], 'under' => $page['under'], 'label' => (string) ($page['label'] ?? $row['name']), 'url' => $link];
                }
                if (isset($page['under']) || $page['key'] === self::START || $link === null) {
                    continue;
                }
                $label = isset(self::SHARED[$page['key']]) ? __('simplify::menu.pages.'.self::SHARED[$page['key']]) : (string) ($page['label'] ?? $row['name']);
                $pages['page:'.$page['key']] ??= ['key' => 'page:'.$page['key'], 'group' => (string) ($page['group'] ?? 'settings'), 'label' => $label, 'icon' => 'plugins', 'url' => $link];
            }
            if ($url !== null && $row['form']) {
                $pages[] = ['key' => 'addon:'.$row['id'], 'under' => $under, 'label' => $row['name'], 'url' => $url];
            }
        }

        return array_values(array_filter($pages));
    }

    /**
     * The settings forms on one line, one per part, in the order of the add-ons.
     *
     * @return list<array{id: string, name: string, form: string, part: string}>
     */
    public static function parts(string $key): array
    {
        $parts = [];
        foreach (self::addonRows() as $row) {
            foreach ($row['pages'] as $page) {
                if ($page['key'] === $key && isset($page['part']) && $row['form'] && property_exists($row['form'], 'part')) {
                    $parts[] = ['id' => $row['id'], 'name' => $row['name'], 'form' => $row['form'], 'part' => (string) $page['part']];
                }
            }
        }

        return $parts;
    }

    /** @return list<string> the namespaces of the add-ons that place their pages in the admin menu themselves */
    public static function namespaces(): array
    {
        return array_values(array_unique(app(AddonRegistry::class)->collect(
            fn (Addon $addon) => $addon->adminPages() === [] ? [] : [implode('\\', array_slice(explode('\\', $addon::class), 0, 2)).'\\'],
        )));
    }

    /**
     * Pelican's own settings, one per tab of its page.
     *
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function pelicanTabs(): array
    {
        if (! PelicanSettings::canAccess()) {
            return [];
        }
        $icons = ['general' => 'home', 'captcha' => 'shield', 'mail' => 'mail', 'backup' => 'box', 'oauth' => 'brand-oauth', 'misc' => 'tool'];

        return array_map(fn (string $key, string $icon) => [
            'key' => 'pelican-'.$key,
            'label' => (string) __('admin/setting.navigation.'.$key),
            'icon' => 'tabler-'.$icon,
            'url' => self::pelicanTabUrl($key),
        ], array_keys($icons), $icons);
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
     * Every add-on as a section of the list: its explanation, and its settings form or a link to its settings page. One
     * that throws is reported and left out, so the page still opens.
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
