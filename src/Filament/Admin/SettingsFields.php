<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use App\Notifications\MailTested;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification as Notifications;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Simplify\Core\Announcements\Services\Email;
use Simplify\Core\Mail\MailLook;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\Brand;
use Simplify\Core\Support\Maintenance;
use Simplify\Core\Support\MenuPath;
use Simplify\Core\Support\PanelSettings;
use Simplify\Core\WebApp\WebApp;
use Throwable;

/** The settings sections, shared by the settings page and the setup wizard so both ask the same thing the same way. */
final class SettingsFields
{
    private const T = 'simplify::settings.';

    /** Ready-made accent colours, soft enough for buttons with dark text in light and dark mode. */
    public const PASTELS = [
        'rose' => '#f4a6b8', 'coral' => '#f39c8f', 'peach' => '#f7b98b', 'butter' => '#f2d67e', 'sage' => '#b5cf9a', 'mint' => '#9ed9b5',
        'aqua' => '#8fd3d1', 'sky' => '#94c9ef', 'periwinkle' => '#a9b4f2', 'lavender' => '#c3a8ee', 'lilac' => '#e0a8e0',
    ];

    /** Help for everyone on the panel. Hosting details (billing, client area) come from the Simplify Hosting add-on. */
    public static function support(): Section
    {
        return Section::make(__(self::T.'profile.support'))->schema([
            TextInput::make('support_url')->hiddenLabel()->maxLength(255)
                ->regex(PanelSettings::SUPPORT_URL)->placeholder('https://example.com/support')
                ->helperText(__(self::T.'profile.support_help')),
        ]);
    }

    /**
     * Maintenance mode: closes the panel's pages for everyone except root admins and roles with "bypass maintenance".
     * The countdown and turning off by itself need an expected end, so they wait for one.
     */
    public static function maintenance(): Section
    {
        $m = 'simplify::maintenance.';
        $noEnd = fn (Get $get) => blank($get('maintenance_until'));
        $needsEnd = fn (string $help) => fn (Get $get) => blank($get('maintenance_until')) ? __($m.'needs_until') : __($m.$help);

        return Section::make(__($m.'heading'))->description(__($m.'help'))->schema([
            Toggle::make('maintenance')->label(__($m.'on'))->helperText(__($m.'on_help')),
            Textarea::make('maintenance_message')->label(__($m.'message'))->helperText(__($m.'message_help'))
                ->placeholder(fn () => Maintenance::message())->maxLength(500)->rows(2)->autosize(),
            DateTimePicker::make('maintenance_until')->label(__($m.'until'))->helperText(__($m.'until_help'))
                ->seconds(false)->timezone(user()?->timezone ?: (string) config('app.timezone', 'UTC'))->live(),
            Toggle::make('maintenance_countdown')->label(__($m.'countdown'))->helperText($needsEnd('countdown_help'))->disabled($noEnd),
            Toggle::make('maintenance_auto_off')->label(__($m.'auto_off'))->helperText($needsEnd('auto_off_help'))->disabled($noEnd),
        ]);
    }

    public static function startPage(): Section
    {
        return Section::make(__(self::T.'start.heading'))->schema([
            Radio::make('start_page')->hiddenLabel()->required()
                ->options(['overview' => __(self::T.'start.overview'), 'pelican' => __(self::T.'start.pelican')])
                ->descriptions(['overview' => __(self::T.'start.overview_help'), 'pelican' => __(self::T.'start.pelican_help')]),
        ]);
    }

    /** Friends mode: everyone signed in sees every server's card; opening one still needs Pelican's access. */
    public static function visibility(): Section
    {
        return Section::make(__(self::T.'general.visibility'))->schema([
            Toggle::make('friends_mode')->label(__(self::T.'general.friends_mode'))
                ->helperText(__(self::T.'general.friends_mode_help')),
        ]);
    }

