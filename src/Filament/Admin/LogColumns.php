<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use Boquizo\FilamentLogViewer\Pages\ListLogs;
use Filament\Tables\Columns\Column;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Simplify\Core\Support\Legacy;

use function Livewire\on;

/**
 * Admin › Panel logs: the columns per log level have only an icon as their title (the log viewer's LevelColumn). Inside
 * Simplify the title also says the level in words (Jeroen 30-11, V67: lists have column titles on a computer), with
 * Pelican's own names, so the columns and "Sort by" (sort.js) say what they count. The legacy panel keeps the icons.
 */
final class LogColumns
{
    private const LEVELS = ['all', 'emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    private static bool $listening = false;

    /** @var array<string, int> */
    public static array $seen = [];

    public static function register(): void
    {
        if (self::$listening || ! class_exists(ListLogs::class) || ! function_exists('Livewire\on')) {
            return;
        }
        self::$listening = true;
        // Only once Laravel has booted: Livewire makes its event bus one shared object while it boots, and a listener
        // added before that goes to a bus nobody fires (a panel's plugins register before then). booted() runs the
        // callback at once if the app has already booted.
        app()->booted(function (): void {
            // Before the page draws its table: the table and its columns are built by then, their titles not yet drawn.
            on('render', function (mixed $component): void {
                self::$seen[is_object($component) ? $component::class : gettype($component)] = (self::$seen[is_object($component) ? $component::class : gettype($component)] ?? 0) + 1;
                if ($component instanceof ListLogs && ! Legacy::on()) {
                    self::name($component->getTable()->getColumns());
                }
            });
        });
    }

    /** Whether the listener is in place (for the smoke test's message). */
    public static function listening(): bool
    {
        return self::$listening;
    }

    /** @param  array<string, Column>  $columns */
    public static function name(array $columns): void
    {
        foreach ($columns as $name => $column) {
            if (! in_array(strtolower((string) $name), self::LEVELS, true)) {
                continue;
            }
            $icon = $column->getLabel();
            if ($icon instanceof Htmlable && str_contains($icon->toHtml(), 's-log-level-title')) {
                continue;
            }
            $word = e(self::word((string) $name));
            $column->label(new HtmlString('<span class="s-log-level-title">'.($icon instanceof Htmlable ? $icon->toHtml() : '').'<span>'.$word.'</span></span>'));
        }
    }

    /** The level in words, as Pelican names it on the column's tooltip. */
    public static function word(string $level): string
    {
        $level = strtolower($level);
        $key = $level === 'all' ? 'admin/log.total_logs' : 'admin/log.'.$level;
        $text = __($key);

        return is_string($text) && $text !== $key ? $text : ucfirst($level);
    }
}
