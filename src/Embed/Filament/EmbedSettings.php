<?php

declare(strict_types=1);

namespace Simplify\Core\Embed\Filament;

use App\Models\Server;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Simplify\Core\Addons\AddonRegistry;
use Simplify\Core\Announcements\Filament\AnnouncementResource;
use Simplify\Core\Embed\Services\EggLogo;
use Simplify\Core\Embed\Services\EmbedDetails;
use Simplify\Core\Embed\Services\EmbedOptions;
use Simplify\Core\Embed\Services\EmbedServers;
use Simplify\Core\Embed\Services\IncidentRules;
use Simplify\Core\Embed\Services\Incidents;
use Simplify\Core\Embed\Services\ServerList;
use Simplify\Core\Embed\Services\Sharing;
use Simplify\Core\Embed\Services\StatusAddress;
use Simplify\Core\Embed\Services\StatusCss;
use Simplify\Core\Embed\Services\VisitorLanguage;
use Simplify\Core\Filament\Admin\Pages\Settings;
use Simplify\Core\Filament\FormPage;
use Simplify\Core\Overview\ServerGroups;
use Simplify\Core\Subdomains\Filament\AutomaticSubdomains;
use Simplify\Core\Subdomains\Services\Settings as SubdomainSettings;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\Legacy;
use Simplify\Core\Support\MenuPath;
use Simplify\Core\Support\Preferences;
use Simplify\Core\WebApp\WebApp;
use Throwable;

/**
 * What visitors see outside the panel, as six pages (?part=, lines of the admin menu under Website, V72): the servers on
 * the website and their order, what is shared and where, how the list and the status page look, the code for a website, the status page itself,
 * and incidents with their alerts. Each page only holds and saves its own settings.
 */