    /** Health: from which share a node's CPU, RAM or storage is high (yellow) and critical (red); the bars and states follow. */
    public static function health(): Section
    {
        $percent = fn (string $key, int $min, int $max) => TextInput::make($key)->label(__(self::T.'general.'.$key))
            ->helperText(__(self::T.'general.'.$key.'_help'))->integer()->minValue($min)->maxValue($max)->suffix('%')->required();

        return Section::make(__(self::T.'general.health'))->description(__(self::T.'general.health_help'))->collapsible()->collapsed()->columns(['sm' => 2])->schema([
            $percent('load_warning', 1, 99),
            $percent('load_critical', 2, 100)->gt('load_warning'),
            View::make('simplify::partials.load-limits')->columnSpanFull(),
        ]);
    }

    /** Setup only: picks friends mode for the panel's audience. Not stored; friends mode itself is the setting. */
    public static function panelType(): Section
    {
        return Section::make(__(self::T.'general.panel_type'))->description(__(self::T.'general.panel_type_help'))->schema([
            Radio::make('panel_type')->hiddenLabel()->dehydrated(false)->live()
                ->options(['friends' => __(self::T.'general.panel_friends'), 'hosting' => __(self::T.'general.panel_hosting')])
                ->descriptions(['friends' => __(self::T.'general.panel_friends_help'), 'hosting' => __(self::T.'general.panel_hosting_help')])
                ->afterStateUpdated(fn (?string $state, Set $set) => $set('friends_mode', $state === 'friends')),
        ]);
    }

    /**
     * The Look: the accent colour, then the name and logo, then the name's style, with one preview beside them that
     * stays in view while they scroll. Without a logo the top bar shows the name, so "what shows" only asks with one.
     *
     * The setup and Settings › Appearance show the same Look: colour, name and logo (V53), with the logo's size and
     * what shows (K-B123) and the name's style (K-B141), so nothing set in the setup is out of reach afterwards.
     */
    public static function look(): Section
    {
        $hasLogo = fn (Get $get) => self::previewUrl($get('brand_logo')) !== null;

        return Section::make(__(self::T.'appearance.look'))->columns(['lg' => 3])->extraAttributes(['class' => 's-look'])->schema([
            Group::make([
                self::heading('appearance.colours'),
                ViewField::make('accent')->view('simplify::fields.accent')->label(__(self::T.'appearance.accent'))
                    // With a theme for everyone (Themes), that theme sets the colours: say so, instead of a colour that seems
                    // to do nothing (stable check, K-B148).
                    ->helperText(fn () => __(self::T.(MailLook::themeAccent() !== null ? 'appearance.accent_theme' : 'appearance.accent_help')))->rules(['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'])
                    ->viewData(['pastels' => self::PASTELS]),
                Toggle::make('server_colours')->label(__(self::T.'appearance.server_colours'))
                    ->helperText(__(self::T.'appearance.server_colours_help')),
                Toggle::make('seasonal')->label(__(self::T.'appearance.seasonal'))
                    ->helperText(__(self::T.'appearance.seasonal_help')),
                // Everyone in the dark look, for a panel built around a dark picture (tester Markus, 14-12).
                Toggle::make('always_dark')->label(__(self::T.'appearance.always_dark'))
                    ->helperText(__(self::T.'appearance.always_dark_help')),
                self::heading('appearance.brand'),
                Grid::make(['sm' => 2])->schema([
                    Group::make([
                        TextInput::make('brand_name')->label(__(self::T.'appearance.brand_name'))
                            ->placeholder(fn () => (string) config('app.name'))->maxLength(40)
                            ->helperText(__(self::T.'appearance.brand_name_help')),
                        Toggle::make('pelican_suffix')->label(__(self::T.'appearance.pelican_suffix')),
                    ]),
                    Group::make([
                        self::image('brand_logo', 'appearance.logo', 'appearance.logo_help'),
                        ViewField::make('logo_height')->view('simplify::fields.logo-size')->label(__(self::T.'appearance.logo_size'))
                            ->rules(['required', 'integer', 'min:16', 'max:64'])->visible($hasLogo)
                            ->viewData(fn (Get $get) => ['image' => self::previewUrl($get('brand_logo'))]),
                    ])->extraAttributes(['class' => 's-look-logo']),
                ]),
                self::chips('brand_show', 'appearance.show', 'logo,text,both', 'appearance.shows.', live: true)->visible($hasLogo),
                ViewField::make('brand_font')->view('simplify::fields.brand-style')->label(__(self::T.'appearance.text_style'))
                    ->rules(['required', 'in:'.implode(',', array_keys(Brand::FONTS))])
                    ->viewData(['fallback' => (string) config('app.name')])
                    ->visible(fn (Get $get) => ! $hasLogo($get) || $get('brand_show') !== 'logo'),
                // The name's style itself, set by the field above.
                Hidden::make('brand_weight')->rules(['required', 'integer', 'in:400,500,600,700,800,900']),
                Hidden::make('brand_colour')->rules(['required', 'in:solid,accent,gradient']),
                Hidden::make('brand_colour1')->rules(['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']),
                Hidden::make('brand_colour2')->rules(['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']),
                Hidden::make('brand_effect')->rules(['required', 'in:plain,glow,shadow']),
                Hidden::make('brand_spacing')->rules(['required', 'integer', 'in:'.implode(',', Brand::SPACINGS)]),
                Hidden::make('brand_uppercase')->rules(['boolean']),
            ])->columnSpan(['lg' => 2])->extraAttributes(['class' => 's-look-fields']),
            View::make('simplify::partials.look-preview')->viewData(fn (Get $get) => [
                'fallback' => (string) config('app.name'),
                'image' => self::previewUrl($get('brand_logo')),
            ]),
        ]);
    }

