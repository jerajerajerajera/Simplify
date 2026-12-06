<?php

declare(strict_types=1);

namespace Simplify\Core\Mail;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;
use Simplify\Core\Support\Assets;
use Simplify\Core\Support\Brand;
use Simplify\Core\Support\PanelSettings;
use Simplify\Core\WebApp\WebApp;
use Throwable;

/**
 * One look for every email of the panel (Settings › Emails): Pelican's, Filament's sign-in emails, the add-ons' and
 * Simplify's announcements. Laravel builds the first three from its mail components and the notification template;
 * Simplify puts its own in front of them (register()), so Pelican's files stay untouched and a new Pelican email gets
 * the look by itself. The announcement email draws the same top and bottom (mail/parts).
 */
final class MailLook
{
    /** The button colour when the panel has no accent of its own: the blue of the announcement email. */
    public const BLUE = '#2563eb';

    /**
     * The emails that can get a line of the admin's own above their text, by key. A class that is not there (an
     * add-on that is not installed, another Pelican version) is left out of the settings.
     */
    public const KINDS = [
        'account_created' => 'App\Notifications\AccountCreated',
        'added_to_server' => 'App\Notifications\AddedToServer',
        'removed_from_server' => 'App\Notifications\RemovedFromServer',
        'server_installed' => 'App\Notifications\ServerInstalled',
        'backup_completed' => 'App\Notifications\BackupCompleted',
        'reset_password' => 'Filament\Auth\Notifications\ResetPassword',
        'tickets' => 'Simplify\Hosting\Notifications\TicketMail',
    ];

    /** Laravel's mail theme: the style sheet written into each email (resources/views/mail/theme.blade.php). */
    public const THEME = 'simplify::mail.theme';

    /** The settings of this page, with their defaults in PanelSettings. */
    public const SETTINGS = ['mail_name', 'mail_picture', 'mail_colour', 'mail_colour_own', 'mail_footer', 'mail_extra'];

    /** The kind of the email being sent right now (KINDS), set while Laravel sends a notification. */
    private static ?string $sending = null;

    /**
     * Settings that are not saved yet, for the preview and the test email on the settings page.
     *
     * @var array<string, mixed>|null
     */
    private static ?array $draft = null;

    /** Puts Simplify's mail components and theme in front of Laravel's. Runs in the service provider's register(). */
    public static function register(Application $app): void
    {
        $components = dirname(__DIR__, 2).'/resources/views/mail-components';
        $paths = array_values(array_unique([$components, ...(array) config('mail.markdown.paths', [])]));
        config(['mail.markdown.paths' => $paths, 'mail.markdown.theme' => self::THEME]);
        // Laravel reads the paths once, when the renderer is first made; if something made it already, it gets them now.
        if ($app->resolved(Markdown::class)) {
            $markdown = $app->make(Markdown::class);
            $markdown->loadComponentsFrom($paths);
            $markdown->theme(self::THEME);
        }
        // The notification template (MailMessage), in front of Laravel's own. After Laravel's registration, which
        // was earlier, so prepending puts this one first.
        $app->afterResolving('view', fn ($view) => $view->prependNamespace('notifications', dirname(__DIR__, 2).'/resources/views/mail/notifications'));
        if ($app->resolved('view')) {
            $app->make('view')->prependNamespace('notifications', dirname(__DIR__, 2).'/resources/views/mail/notifications');
        }
    }

    /** Which email is being sent, so its own line (Settings › Emails, Own text per email) can be added. */
    public static function boot(): void
    {
        Event::listen(NotificationSending::class, function (NotificationSending $event): void {
            self::$sending = $event->channel === 'mail' ? self::kindOf($event->notification) : null;
        });
        Event::listen(NotificationSent::class, fn () => self::$sending = null);
        Event::listen(NotificationFailed::class, fn () => self::$sending = null);
    }

