<?php

declare(strict_types=1);

namespace Simplify\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Simplify\Core\Support\Legacy;
use Symfony\Component\HttpFoundation\Response;

/**
 * The people of a server stand under Sharing in the server menu (V71). Pelican calls that page Users and has no way in
 * for its title, so on a server's pages its own text gets the name of the menu; in the legacy panel it stays Users.
 */
final class SharingName
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Legacy::on()) {
            // Read once first: adding a line to a file that is not loaded would leave out the rest of it.
            trans('server/user.title');
            app('translator')->addLines(['server/user.title' => __('simplify::dashboard.ui.sharing')], app()->getLocale());
        }

        return $next($request);
    }
}