    /** The installed app on a phone: its icons and whether it may send notifications. */
    public static function app(): Section
    {
        return Section::make(__(self::T.'appearance.app'))->description(__(self::T.'appearance.app_help'))->schema([
            self::image('app_icon', 'appearance.app_icon', 'appearance.app_icon_help', 'icon')->imageCropAspectRatio('1:1'),
            self::image('app_favicon', 'appearance.app_favicon', 'appearance.app_favicon_help', 'favicon')->imageCropAspectRatio('1:1')->acceptedFileTypes(['image/png', 'image/webp']),
            self::image('app_badge', 'appearance.app_badge', 'appearance.app_badge_help', 'badge')->acceptedFileTypes(['image/png']),
            Toggle::make('push')->label(__(self::T.'general.push_on'))->helperText(__(self::T.'general.push_help')),
            Group::make([
                self::preview('icon', fn (Get $get) => ['icon' => self::appIcon($get)]),
                self::preview('badge', fn (Get $get) => [
                    'icon' => self::appIcon($get),
                    'image' => self::previewUrl($get('app_badge')) ?? WebApp::badge(),
                ]),
            ])->extraAttributes(['class' => 's-preview-row']),
        ]);
    }

    /**
     * Email: how every email of the panel looks (MailLook), beside an example that follows the fields; Pelican's own
     * sentences stay Pelican's.
     */
    public static function emails(): Section
    {
        $m = 'simplify::mail.';
        $colours = MailLook::themeAccent() !== null || PanelSettings::get('mail_colour') === 'theme' ? 'accent,theme,own' : 'accent,own';
        $chips = function (string $name, string $label, string $values, string $labels) use ($m): ViewField {
            $options = [];
            foreach (explode(',', $values) as $value) {
                $options[$value] = __($m.$labels.'.'.$value);
            }

            return ViewField::make($name)->view('simplify::fields.chips')->label(__($m.$label))
                ->rules(['required', 'in:'.$values])->viewData(['options' => $options, 'live' => true]);
        };

        return Section::make(__($m.'heading'))->description(__($m.'help'))->columns(['lg' => 2])->extraAttributes(['class' => 's-mail-settings'])->schema([
            Group::make([
                TextInput::make('mail_name')->label(__($m.'name'))->helperText(__($m.'name_help'))->maxLength(40)
                    ->placeholder(fn () => WebApp::name())->live(onBlur: true),
                $chips('mail_picture', 'picture', 'icon,logo,none', 'pictures')->helperText(__($m.'picture_help')),
                $chips('mail_colour', 'colour', $colours, 'colours'),
                ColorPicker::make('mail_colour_own')->label(__($m.'colour_own'))->regex('/^#[0-9a-fA-F]{6}$/')->live(onBlur: true)
                    ->visible(fn (Get $get) => $get('mail_colour') === 'own'),
                Textarea::make('mail_footer')->label(__($m.'footer_label'))->helperText(__($m.'footer_help'))->maxLength(300)->rows(2)->autosize()
                    ->placeholder(fn () => __($m.'footer', ['panel' => WebApp::name(), 'host' => (string) parse_url(url('/'), PHP_URL_HOST)]))
                    ->live(onBlur: true),
                Actions::make([
                    Action::make('simplifyMailTest')->label(__($m.'test'))->icon('tabler-send')->color('gray')
                        ->action(fn ($livewire) => self::sendTestMail((array) ($livewire->data ?? []))),
                ]),
                View::make('simplify::partials.mail-help')->viewData(['text' => __($m.'test_help')]),
            ]),
            View::make('simplify::partials.mail-preview')->viewData(fn (Get $get) => [
                'html' => self::mailPreview([
                    'mail_name' => $get('mail_name'), 'mail_picture' => $get('mail_picture'), 'mail_colour' => $get('mail_colour'),
                    'mail_colour_own' => $get('mail_colour_own'), 'mail_footer' => $get('mail_footer'), 'mail_extra' => (array) $get('mail_extra'),
                ]),
            ]),
        ]);
    }

