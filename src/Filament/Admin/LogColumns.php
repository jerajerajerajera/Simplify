<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use Filament\Tables\Columns\Column;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Admin › Panel logs: the columns per log level have only an icon as their title (the log viewer's LevelColumn). Inside
 * Simplify the title also says the level in words (Jeroen 30-11, V67: lists have column titles on a computer), with
 * Pelican's own names, so the columns and "Sort by" (sort.js) say what they count. The legacy panel keeps the icons.
 * LogColumnsHook applies it just before the page draws.
 */
final class LogColumns
{
    private const LEVELS = ['all', 'emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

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
