<?php

declare(strict_types=1);

namespace Simplify\Core\Support;

use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Simplify\Core\Filament\Admin\Pages\Settings;
use Simplify\Core\Push\Push;
use Throwable;

/**
 * Maintenance mode (Settings › General): the panel's own pages show a maintenance page to everyone except root admins
 * and roles with the permission "bypass maintenance" (People › Roles). Only the panels close: signing in, Wings, the
 * API and the status page keep working. Separate from `php artisan down`, which still closes everything as before.
 */
final class Maintenance
{
    /** The role permission that lets someone use the panel during maintenance: Pelican names it "<prefix> <model>". */
    public const PERMISSION = 'bypass maintenance';

    /** Adds the permission to People › Roles (Pelican 1.0.0-beta.20 and later know custom permissions). */
    public static function registerPermission(): void
    {
        try {
            if (method_exists(Role::class, 'registerCustomPermissions')) {
                Role::registerCustomPermissions(['maintenance' => ['bypass']]);
            }
            if (method_exists(Role::class, 'registerCustomModelIcon')) {
                Role::registerCustomModelIcon('maintenance', 'tabler-tools');
            }
        } catch (Throwable) {
        }
    }

    /** Whether the panel is in maintenance now. At the expected end with "Turn off automatically" it turns off here. */
    public static function on(): bool
    {
        if (! PanelSettings::get('maintenance')) {
            return false;
        }
        $until = self::until();
        if ($until !== null && PanelSettings::get('maintenance_auto_off') && $until->isPast()) {
            self::end();

            return false;
        }

        return true;
    }

    /** The expected end, or null when there is none. */
    public static function until(): ?CarbonImmutable
    {
        $until = PanelSettings::get('maintenance_until');
        if (! is_string($until) || $until === '') {
            return null;
        }
        try {
            return CarbonImmutable::parse($until, (string) config('app.timezone', 'UTC'));
        } catch (Throwable) {
            return null;
        }
    }

    /** The message on the maintenance page: the admin's own, or the standard one. */
    public static function message(?string $locale = null): string
    {
        $message = trim((string) PanelSettings::get('maintenance_message'));

        return $message !== '' ? $message : (string) __('simplify::maintenance.message_default', [], $locale);
    }

    /** Root admins and anyone whose role has "bypass maintenance" use the panel as normal. */
    public static function canPass(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        try {
            return $user->isRootAdmin() || $user->can(self::PERMISSION);
        } catch (Throwable) {
            return $user->isRootAdmin();
        }
    }

    /**
     * The bar over every page for whoever passes while maintenance is on, with "Turn off" for root admins. Empty when maintenance is off.
     */
    public static function bar(): string
    {
        try {
            $user = user();
            if (! self::on() || ! self::canPass($user)) {
                return '';
            }
            // Root admins turn it off right here, as with the switch under Settings › General.
            $settings = $user?->isRootAdmin() ? route('simplify.maintenance.off') : null;

            return view('simplify::maintenance-bar', [
                'until' => self::until(),
                'autoOff' => (bool) PanelSettings::get('maintenance_auto_off'),
                'settings' => $settings,
            ])->render();
        } catch (Throwable $error) {
            report($error);

            return '';
        }
    }

    /** Turns maintenance off at its expected end, once, and tells the root admins. */
    private static function end(): void
    {
        if (! SafeCache::add('simplify.maintenance.ended.'.PanelSettings::get('maintenance_until'), true, 3600)) {
            return;
        }
        try {
            PanelSettings::save(['maintenance' => false]);
        } catch (Throwable $error) {
            report($error);

            return;
        }
        try {
            $url = Settings::getUrl(['tab' => 'maintenance'], panel: 'admin');
        } catch (Throwable) {
            $url = null;
        }
        foreach (User::role(Role::ROOT_ADMIN)->get() as $admin) {
            try {
                $locale = $admin->language ?: config('app.locale');
                $title = (string) __('simplify::maintenance.ended', [], $locale);
                $body = (string) __('simplify::maintenance.ended_body', [], $locale);
                $admin->notifyNow(Notification::make()->title($title)->body($body)->success()
                    ->viewData(['simplify_push' => true])
                    ->actions($url ? [Action::make('open')->label(__('simplify::maintenance.open_settings', [], $locale))->url($url)] : [])
                    ->toDatabase());
                Push::send([$admin], 'updates', ['title' => $title, 'body' => $body, 'url' => $url, 'tag' => 'maintenance-ended']);
            } catch (Throwable $error) {
                report($error);
            }
        }
    }
}