final class EmbedSettings extends FormPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'tabler-code';

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'simplify-embed';

    /** The pages, in the order of the menu; the address without one opens the first. */
    public const PARTS = ['servers', 'share', 'style', 'code', 'status', 'alerts'];

    #[Locked]
    public string $part = 'servers';

    /** The name of a page, as the admin menu shows it. */
    public static function partLabel(string $part): string
    {
        return __('simplify::menu.pages.website_'.$part);
    }

    public static function getNavigationLabel(): string
    {
        return __('simplify::menu.groups.website');
    }

    public function getTitle(): string
    {
        return self::partLabel($this->part);
    }

    /**
     * The legacy panel has no Simplify menu, so there the pages stand in a row above the form.
     *
     * @return list<NavigationItem>
     */
    public function getSubNavigation(): array
    {
        return Legacy::on() ? array_map(fn (string $part) => NavigationItem::make(self::partLabel($part))
            ->url(self::getUrl(['part' => $part], panel: 'admin'))
            ->isActiveWhen(fn () => $this->part === $part), self::PARTS) : [];
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }

    /** The code for a website is copied, not saved. */
    public function saves(): bool
    {
        return $this->part !== 'code';
    }

    /** In the Simplify group of Pelican's menu, with the other Simplify add-ons (Simplify's ADDONS.md, "Admin menu"). */
    public static function getNavigationGroup(): ?string
    {
        return 'Simplify';
    }

    /**
     * True once the page asked how the own address answers. A check that is not remembered goes over the internet:
     * the page shows first, with "Checking the address…" where the state comes (Jeroen 29-11).
     */
    public bool $statusChecked = false;

    /** Called by the page once it shows (embed/status.blade.php, wire:init): now the address is checked. */
    public function checkStatus(): void
    {
        $this->statusChecked = true;
    }

    public function mount(): void
    {
        $asked = request()->query('part');
        $this->part = in_array($asked, self::PARTS, true) ? $asked : 'servers';
        $options = EmbedOptions::all();
        $this->form->fill([
            // The page's theme picker names "the same as Look" instead of leaving it empty.
            'options' => [...$options, 'share' => Sharing::filled($options['share']), 'page_style' => $options['page_style'] === '' ? 'look' : $options['page_style'],
                'page_language' => $options['page_language'] === '' ? 'browser' : $options['page_language']],
            'servers' => self::ordered(),
            'logos' => $options['logos'],
            'page_logo' => $options['page_logo_file'] === '' ? null : $options['page_logo_file'],
            'css_open' => $options['page_css'] !== '',
            'incidents' => self::incidentEdits(),
            'webhook' => '',
            'remove_webhook' => false,
            'code' => ['show' => 'all'],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('simplify::embed.settings.'.$key);

        // What decides about sharing stands on one page; every page it touches says so (V75).
        $link = $this->part === 'share' ? [] : [View::make('simplify::embed.share-link')];

        return $schema->statePath('data')->components([...$link, ...match ($this->part) {
            'share' => [
                Section::make()->schema([
                    ViewField::make('options.share')->view('simplify::embed.share')->hiddenLabel()->viewData(fn () => self::shareData()),
                ]),
            ],
            'style' => [
                Section::make(self::partLabel('servers'))->description($t('look_help'))->columns(2)->schema([
                    Select::make('options.style')->label($t('style'))->selectablePlaceholder(false)->required()->options([
                        'auto' => $t('style_auto'),
                        'light' => $t('style_light'),
                        'dark' => $t('style_dark'),
                    ]),
                    Select::make('options.corners')->label($t('corners'))->selectablePlaceholder(false)->required()->options([
                        'round' => $t('corners_round'),
                        'square' => $t('corners_square'),
                    ]),
                    ColorPicker::make('options.accent')
                        ->label($t('accent'))
                        ->regex('/^#[0-9a-fA-F]{6}$/')
                        ->placeholder(EmbedOptions::ACCENT)
                        ->helperText($t('accent_help')),
                ]),
                Section::make($t('logos'))->description($t('logos_help'))
                    ->visible(fn () => self::eggs() !== [])
                    ->columns(['default' => 2, 'sm' => 3, 'lg' => 4])
                    ->schema(fn () => array_map(fn (array $egg) => self::logoField($egg), self::eggs())),
                Section::make($t('status'))->schema([
                    Grid::make(['default' => 1, 'sm' => 2])->schema([
                        Select::make('options.page_style')->label($t('page_style'))->selectablePlaceholder(false)->options([
                            'look' => __('simplify::embed.settings.page_style_look', ['list' => self::partLabel('servers')]),
                            'auto' => $t('style_auto'),
                            'light' => $t('style_light'),
                            'dark' => $t('style_dark'),
                        ]),
                        ColorPicker::make('options.page_accent')->label($t('page_accent'))->regex('/^#[0-9a-fA-F]{6}$/')
                            ->helperText(__('simplify::embed.settings.page_accent_help', ['list' => self::partLabel('servers')])),
                        Select::make('options.page_language')->label($t('page_language'))->helperText($t('page_language_help'))->selectablePlaceholder(false)
                            ->options(['browser' => $t('page_language_browser'), ...VisitorLanguage::NAMES]),
                    ]),
                    Toggle::make('css_open')->label($t('page_css_open'))->live()->dehydrated(false),
                    Textarea::make('options.page_css')->label($t('page_css'))->helperText($t('page_css_help'))
                        ->visible(fn (Get $get) => (bool) $get('css_open'))
                        ->rows(8)->maxLength(StatusCss::MAX)->extraInputAttributes(['class' => 'font-mono', 'spellcheck' => 'false']),
                ]),
            ],
            'code' => [
                Section::make($t('code'))->description($t('code_help'))->columns(2)->schema([
                    Select::make('code.show')->label($t('show'))->live()->selectablePlaceholder(false)->afterStateUpdated(fn (Set $set, Get $get) => $this->pickFirst($set, $get))->options([
                        'all' => $t('show_all'),
                        'server' => $t('show_server'),
                        'game' => $t('show_game'),
                        ...self::groups() === [] ? [] : ['group' => $t('show_group')],
                    ]),
                    Select::make('code.server')
                        ->label($t('server'))
                        ->live()
                        ->placeholder($t('pick_server'))
                        ->helperText($t('server_help'))
                        ->options(fn () => self::servers())
                        ->visible(fn (Get $get) => $get('code.show') === 'server'),
                    Select::make('code.game')
                        ->label($t('game'))
                        ->live()
                        ->placeholder($t('pick_game'))
                        ->options(fn () => array_combine(ServerList::games(), ServerList::games()))
                        ->visible(fn (Get $get) => $get('code.show') === 'game'),
                    Select::make('code.group')
                        ->label($t('group'))
                        ->live()
                        ->placeholder($t('pick_group'))
                        ->helperText($t('group_help'))
                        ->options(fn () => array_map(fn (array $group) => $group['name'], self::groups()))
                        ->visible(fn (Get $get) => $get('code.show') === 'group'),
                    View::make('simplify::embed.code')->columnSpanFull()->viewData(fn (Get $get) => $this->codeFor($get)),
                ]),
            ],
            'status' => [
                Section::make($t('status'))->description($t('status_help'))->schema([
                    Toggle::make('options.panel_status')->label($t('panel_status'))->helperText($t('panel_status_help')),
                    View::make('simplify::embed.status-intro')->viewData(fn () => self::statusData($this->statusChecked)),
                    TextInput::make('options.status_host')->label($t('status_host'))
                        ->placeholder('status.example.com')
                        ->helperText(fn () => self::safely(fn () => StatusAddress::cloudflare(), false) ? $t('status_host_help_auto') : $t('status_host_help'))
                        ->maxLength(190)->extraInputAttributes(['class' => 'font-mono'])
                        ->dehydrateStateUsing(fn (?string $state) => strtolower(trim((string) $state)))
                        ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) use ($t) {
                            $host = strtolower(trim((string) $value));
                            if ($host !== '' && ! StatusAddress::allowed($host)) {
                                $fail($t('status_invalid'));
                            }
                        }),
                    View::make('simplify::embed.status')->viewData(fn () => self::statusData($this->statusChecked)),
                    // How the page of its own looks (/status and the own address); the list on other websites keeps Look.
                    TextInput::make('options.page_title')->label($t('page_title'))->helperText($t('page_title_help'))
                        ->placeholder(fn () => __('simplify::embed-list.title', ['name' => WebApp::name()]))->maxLength(EmbedOptions::PAGE_TITLE),
                    Grid::make(['default' => 1, 'sm' => 2])->schema([
                        Select::make('options.page_logo')->label($t('page_logo'))->live()->selectablePlaceholder(false)->required()->options([
                            'panel' => $t('page_logo_panel'),
                            'upload' => $t('page_logo_upload'),
                            'none' => $t('page_logo_none'),
                        ])->helperText(__('simplify::embed.settings.page_logo_help', ['page' => MenuPath::to('appearance', 'interface')])),
                        FileUpload::make('page_logo')->label($t('page_logo_file'))
                            ->visible(fn (Get $get) => $get('options.page_logo') === 'upload')
                            ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(512)
                            ->disk('local')->directory(EggLogo::DIRECTORY)->visibility('private')
                            // Pelican 1.0.1 only keeps a path the field's record holds; this form has none.
                            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === EmbedOptions::all()['page_logo_file'])
                            ->panelLayout('integrated')->imagePreviewHeight('64'),
                    ]),
                    Textarea::make('options.page_intro')->label($t('page_intro'))->helperText($t('page_intro_help'))
                        ->rows(3)->maxLength(EmbedOptions::PAGE_INTRO),
                ]),
            ],
            'alerts' => [
                Section::make($t('incidents'))->description($t('incidents_help'))->schema([
                    Grid::make(['default' => 1, 'sm' => 2])->schema([
                        TextInput::make('options.incident_after')->label($t('incident_after'))->helperText($t('incident_after_help'))
                            ->integer()->minValue(1)->maxValue(60)->required()->suffix($t('minutes')),
                        TextInput::make('options.banner_after')->label($t('banner_after'))->helperText($t('banner_after_help'))
                            ->integer()->minValue(0)->maxValue(1440)->required()->suffix($t('minutes')),
                    ]),
                    Toggle::make('options.planned_stops')->label($t('planned_stops'))->helperText($t('planned_stops_help')),
                    ViewField::make('incidents')->view('simplify::embed.incidents')->label($t('incidents_recent'))->helperText($t('incidents_recent_help'))
                        ->viewData(fn () => ['incidents' => self::safely(fn () => Incidents::recent(time(), 20), [])]),
                ]),
                Section::make($t('alerts'))->description($t('alerts_help'))->schema([
                    TextInput::make('webhook')->label($t('webhook'))->helperText($t('webhook_help'))
                        ->password()->autocomplete('new-password')->maxLength(250)
                        ->placeholder(fn () => ($saved = self::safely(fn () => Incidents::webhook(), '')) !== '' ? IncidentRules::hidden($saved).' · '.$t('webhook_saved') : 'https://discord.com/api/webhooks/…')
                        ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) use ($t) {
                            $url = trim((string) $value);
                            if ($url !== '' && ! IncidentRules::validWebhook($url)) {
                                $fail($t('webhook_invalid'));
                            }
                        }),
                    Toggle::make('remove_webhook')->label($t('webhook_remove'))
                        ->visible(fn () => self::safely(fn () => Incidents::webhook(), '') !== ''),
                    Actions::make([
                        Action::make('testWebhook')->label($t('webhook_test'))->icon('tabler-brand-discord')->color('gray')
                            ->action(fn () => $this->testWebhook()),
                    ]),
                    View::make('simplify::embed.feed')->visible(fn () => EmbedOptions::all()['feed']),
                    Toggle::make('options.bell')->label($t('bell'))->helperText($t('bell_help')),
                ]),
            ],
            default => [
                Section::make($t('servers'))->description($t('servers_help'))->schema([
                    ViewField::make('servers')->view('simplify::embed.order')->hiddenLabel()->helperText($t('order_help'))
                        ->viewData(fn () => ['servers' => self::choices(), 'pinned' => 'data.options.pinned']),
                    Hidden::make('options.pinned'),
                    Toggle::make('options.online_first')->label($t('online_first'))->helperText($t('online_first_help')),
                    Toggle::make('options.owners')->label($t('owners'))->helperText(__('simplify::embed.settings.owners_help', ['page' => __('simplify::embed.server.title')])),
                ]),
            ],
        }]);
    }

    /**
     * The table of Visibility: its rows and places with their names, and where else something leaves the panel.
     *
     * @return array{groups: list<array{label: string, rows: list<array{key: string, label: string, help: string, places: list<string>}>}>, places: array<string, array{label: string, help: string, url?: string}>, defaults: array<string, array<string, bool>>, also: list<array{text: string, url: string}>}
     */
    private static function shareData(): array
    {
        $t = fn (string $key, array $replace = []) => __('simplify::embed.share.'.$key, $replace);
        $help = ['join' => __('simplify::embed.settings.join_help'), 'uptime' => __('simplify::embed.settings.uptime_help'), 'about' => $t('own_help'), 'motd' => $t('own_help'),
            'incidents' => $t('incidents_help'), 'node' => $t('node_help', ['text' => __('simplify::embed-list.machine_down')]), 'upcoming' => __('simplify::embed.settings.upcoming_help')];
        $groups = [];
        foreach (Sharing::rows() as $row) {
            $core = $row['addon'] === '';
            $group = $core ? (in_array($row['key'], Sharing::INCIDENTS, true) ? __('simplify::embed.settings.incidents') : __('simplify::menu.groups.servers')) : $row['addon'];
            $groups[$group]['label'] = $group;
            $groups[$group]['rows'][] = ['key' => $row['key'], 'label' => $core ? ($row['key'] === 'incidents' ? __('simplify::embed.settings.incidents') : $t($row['key'])) : $row['label'], 'help' => $core ? ($help[$row['key']] ?? '') : $row['help'], 'places' => $row['places']];
        }
        $webhook = self::safely(fn () => Incidents::webhook(), '') !== '';
        $places = [
            Sharing::WEB => ['label' => __('simplify::menu.groups.website'), 'help' => $t('web_help')],
            Sharing::STATUS => ['label' => __('simplify::embed.settings.status'), 'help' => ''],
            Sharing::FEED => ['label' => __('simplify::embed.settings.feed'), 'help' => ''],
            Sharing::DISCORD => ['label' => 'Discord', 'help' => $t($webhook ? 'discord_help' : 'discord_none'), ...$webhook ? [] : ['url' => self::getUrl(['part' => 'alerts'], panel: 'admin')]],
        ];
        foreach (Sharing::addonPlaces() as $key => $place) {
            $places[$key] = ['label' => $place['label'], 'help' => $place['help'] !== '' ? $place['help'] : $place['addon']];
        }
        $also = [
            ['text' => $t('also_push'), 'url' => Settings::getUrl(['tab' => 'app'], panel: 'admin')],
            ['text' => $t('also_email'), 'url' => self::safely(fn () => AnnouncementResource::getUrl(panel: 'admin'), '')],
            ['text' => $t('also_dns'), 'url' => self::safely(fn () => AutomaticSubdomains::getUrl(panel: 'admin'), '')],
            ...app(AddonRegistry::class)->find('simplify-explain') === null ? [] : [['text' => $t('also_explain'), 'url' => Settings::addonUrl('simplify-explain')]],
        ];

        return ['groups' => array_values($groups), 'places' => $places, 'defaults' => Sharing::filled(Sharing::DEFAULTS), 'also' => $also];
    }

    /**
     * The servers on the website in their order on the list (position, then name).
     *
     * @return list<int>
     */
    private static function ordered(): array
    {
        $ids = EmbedServers::ids();
        $positions = array_map(fn (array $details) => $details['position'], EmbedDetails::many($ids));
        $names = Server::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
        $ids = array_values(array_filter($ids, fn (int $id) => isset($names[$id])));
        usort($ids, fn (int $a, int $b) => [$positions[$a] ?? PHP_INT_MAX, mb_strtolower((string) $names[$a])] <=> [$positions[$b] ?? PHP_INT_MAX, mb_strtolower((string) $names[$b])]);

        return $ids;
    }

    /**
     * Every server to pick from, by name, with the logo it gets on the website.
     *
     * @return list<array{id: int, name: string, logo: ?string}>
     */
    private static function choices(): array
    {
        $logos = EmbedOptions::all()['logos'];

        return Server::query()->with('egg')->orderBy('name')->limit(500)->get()
            ->map(fn (Server $server) => ['id' => (int) $server->id, 'name' => (string) $server->name, 'logo' => EggLogo::for($server, $logos)['url'] ?? null])
            ->values()->all();
    }

    /**
     * The eggs of the servers on the website, with the logo each gets without an upload.
     *
     * @return list<array{id: int, name: string, automatic: ?string, from: string}>
     */
    private static function eggs(): array
    {
        $eggs = [];
        foreach (Server::query()->with('egg')->whereIn('id', EmbedServers::ids())->get() as $server) {
            if (isset($eggs[(int) $server->egg_id]) || $server->getRelationValue('egg') === null) {
                continue;
            }
            $egg = $server->egg;
            $icon = (string) $egg->icon;
            $own = $icon !== '' ? $icon : null;
            $software = EggLogo::automatic($server);
            $eggs[(int) $egg->id] = [
                'id' => (int) $egg->id,
                'name' => (string) $egg->name,
                'automatic' => $own ?? ($software === null ? null : Assets::url($software)),
                'from' => $own !== null ? 'pelican' : ($software === null ? 'none' : 'software'),
            ];
        }
        usort($eggs, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));

        return $eggs;
    }

    /** @param  array{id: int, name: string, automatic: ?string, from: string}  $egg */
    private static function logoField(array $egg): FileUpload
    {
        $t = fn (string $key) => __('simplify::embed.settings.'.$key);

        return FileUpload::make('logos.'.$egg['id'])->label($egg['name'])->helperText($t('logo_'.$egg['from']))
            ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(512)
            ->disk('local')->directory(EggLogo::DIRECTORY)->visibility('private')
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === (EmbedOptions::all()['logos'][$egg['id']] ?? null))
            ->panelLayout('integrated')->panelAspectRatio('1:1')->imagePreviewHeight('64')
            ->removeUploadedFileButtonPosition('right top')->uploadProgressIndicatorPosition('center bottom')
            ->placeholder(svg('tabler-plus', 's-tile-plus')->toHtml().'<span class="fi-sr-only">'.e($t('logo_upload')).'</span>')
            ->extraFieldWrapperAttributes(['class' => 's-tile-field'])
            ->beforeContent(View::make('simplify::embed.logo-tile')->viewData(['url' => $egg['automatic'], 'label' => $t('logo_'.$egg['from'])]));
    }

    /**
     * What the status part shows: whether Simplify can set the address up (Cloudflare under Subdomains), the
     * always-on /status address, and how the own address answers. Without $ask an answer that is not remembered is
     * not asked for: the page says it is checking and asks once it shows.
     *
     * @return array{host: string, cloudflare: bool, domain: string, subdomains: string, always: string, waiting: bool, state: array{state: string, code: int, to: string, error: string}|null, message: string, rules: array{steps: list<string>, manual: string}|null, record: string, panel: string, wildcard: string}
     */
    private static function statusData(bool $ask = true): array
    {
        $host = EmbedOptions::all()['status_host'];
        $waiting = $host !== '' && ! $ask && ! self::safely(fn () => StatusAddress::known($host), true);
        $state = $host === '' || $waiting ? null : self::safely(fn () => StatusAddress::state($host), null);

        return [
            'host' => $host,
            'cloudflare' => self::safely(fn () => StatusAddress::cloudflare(), false),
            'domain' => (string) self::safely(fn () => SubdomainSettings::domain(), ''),
            'subdomains' => self::safely(fn () => AutomaticSubdomains::getUrl(panel: 'admin'), ''),
            // Empty while /status on the panel is off: then only the address of its own shows the page.
            'always' => EmbedOptions::all()['panel_status'] ? url('/status') : '',
            'waiting' => $waiting,
            'state' => $state,
            'message' => $state === null ? '' : StatusAddress::message($state, $host),
            'rules' => $state === null ? null : StatusAddress::rulesSteps($state, $host),
            'record' => $host === '' ? '' : StatusAddress::record($host),
            'panel' => StatusAddress::panelHost(),
            'wildcard' => StatusAddress::wildcard($host),
        ];
    }

    private static function safely(Closure $value, mixed $fallback): mixed
    {
        try {
            return $value();
        } catch (Throwable) {
            return $fallback;
        }
    }

    /** @return array<string, string> the servers on the website by short id, as saved */
    private static function servers(): array
    {
        return Server::query()->whereIn('id', EmbedServers::ids())->orderBy('name')->pluck('name', 'uuid_short')->all();
    }

    /**
     * The admin's own server groups from the overview, by id, with the short ids of their servers on the website.
     *
     * @return array<string, array{name: string, servers: list<string>}>
     */
    private static function groups(): array
    {
        $shown = Server::query()->whereIn('id', EmbedServers::ids())->pluck('uuid_short', 'uuid')->all();
        $groups = [];
        foreach (ServerGroups::clean(Preferences::get(user(), 'overview.groups'))['groups'] as $group) {
            $groups[$group['id']] = ['name' => $group['name'], 'servers' => array_values(array_intersect_key($shown, array_flip($group['servers'])))];
        }

        return $groups;
    }

    /** One server or one game shows the code at once: the first on the list is picked until another is chosen. */
    private function pickFirst(callable $set, callable $get): void
    {
        if ($get('code.show') === 'server' && ! array_key_exists((string) $get('code.server'), self::servers())) {
            $set('code.server', array_key_first(self::servers()));
        }
        if ($get('code.show') === 'game' && ! in_array($get('code.game'), ServerList::games(), true)) {
            $set('code.game', ServerList::games()[0] ?? null);
        }
        if ($get('code.show') === 'group' && ! array_key_exists((string) $get('code.group'), self::groups())) {
            $set('code.group', array_key_first(self::groups()));
        }
    }

    /** @return array{show: array<string, string>|null} */
    private function codeFor(Get $get): array
    {
        return ['show' => match ($get('code.show')) {
            'server' => filled($get('code.server')) ? ['server' => (string) $get('code.server')] : null,
            'game' => filled($get('code.game')) ? ['game' => (string) $get('code.game')] : null,
            'group' => (self::groups()[(string) $get('code.group')]['servers'] ?? []) !== [] ? ['servers' => self::groups()[(string) $get('code.group')]['servers']] : null,
            default => [],
        }];
    }

    /**
     * The note and Planned mark of each recent incident, as the incident list in the settings edits them.
     *
     * @return array<int, array{note: string, planned: bool}>
     */
    private static function incidentEdits(): array
    {
        $edits = [];
        foreach (self::safely(fn () => Incidents::recent(time(), 20), []) as $incident) {
            $edits[$incident['id']] = ['note' => (string) $incident['note'], 'planned' => $incident['planned']];
        }

        return $edits;
    }

    /** Sends a test to the typed webhook, else the saved one, and says how it went. */
    public function testWebhook(): void
    {
        abort_unless(self::canAccess(), 403);
        $t = fn (string $key, array $replace = []) => __('simplify::embed.settings.'.$key, $replace);
        $url = trim((string) data_get($this->data, 'webhook', ''));
        $url = $url !== '' ? $url : Incidents::webhook();
        if (! IncidentRules::validWebhook($url)) {
            Notification::make()->title($t($url === '' ? 'webhook_none' : 'webhook_invalid'))->warning()->send();

            return;
        }
        $error = Incidents::test($url);
        $error === null
            ? Notification::make()->title($t('webhook_test_sent'))->success()->send()
            : Notification::make()->title($t('webhook_test_failed'))->body($error)->warning()->send();
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $state = $this->form->getState();
        $before = EmbedOptions::all();
        // Only what this page holds; everything else stays as it is saved.
        $options = [...$before, ...(array) ($state['options'] ?? [])];
        if ($this->part === 'style') {
            $options['logos'] = $this->logos($before['logos'], (array) ($state['logos'] ?? []));
            // Own CSS: switched off is empty; what was not allowed is said once, then saved without it.
            $css = StatusCss::clean((string) ($state['options']['page_css'] ?? ''));
            $options['page_css'] = $css['css'];
            data_set($this->data, 'options.page_css', $css['css']);
            if ($css['removed'] !== []) {
                Notification::make()->title(__('simplify::embed.settings.page_css_removed'))->warning()
                    ->body(implode(' ', array_map(fn (string $kind) => __('simplify::embed.settings.page_css_'.$kind), $css['removed'])))->send();
            }
        }
        if ($this->part === 'status') {
            $options['page_logo_file'] = $this->pageLogo($before['page_logo_file'], $state['page_logo'] ?? null);
        }
        EmbedOptions::save($options);
        if ($this->part === 'servers') {
            $ids = array_values(array_unique(array_map('intval', array_values((array) ($state['servers'] ?? [])))));
            EmbedServers::replace($ids);
            EmbedDetails::order($ids);
        }
        if ($this->part === 'status') {
            $this->status($before['status_host'], EmbedOptions::all()['status_host']);
        }
        if ($this->part === 'alerts') {
            self::safely(fn () => Incidents::edit((array) ($state['incidents'] ?? [])), null);
            $webhook = trim((string) ($state['webhook'] ?? ''));
            if ($webhook !== '' || ! empty($state['remove_webhook'])) {
                Incidents::saveWebhook($webhook);
            }
            data_set($this->data, 'webhook', '');
            data_set($this->data, 'remove_webhook', false);
            data_set($this->data, 'incidents', self::incidentEdits());
        }
        Notification::make()->title(__('simplify::embed.saved'))->success()->send();
    }

    /** The status page's uploaded logo after this save; a replaced or removed upload is deleted. */
    private function pageLogo(string $saved, mixed $field): string
    {
        $file = is_array($field) ? (array_values($field)[0] ?? null) : $field;
        $file = is_string($file) && EggLogo::validUpload($file) ? $file : '';
        if ($saved !== '' && $saved !== $file && EggLogo::validUpload($saved)) {
            Storage::disk('local')->delete($saved);
        }

        return $file;
    }

    /**
     * The logos per egg after this save: the upload fields of the eggs on the page, and the saved logos of other eggs
     * as they were. A replaced or removed upload is deleted.
     *
     * @param  array<int, string>  $saved
     * @param  array<int|string, mixed>  $fields
     * @return array<int, string>
     */
    private function logos(array $saved, array $fields): array
    {
        $logos = $saved;
        foreach (self::eggs() as $egg) {
            $file = $fields[$egg['id']] ?? null;
            $file = is_array($file) ? (array_values($file)[0] ?? null) : $file;
            if (is_string($file) && EggLogo::validUpload($file)) {
                $logos[$egg['id']] = $file;
            } else {
                unset($logos[$egg['id']]);
            }
        }
        foreach (array_diff($saved, $logos) as $old) {
            if (EggLogo::validUpload($old)) {
                Storage::disk('local')->delete($old);
            }
        }

        return $logos;
    }

    /**
     * A new, changed or saved-again status address: with Cloudflare Simplify makes the record (and the SSL rule when
     * needed) and removes what it made for the old address; either way it checks the address and says how it went.
     */
    private function status(string $old, string $new): void
    {
        if ($old === '' && $new === '') {
            return;
        }
        $state = self::safely(fn () => StatusAddress::apply($old, $new), null);
        if ($state === null || $state['state'] === 'none') {
            return;
        }
        $notification = Notification::make()->title(__('simplify::embed.settings.state_'.$state['state']))
            ->body(StatusAddress::message($state, $new));
        $state['state'] === 'live' ? $notification->success()->send() : $notification->warning()->send();
    }
}
