<?php

declare(strict_types=1);

namespace Simplify\Core\Http\Controllers;

use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Simplify\Core\Support\PanelSettings;

/**
 * "Turn off" in the maintenance bar: turns maintenance mode off at once and goes back to the page it was clicked on.
 * Root admins only, as the switch under Settings › General. It used to link to that page, where it did nothing more.
 */
final class MaintenanceController
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isRootAdmin(), 403);
        PanelSettings::save(['maintenance' => false]);
        Notification::make()->title(__('simplify::maintenance.ended'))->success()->send();

        return redirect()->back(fallback: url('/'));
    }
}
