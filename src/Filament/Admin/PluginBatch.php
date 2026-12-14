<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use App\Jobs\Plugin\UpdatePlugin;
use App\Models\Plugin;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Simplify\Core\Push\PluginUpdates;
use Throwable;

/**
 * Several plugin updates at once on Pelican's Plugins page (Jeroen 14-12): a checkbox on each plugin with an update
 * and "Update selected", and "Update all" in the title bar from two updates on (as Update all on the Eggs page).
 * Each update is Pelican's own (its UpdatePlugin job, the same as the Update in a row), queued one after another and
 * Simplify first, so an add-on always finds the core it needs; the bell tells when each one is done. Simplify
 * downloads nothing itself.
 */
final class PluginBatch
{
    /** Update all and Update selected: an arrow up in a circle, as Update all on the Eggs page (Egg Updates). */
    public const ICON = 'tabler-circle-arrow-up';

    /** Table::configureUsing: the checkboxes and both buttons on Pelican's Plugins table. */
    public static function table(Table $table): void
    {
        if (! is_a($table->getLivewire(), CategoryFilter::PAGE) || ! class_exists(UpdatePlugin::class)) {
            return;
        }
        $table
            ->checkIfRecordIsSelectableUsing(fn (Plugin $record): bool => self::updatable($record))
            ->pushToolbarActions([self::updateAll(), self::updateSelected()]);
    }

    private static function updateAll(): Action
    {
        return Action::make('simplify_update_all')
            ->label(fn () => __('simplify::push.update_all'))
            ->extraAttributes(['class' => 'ps-plugin-batch-button'])
            ->icon(self::ICON)
            ->color('success')
            ->visible(fn (): bool => count(self::available()) > 1)
            ->requiresConfirmation()
            ->modalIcon(self::ICON)
            ->modalHeading(fn () => __('simplify::push.update_heading'))
            ->modalDescription(fn () => __('simplify::push.update_description'))
            ->modalContent(fn () => self::summary(self::available()))
            ->modalSubmitActionLabel(fn () => __('simplify::push.update'))
            ->action(fn () => self::start(self::available()));
    }

    private static function updateSelected(): BulkAction
    {
        return BulkAction::make('simplify_update_selected')
            ->label(fn () => __('simplify::push.update_selected'))
            ->extraAttributes(['class' => 'ps-plugin-batch-button'])
            ->icon(self::ICON)
            ->color('success')
            ->visible(fn (): bool => self::available() !== [])
            ->requiresConfirmation()
            ->modalIcon(self::ICON)
            ->modalHeading(fn () => __('simplify::push.update_heading'))
            ->modalDescription(fn () => __('simplify::push.update_description'))
            ->modalContent(fn (Collection $records) => self::summary(self::only($records)))
            ->modalSubmitActionLabel(fn () => __('simplify::push.update'))
            ->deselectRecordsAfterCompletion()
            ->action(fn (Collection $records) => self::start(self::only($records)));
    }

    /** Whether the signed-in admin may update this plugin and there is an update for it. */
    public static function updatable(Plugin $plugin): bool
    {
        try {
            // Only an answer Pelican already has: drawing the buttons never asks a feed, so the list still comes
            // after the page while a feed is not known (K-B110, PluginFeeds).
            if ((string) ($plugin->update_url ?? '') !== '' && ! cache()->has(PluginFeeds::key((string) $plugin->id))) {
                return false;
            }

            return (bool) user()?->can('update', $plugin) && $plugin->isUpdateAvailable();
        } catch (Throwable $error) {
            report($error);

            return false;
        }
    }

    /** @return array<string, Plugin> plugin id => plugin, every plugin the admin can update now */
    public static function available(): array
    {
        /** @var array<string, Plugin> $plugins */
        $plugins = once(function (): array {
            $plugins = [];
            foreach (Plugin::query()->get() as $plugin) {
                if (self::updatable($plugin)) {
                    $plugins[(string) $plugin->id] = $plugin;
                }
            }

            return $plugins;
        });

        return $plugins;
    }

    /**
     * The chosen plugins that still have an update the admin may start; the rest is left out.
     *
     * @param  Collection<int, Plugin>  $records
     * @return array<string, Plugin>
     */
    private static function only(Collection $records): array
    {
        $plugins = [];
        foreach ($records as $plugin) {
            if ($plugin instanceof Plugin && self::updatable($plugin)) {
                $plugins[(string) $plugin->id] = $plugin;
            }
        }

        return $plugins;
    }

    /** @param  array<string, Plugin>  $plugins */
    private static function summary(array $plugins): View
    {
        $rows = [];
        foreach (self::order(array_keys($plugins)) as $id) {
            $plugin = $plugins[$id];
            $rows[] = ['name' => (string) $plugin->name, 'from' => (string) $plugin->version, 'to' => PluginUpdates::latest($plugin)];
        }

        return view('simplify::partials.plugin-batch', ['rows' => $rows]);
    }

    /** @param  array<string, Plugin>  $plugins */
    private static function start(array $plugins): void
    {
        $user = user();
        if ($plugins === [] || ! $user instanceof User) {
            Notification::make()->title(__('simplify::push.update_none'))->warning()->send();

            return;
        }
        self::queue(array_keys($plugins), $user);
        Notification::make()
            ->title(__('simplify::push.update_started'))
            ->body(__('simplify::push.update_started_body'))
            ->success()
            ->send();
    }

    /**
     * Pelican's own update job for each plugin, one after another (one composer and one build at a time, also with
     * several queue workers). The job reports its own success or error in the bell and never fails the chain.
     *
     * @param  list<string>  $ids
     */
    public static function queue(array $ids, User $user): void
    {
        $jobs = array_map(fn (string $id) => new UpdatePlugin($user, $id), self::order($ids));
        if (count($jobs) === 1) {
            dispatch($jobs[0]);

            return;
        }
        if ($jobs !== []) {
            Bus::chain($jobs)->dispatch();
        }
    }

    /**
     * Simplify first, so an add-on that needs the new core finds it; the others in the order given, each once.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function order(array $ids): array
    {
        $ids = array_values(array_unique(array_map('strval', $ids)));
        $core = array_values(array_filter($ids, fn (string $id): bool => $id === 'simplify'));

        return [...$core, ...array_values(array_filter($ids, fn (string $id): bool => $id !== 'simplify'))];
    }
}