    /** A line of one's own per kind of email: long and seldom needed, so folded under the rest (V72). */
    public static function emailTexts(): Section
    {
        return Section::make(__('simplify::mail.own_text'))->description(__('simplify::mail.own_text_help'))->collapsible()->collapsed()->schema(array_map(
            fn (string $kind, string $label) => Textarea::make('mail_extra.'.$kind)->label($label)->maxLength(PanelSettings::MAIL_LINE)
                ->rows(1)->autosize()->live(onBlur: true),
            array_keys(MailLook::kinds()),
            MailLook::kinds(),
        ));
    }

    /** The example email beside the fields: Pelican's "Added to a server" with what the fields say now, not saved yet. */
    public static function mailPreview(array $draft): string
    {
        try {
            // The picture goes into the example itself: its frame has no origin of its own (K-B131).
            return MailLook::with(self::draft($draft), fn () => MailLook::inlinePictures((string) (new MailMessage)
                ->greeting(trans('mail.greeting', ['name' => user()->username ?? 'admin']))
                ->line(trans('mail.added_to_server.body'))
                ->line(trans('mail.added_to_server.server_name', ['name' => 'Survival']))
                ->action(trans('mail.added_to_server.action'), url('/'))
                ->render()), 'added_to_server');
        } catch (Throwable $error) {
            report($error);

            return '';
        }
    }

    /** Pelican's test email to the admin who asks, with what the page says now (also before Save). */
    public static function sendTestMail(array $state): void
    {
        $user = user();
        if ($user === null || ! $user->isRootAdmin()) {
            return;
        }
        // With Laravel's "log" mail driver the test email goes to the panel's log: a way to try the look before the mail
        // server is set up, so it is sent and the message says where it went (K-B132).
        $logged = Email::logsOnly((string) config('mail.default'));
        if (! $logged && ! Email::available()) {
            Notification::make()->title(__('simplify::mail.test_no_mail', ['page' => MenuPath::to('system', 'email')]))->danger()->send();

            return;
        }
        try {
            MailLook::with(self::draft($state), fn () => Notifications::sendNow($user, new MailTested($user)));
            Notification::make()->title($logged ? __('simplify::mail.test_logged') : __('simplify::mail.test_sent', ['email' => $user->email]))->success()->send();
        } catch (Throwable $error) {
            report($error);
            Notification::make()->title(__('simplify::mail.test_failed'))->body($error->getMessage())->danger()->send();
        }
    }

    /**
     * The email settings from a form's state, as PanelSettings would save them.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function draft(array $state): array
    {
        $draft = array_intersect_key($state, array_flip(MailLook::SETTINGS));
        foreach (['mail_name', 'mail_colour_own', 'mail_footer'] as $text) {
            if (array_key_exists($text, $draft)) {
                $draft[$text] = trim((string) $draft[$text]) ?: null;
            }
        }
        if (isset($draft['mail_colour_own'])) {
            $draft['mail_colour_own'] = strtolower($draft['mail_colour_own']);
        }

        return $draft;
    }

    /** The banners people uploaded for their servers, to remove one that should not be there. Settings page only. */
    public static function banners(): Section
    {
        return Section::make(__(self::T.'appearance.banners'))->description(__(self::T.'appearance.banners_help'))->collapsible()->collapsed()->schema([
            View::make('simplify::partials.server-banners'),
        ]);
    }