    public static function kindOf(object $notification): ?string
    {
        foreach (self::KINDS as $kind => $class) {
            if ($notification instanceof $class) {
                return $kind;
            }
        }

        return null;
    }

    /**
     * The kinds of email this panel sends, for the settings: key => label.
     *
     * @return array<string, string>
     */
    public static function kinds(): array
    {
        $kinds = [];
        foreach (self::KINDS as $kind => $class) {
            if (class_exists($class)) {
                $kinds[$kind] = (string) __('simplify::mail.kinds.'.$kind);
            }
        }

        return $kinds;
    }

    /**
     * Runs $run with settings that are not saved yet (the settings page's preview and test email), then goes back.
     *
     * @template T
     *
     * @param  array<string, mixed>  $draft
     * @param  callable(): T  $run
     * @return T
     */
    public static function with(array $draft, callable $run, ?string $kind = null): mixed
    {
        [$before, $sending] = [self::$draft, self::$sending];
        self::$draft = array_intersect_key(PanelSettings::check($draft + PanelSettings::all()), array_flip(self::SETTINGS));
        self::$sending = $kind;
        try {
            return $run();
        } finally {
            [self::$draft, self::$sending] = [$before, $sending];
        }
    }

    /**
     * Everything an email's top, button and bottom need.
     *
     * @return array{name: string, picture: string, icon: string, logo: ?string, accent: string, on_accent: string, footer: string, extra: string, host: string}
     */
    public static function current(): array
    {
        $settings = self::$draft ?? self::settings();
        $name = trim((string) $settings['mail_name']) ?: WebApp::name();
        $logo = null;
        try {
            $file = Brand::logoFile(PanelSettings::get('brand_logo'));
            $logo = $file === null ? null : url('/simplify/brand/'.$file);
        } catch (Throwable) {
        }
        $picture = $settings['mail_picture'] === 'logo' && $logo === null ? 'icon' : (string) $settings['mail_picture'];
        $accent = self::accent($settings);
        $host = (string) parse_url(url('/'), PHP_URL_HOST);
        $footer = trim((string) $settings['mail_footer']);

        return [
            'name' => $name,
            'picture' => $picture,
            'icon' => WebApp::icon(192)[0],
            'logo' => $logo,
            'accent' => $accent,
            'on_accent' => self::onAccent($accent),
            'footer' => $footer !== '' ? $footer : (string) __('simplify::mail.footer', ['panel' => $name, 'host' => $host]),
            'extra' => self::$sending === null ? '' : trim((string) ($settings['mail_extra'][self::$sending] ?? '')),
            'host' => $host,
        ];
    }

    /** @return array<string, mixed> */
    public static function settings(): array
    {
        try {
            return array_intersect_key(PanelSettings::all(), array_flip(self::SETTINGS));
        } catch (Throwable) {
            return array_intersect_key(PanelSettings::check([]), array_flip(self::SETTINGS));
        }
    }

    /**
     * The button colour: the panel's accent, the colour of the theme for everyone (an add-on such as Themes) or the
     * admin's own. Without one of those, blue.
     *
     * @param  array<string, mixed>  $settings
     */
    public static function accent(array $settings): string
    {
        $panel = PanelSettings::get('accent') ?: self::BLUE;

        return match ($settings['mail_colour'] ?? 'accent') {
            'theme' => self::themeAccent() ?? $panel,
            'own' => $settings['mail_colour_own'] ?: $panel,
            default => $panel,
        };
    }

    /** The colour an add-on gives for emails (Addon::mailAccent), such as the theme for everyone; a later add-on wins. */
    public static function themeAccent(): ?string
    {
        $colours = app(AddonRegistry::class)->collect(fn (Addon $addon) => method_exists($addon, 'mailAccent') ? [$addon->mailAccent()] : []);
        $colours = array_values(array_filter($colours, fn ($colour) => is_string($colour) && preg_match('/^#[0-9a-fA-F]{6}$/', $colour) === 1));

        return $colours === [] ? null : strtolower(end($colours));
    }

