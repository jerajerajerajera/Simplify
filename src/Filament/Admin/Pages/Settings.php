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
 * Simplify's settings for the whole panel, in a few categories. Add-ons lists every add-on; each add-on's settings are
 * a page of their own under Simplify add-ons in the Admin menu (?addon=<id>, stable check 13-12).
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
        return $this->addonName() ?? __('simplify::settings.title');
    }

    public function getHeading(): string|Htmlable
    {
        return self::logoHeading($this->addonName() ?? __('simplify::settings.page_title'));
    }

    /** The name of the add-on whose settings this page shows. */
    private function addonName(): ?string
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
        // One add-on's settings (a leaf under Simplify add-ons): only an installed add-on with a settings form.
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
                    // Only here, not in the head of every tab (Jeroen 3-11), as a section of its own (Jeroen 5-11).
                    SettingsFields::setupAgain(),
                ]),
                Tab::make(__('simplify::settings.appearance.app'))->key('app')->icon('tabler-device-mobile')->schema([
                    SettingsFields::app(),
                ]),
                Tab::make(__('simplify::mail.tab'))->key('emails')->icon('tabler-mail')->schema([
                    SettingsFields::emails(),
                ]),
                Tab::make(__('simplify::settings.addons.heading'))->key('addons')->icon('tabler-puzzle')->schema([
                    View::make('simplify::partials.addon-list')->viewData(['only' => $this->addon]),
                ]),
            ]),
        ]);
    }

    /**
     * The settings as leaves of the Admin menu's tree: Simplify's tabs, each add-on's own page and Pelican's tabs.
     *
     * @return list<array{key: string, group: string, label: string, icon: string, url: string}>
     */
    public static function menu(): array
    {
        $tab = fn (string $key, string $group, string $label, string $icon) => ['key' => 'settings:'.$key, 'group' => $group, 'label' => $label, 'icon' => $icon, 'url' => self::getUrl(['tab' => $key], panel: 'admin')];
        $items = [
            $tab('general', 'panel', __('simplify::settings.general.tab'), 'settings'),
            $tab('appearance', 'panel', __('simplify::settings.appearance.tab'), 'palette'),
            $tab('app', 'panel', __('simplify::settings.appearance.app'), 'image'),
            $tab('emails', 'panel', __('simplify::mail.tab'), 'mail'),
            $tab('addons', 'addons', __('simplify::settings.addons.heading'), 'puzzle'),
        ];
        // Every add-on with settings is a leaf of Simplify add-ons: its settings form on a page of its own, or its own
        // page. Settings › Add-ons is only the list (stable check 13-12, K-B153).
        foreach (self::addonRows() as $addon) {
            if ($url = self::addonLeafUrl($addon)) {
                $items[] = ['key' => 'addon:'.$addon['id'], 'group' => 'addons', 'label' => $addon['name'], 'icon' => 'plugins', 'url' => $url];
            }
        }
        // The menu draws from Simplify's own icon sprite, not Filament's Tabler names. Pelican's tabs open Pelican's own
        // settings page, on that tab, in the Admin page's card.
        $sprite = ['pelican-general' => 'home', 'pelican-captcha' => 'shield', 'pelican-mail' => 'mail', 'pelican-backup' => 'backups', 'pelican-oauth' => 'key', 'pelican-misc' => 'tool'];
        foreach (self::pelicanTabs() as $pelican) {
            $items[] = ['key' => 'settings:'.$pelican['key'], 'group' => 'pelican', 'label' => $pelican['label'], 'icon' => $sprite[$pelican['key']] ?? 'gear', 'url' => $pelican['url']];
        }

        return $items;
    }

    /**
     * Pelican's own settings, one leaf per tab of its page.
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
     * @return list<array{id: string, name: string, description: string, icon: string, url: ?string, form: ?string}>
     */
    public static function addonRows(): array
    {
        return app(AddonRegistry::class)->collect(function (Addon $addon) {
            $form = method_exists($addon, 'settingsForm') ? $addon->settingsForm() : null;

            return [[
                'id' => $addon->id(), 'name' => $addon->name(), 'description' => $addon->description(), 'icon' => $addon->icon(),
                'url' => $addon->settingsUrl(),
                'form' => is_string($form) && is_subclass_of($form, Component::class) ? $form : null,
            ]];
        });
    }

    /** One add-on's settings, as their leaf under Simplify add-ons; for links to an add-on's settings. */
    public static function addonUrl(string $id): string
    {
        return self::getUrl(['tab' => 'addons', 'addon' => $id], panel: 'admin');
    }

    /**
     * Where an add-on's leaf and its button in the add-on list go: its settings form, else its own page.
     *
     * @param  array{id: string, url: ?string, form: ?string}  $row
     */
    public static function addonLeafUrl(array $row): ?string
    {
        return $row['form'] ? self::addonUrl($row['id']) : $row['url'];
    }
}