    /** Settings only: what the setup does, beside a real button to run it again. */
    public static function setupAgain(): Section
    {
        return Section::make(__(self::T.'general.setup'))->schema([
            View::make('simplify::partials.setup-again'),
        ]);
    }

    /**
     * A row of small buttons to pick one of a few values, such as a font or a logo height.
     *
     * @param  ?string  $labels  translation prefix for each value, or null to show the value in pixels
     */
    private static function chips(string $name, string $label, string $values, ?string $labels, bool $live = false): ViewField
    {
        $options = [];
        foreach (explode(',', $values) as $value) {
            $options[$value] = $labels === null ? $value.' px' : __(self::T.$labels.$value);
        }

        return ViewField::make($name)->view('simplify::fields.chips')->label(__(self::T.$label))
            ->rules(['required', 'in:'.$values])->viewData(['options' => $options, 'live' => $live]);
    }

    private static function heading(string $label): View
    {
        return View::make('simplify::partials.look-heading')->viewData(['label' => __(self::T.$label)]);
    }

    /**
     * A small square upload with a "+", after a tile for what is used without an upload (the Simplify icon), if
     * there is one. An upload is the choice; the tile removes it again (upload-tile.blade.php).
     */
    private static function image(string $name, string $label, string $help, ?string $default = null): FileUpload
    {
        $upload = FileUpload::make($name)->live()->label(__(self::T.$label))->helperText(__(self::T.$help))
            ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(1024)
            ->disk('local')->directory(Brand::DIRECTORY)->visibility('private')
            // Pelican 1.0.1 only keeps a path the field's record holds; this form has none, so name the saved image.
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === PanelSettings::get($name))
            ->panelLayout('integrated')->panelAspectRatio('1:1')->imagePreviewHeight('64')
            ->removeUploadedFileButtonPosition('right top')->uploadProgressIndicatorPosition('center bottom')
            ->placeholder(svg('tabler-plus', 's-tile-plus')->toHtml().'<span class="fi-sr-only">'.e(__(self::T.'appearance.upload')).'</span>')
            ->extraFieldWrapperAttributes(['class' => 's-tile-field']);

        return $default === null ? $upload : $upload->beforeContent(View::make('simplify::partials.upload-tile')->viewData(['kind' => $default]));
    }

    /** A small picture of where an app image ends up: a phone's home screen or Android's status bar. */
    private static function preview(string $kind, callable $data): View
    {
        return View::make('simplify::partials.image-preview')->columnSpanFull()
            ->viewData(fn (Get $get) => ['kind' => $kind, 'name' => WebApp::name()] + $data($get));
    }

    private static function appIcon(Get $get): string
    {
        return self::previewUrl($get('app_icon')) ?? Assets::url('app-icon-192.png');
    }

    /** The image in an upload field: a fresh upload before saving, or the saved file. */
    private static function previewUrl(mixed $state): ?string
    {
        // Filament hands a single upload over as the file itself; (array) would turn that object into its properties.
        foreach (is_array($state) ? $state : [$state] as $file) {
            // A fresh upload can arrive as Livewire's "livewire-file:" reference instead of the file itself.
            if (is_string($file) && TemporaryUploadedFile::canUnserialize($file)) {
                $file = TemporaryUploadedFile::unserializeFromLivewireRequest($file);
            }
            if ($file instanceof TemporaryUploadedFile) {
                try {
                    return $file->temporaryUrl();
                } catch (Throwable) {
                    // A disk without temporary addresses: the small image itself (the field takes at most 1 MB).
                    try {
                        return 'data:'.$file->getMimeType().';base64,'.base64_encode((string) $file->get());
                    } catch (Throwable) {
                        return null;
                    }
                }
            }
            if (is_string($file) && ($name = Brand::logoFile($file)) !== null) {
                return url('/simplify/brand/'.$name);
            }
        }

        return null;
    }
}
