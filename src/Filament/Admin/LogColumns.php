<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use Boquizo\FilamentLogViewer\Pages\ListLogs;
use Filament\Tables\Columns\Column;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Simplify\Core\Support\Legacy;

/**
 * Admin › Panel logs: the columns per log level have only an icon as their title (the log viewer's LevelColumn). Inside
 * Simplify the title also says the level in words (Jeroen 30-11, V67: lists have column titles on a computer), with
 * Pelican's own names, so the columns and "Sort by" (sort.js) say what they count. The legacy panel keeps the icons.
 */
final class LogColumns
{
    /** @var array<int, mixed> */
    public static array $calls = [];

    private const LEVELS = ['all', 'emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    /**
     * At the top of a page, before its table is drawn (PanelsRenderHook::PAGE_START): on Panel logs, the level columns
     * get their name in words. The table and its columns are built by then, their titles not yet drawn. A render hook
     * rather than a Livewire event: the hook draws inside the page itself, so it works the same in every Livewire.
     *
     * @param  array<int, string>  $scopes
     */
    public static function pageStart(array $scopes = []): string
    {
        self::$calls[] = [$scopes, is_object($c = Livewire::current()) ? $c::class : null];
        if (! class_exists(ListLogs::class) || Legacy::on()) {
            return '';
        }
        foreach ($scopes as $scope) {
            if (is_string($scope) && is_a($scope, ListLogs::class, true)) {
                $page = Livewire::current();
                if ($page instanceof ListLogs) {
                    self::name($page->getTable()->getColumns());
                }
                break;
            }
        }

        return '';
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