    /** Dark text on a light accent (Simplify's pastels), white on a dark one, by the colour's relative luminance. */
    public static function onAccent(string $hex): string
    {
        $channel = function (string $part): float {
            $value = hexdec($part) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };
        $hex = ltrim($hex, '#');
        $luminance = 0.2126 * $channel(substr($hex, 0, 2)) + 0.7152 * $channel(substr($hex, 2, 2)) + 0.0722 * $channel(substr($hex, 4, 2));

        // Where white and near-black have the same contrast against the colour.
        return $luminance > 0.179 ? '#111118' : '#ffffff';
    }

    /**
     * An email's Markdown without Livewire's markers. Rendered while a Livewire page renders (the example on Settings ›
     * Emails), every @if and @foreach of the template leaves "<!--[if BLOCK]><![endif]-->" at the start of a line, so
     * Markdown read "# Hello" behind it as HTML and the whole email as one paragraph (K-B131).
     */
    public static function unmark(string $markdown): string
    {
        return (string) preg_replace('/<!--\[if (?:END)?BLOCK\]><!\[endif\]-->/', '', $markdown);
    }

    /**
     * The email's picture written into its HTML as a data: address, for the example on the settings page: its frame has
     * no origin of its own, so a picture from the panel's address can stay empty there (K-B131). Real emails keep the
     * address.
     */
    public static function inlinePictures(string $html): string
    {
        $look = self::current();
        $swap = [];
        foreach (['icon' => self::iconData(), 'logo' => self::logoData()] as $key => $data) {
            if ($data !== null && is_string($look[$key]) && $look[$key] !== '') {
                $swap['src="'.e($look[$key]).'"'] = 'src="'.$data.'"';
                $swap['src="'.$look[$key].'"'] = 'src="'.$data.'"';
            }
        }

        return $swap === [] ? $html : strtr($html, $swap);
    }

    /** The picture "Icon" as a data: address: the admin's own app icon, else Simplify's. */
    private static function iconData(): ?string
    {
        try {
            $own = Brand::logoFile(PanelSettings::get('app_icon'));
            if ($own !== null) {
                $png = function_exists('imagecreatefromstring') ? WebApp::ownIconPng(192) : null;

                return $png !== null ? self::data($png, 'image/png') : self::fileData(Brand::path($own));
            }

            return self::fileData(Assets::path('app-icon-192.png'));
        } catch (Throwable) {
            return null;
        }
    }

    /** The picture "Logo" (Settings › Look) as a data: address. */
    private static function logoData(): ?string
    {
        try {
            $own = Brand::logoFile(PanelSettings::get('brand_logo'));

            return $own === null ? null : self::fileData(Brand::path($own));
        } catch (Throwable) {
            return null;
        }
    }

    private static function fileData(?string $path): ?string
    {
        if ($path === null || ! is_file($path) || filesize($path) > 2_000_000) {
            return null;
        }
        $type = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png', 'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', default => null,
        };

        return $type === null ? null : self::data((string) file_get_contents($path), $type);
    }

    private static function data(string $bytes, string $type): ?string
    {
        return $bytes === '' ? null : 'data:'.$type.';base64,'.base64_encode($bytes);
    }

    /**
     * The admin's own line as it was typed. Laravel reads an email's lines as Markdown, so "[text](address)" would be a
     * link and "![](address)" a picture from another site: everything but letters, digits and spaces is written as a
     * character reference, which shows as itself in the HTML part and the plain-text part. One paragraph.
     */
    public static function literal(string $text): string
    {
        $line = trim(implode(' ', array_map('trim', preg_split('/\r\n|\r|\n/', mb_scrub($text)) ?: [])));

        return (string) preg_replace_callback('/[^\p{L}\p{N} ]/u', fn (array $match): string => '&#'.mb_ord($match[0]).';', $line);
    }
}
