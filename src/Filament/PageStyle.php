<?php

declare(strict_types=1);

namespace Simplify\Core\Filament;

use App\Models\Server;
use Filament\Facades\Filament;
use Simplify\Core\Filament\Admin\AdminTop;

/** The one page style (V73, resources/css/page.css): which pages have it. */
final class PageStyle
{
    /** An admin or account page inside Simplify (never in the legacy panel), or a page of a server; not the overview. */
    public static function on(): bool
    {
        if (Filament::getCurrentPanel()?->getId() === 'server') {
            return user() !== null && Filament::getTenant() instanceof Server;
        }

        return AdminTop::here();
    }
}
