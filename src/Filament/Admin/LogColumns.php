<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use Boquizo\FilamentLogViewer\Tables\Columns\LevelColumn;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Simplify\Core\Support\Legacy;

/**
 * Admin › Panel logs: the columns per log level have only an icon as their title. Inside Simplify the title also says
 * the level in words (Jeroen 30-11, V67: lists have column titles on a computer), with Pelican's own names, so the
 * columns and "Sort by" (sort.js) say what they count. The legacy panel keeps Pelican's icons.
 */
final class LogColumns
{
    public static function register(): void
    {
        if (! class_exists(LevelColumn::class)) {
            return;
        }
        LevelColumn::configureUsing(function (LevelColumn $column): void {
            if (Legacy::on()) {
                return;
            }
            $word = self::word($column->getName());
            $icon = $column->getLabel();
            $column->label($icon instanceof Htmlable
                ? new HtmlString('<span class="s-log-level-title">'.$icon->toHtml().'<span>'.e($word).'</span></span>')
                : $word);
        });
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
