<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use Boquizo\FilamentLogViewer\Pages\ListLogs;
use Livewire\ComponentHook;
use Simplify\Core\Support\Legacy;

/**
 * Livewire's own hook for each component, just before it draws: on Admin › Panel logs, the level columns get their name
 * in words (LogColumns). Registered with Livewire::componentHook(), so it runs through Livewire's own render step.
 */
final class LogColumnsHook extends ComponentHook
{
    public static int $renders = 0;

    public function render(mixed ...$params): void
    {
        if (class_exists(ListLogs::class) && $this->component instanceof ListLogs && ! Legacy::on()) {
            self::$renders++;
            LogColumns::name($this->component->getTable()->getColumns());
        }
    }
}
