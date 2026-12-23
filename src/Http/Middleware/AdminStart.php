<?php

declare(strict_types=1);

namespace Simplify\Core\Http\Middleware;

use App\Filament\Admin\Pages\Dashboard;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Simplify\Core\Overview\AdminTree;
use Simplify\Core\Support\Legacy;
use Throwable;

/**
 * The address /admin for someone with a role: their own first page of the Admin menu, where the shield goes too, instead
 * of Pelican's welcome page about versions and donations (V71). Root admins and the legacy panel keep Pelican's page.
 */
final class AdminStart
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = user();
        if (! $request->isMethod('GET') || $user === null || $user->isRootAdmin() || Legacy::on() || ! $request->routeIs(self::dashboard())) {
            return $next($request);
        }
        try {
            $url = $user->canAccessPanel(Filament::getPanel('admin')) ? AdminTree::build()[0]['pages'][0]['url'] ?? null : null;
        } catch (Throwable) {
            $url = null;
        }

        return is_string($url) && rtrim($url, '/') !== rtrim($request->url(), '/') ? redirect($url) : $next($request);
    }

    private static function dashboard(): string
    {
        try {
            return Dashboard::getRouteName(Filament::getPanel('admin'));
        } catch (Throwable) {
            return 'filament.admin.pages.dashboard';
        }
    }
}
