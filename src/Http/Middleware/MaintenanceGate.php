<?php

declare(strict_types=1);

namespace Simplify\Core\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Simplify\Core\Support\Maintenance;
use Simplify\Core\Support\PanelSettings;
use Simplify\Core\WebApp\WebApp;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Maintenance mode on every panel page: who cannot pass (Maintenance::canPass) gets the maintenance page instead. Signing
 * in and out stays open, so anyone who may pass can get in. Wings, the API and the status page do not use the panels'
 * middleware, so they keep working.
 */
final class MaintenanceGate
{
    public function handle(Request $request, Closure $next): mixed
    {
        try {
            if (! Maintenance::on() || self::open($request) || Maintenance::canPass(user())) {
                return $next($request);
            }
        } catch (Throwable $error) {
            // A broken check never closes the panel.
            report($error);

            return $next($request);
        }

        return self::page($request);
    }

    /** Filament's own sign-in pages (sign in, sign out, password reset, two-factor) on every panel. */
    private static function open(Request $request): bool
    {
        return $request->routeIs('filament.*.auth.*');
    }

    private static function page(Request $request): Response
    {
        $until = Maintenance::until();
        $user = user();
        try {
            $app = Filament::getPanel('app');
            $login = $user === null ? $app->getLoginUrl() : null;
            $logout = $user !== null ? $app->getLogoutUrl() : null;
        } catch (Throwable) {
            $login = $logout = null;
        }
        $headers = ['Cache-Control' => 'no-store'];
        if ($until !== null && $until->isFuture()) {
            $headers['Retry-After'] = (string) max(60, (int) now()->diffInSeconds($until, true));
        }

        return response()->view('simplify::maintenance', [
            'name' => WebApp::name(),
            'message' => Maintenance::message(),
            'until' => $until,
            'countdown' => $until !== null && (bool) PanelSettings::get('maintenance_countdown'),
            'user' => $user,
            'login' => $login,
            'logout' => $logout,
            // A Livewire update from a page that was open when maintenance started: Livewire shows the answer in a frame,
            // which reloads the whole tab into the maintenance page.
            'livewire' => $request->hasHeader('X-Livewire'),
        ], 503, $headers);
    }
}
