<?php

declare(strict_types=1);

namespace Simplify\Core\Filament\Admin;

use App\Models\Node;
use App\Models\Server;
use Closure;
use Filament\Tables\Table;
use Throwable;

/**
 * Pelican's lists that ask something outside the panel before they can be drawn. Admin › Servers asks each server's
 * state from its node (one request per server, kept 15 seconds) and Admin › Nodes each node's health from Wings;
 * until the last answer was in, a click in the menu showed nothing. Such a list now loads after its page: the page
 * and its buttons show at once, the rows follow under Filament's spinner with one line that says what it waits for
 * (Jeroen 29-11; Admin › Plugins works this way since K-B110, PluginFeeds). While Pelican still knows every answer
 * the rows come with the page, as before.
 */
final class SlowLists
{
    public const SERVERS = 'App\\Filament\\Admin\\Resources\\Servers\\Pages\\ListServers';

    public const NODES = 'App\\Filament\\Admin\\Resources\\Nodes\\Pages\\ListNodes';

    /** The most servers whose answers are looked up to decide; a longer list waits for its rows anyway. */
    public const LIMIT = 200;

    /** Table::configureUsing: Pelican's Servers and Nodes tables load after the page while an answer is not known. */
    public static function table(Table $table): void
    {
        $page = $table->getLivewire();
        $list = match (true) {
            is_a($page, self::SERVERS) => 'servers',
            is_a($page, self::NODES) => 'nodes',
            default => null,
        };
        if ($list !== null) {
            self::wait($table, fn (): bool => self::pending($list), (string) __('simplify::push.asking_nodes'));
        }
    }

    /**
     * A table that loads after its page while $pending says so, with $label under Filament's spinner
     * (components.css, [data-simplify-wait]).
     *
     * @param  Closure(): bool  $pending
     */
    public static function wait(Table $table, Closure $pending, string $label): void
    {
        // Filament does not escape these values: the label is escaped here (a CSS string inside an HTML attribute).
        $label = addcslashes($label, "'\\\n");
        $table->deferLoading($pending)
            ->extraAttributes(['data-simplify-wait' => '', 'style' => e("--s-wait-label: '".$label."'")], merge: true);
    }

    /** Whether drawing the list would ask a node now; never stops the page. */
    public static function pending(string $list): bool
    {
        try {
            return self::unknown(self::keys($list), fn (string $key): bool => cache()->has($key));
        } catch (Throwable $error) {
            report($error);

            return false;
        }
    }

    /**
     * Where Pelican keeps the answers this list needs: a server's state (Server::retrieveStatus; a server that is
     * installing or suspended is not asked) and a node's system information (Node::systemInformation).
     *
     * @return list<string>
     */
    public static function keys(string $list): array
    {
        if ($list === 'servers' && class_exists(Server::class)) {
            $servers = Server::query()->whereNull('status')->limit(self::LIMIT + 1)->pluck('uuid')->all();

            return self::serverKeys(array_map(strval(...), $servers));
        }
        if ($list === 'nodes' && class_exists(Node::class)) {
            return array_map(fn (mixed $id): string => 'nodes.'.$id.'.system_information', Node::query()->pluck('id')->all());
        }

        return [];
    }

    /**
     * @param  list<string>  $uuids
     * @return list<string>
     */
    public static function serverKeys(array $uuids): array
    {
        return array_map(fn (string $uuid): string => 'servers.'.$uuid.'.status', $uuids);
    }

    /**
     * True when one of the answers is not known, or when there are more than can be looked up.
     *
     * @param  list<string>  $keys
     * @param  callable(string): bool  $known
     */
    public static function unknown(array $keys, callable $known): bool
    {
        if (count($keys) > self::LIMIT) {
            return true;
        }
        foreach ($keys as $key) {
            if (! $known($key)) {
                return true;
            }
        }

        return false;
    }
}
