<?php

declare(strict_types=1);

namespace Simplify\Core\Embed\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * "Coming up" on the status page: the next Restart or Stop from the Schedules of the servers on the website, within a
 * day. Only which server, what and when reach the page; never the schedule's name or its other tasks.
 */
final class Upcoming
{
    /** How far ahead, in seconds. */
    public const WINDOW = 86400;

    /** At most this many rows. */
    public const SHOWN = 5;

    /** Pelican's power actions and what the page calls them: a Kill is a stop to a visitor. */
    public const ACTIONS = ['restart' => 'restart', 'stop' => 'stop', 'kill' => 'stop'];

    /**
     * @return list<array{server: string, name: string, action: string, at: int, when_online: bool}>
     */
    public static function list(int $now): array
    {
        $ids = EmbedServers::ids();
        if ($ids === []) {
            return [];
        }
        try {
            $rows = DB::table('schedules')
                ->join('tasks', 'tasks.schedule_id', '=', 'schedules.id')
                ->join('servers', 'servers.id', '=', 'schedules.server_id')
                ->whereIn('schedules.server_id', $ids)
                ->where('schedules.is_active', true)
                ->whereNotNull('schedules.next_run_at')
                ->where('tasks.action', 'power')
                ->whereIn('tasks.payload', array_keys(self::ACTIONS))
                ->get(['servers.uuid_short', 'servers.name', 'tasks.payload', 'tasks.time_offset', 'schedules.next_run_at', 'schedules.only_when_online'])
                ->map(fn ($row): array => [
                    'server' => (string) $row->uuid_short,
                    'name' => (string) $row->name,
                    'action' => (string) $row->payload,
                    'at' => Carbon::parse($row->next_run_at)->getTimestamp() + max(0, (int) $row->time_offset),
                    'when_online' => (bool) $row->only_when_online,
                ])->all();
        } catch (Throwable $error) {
            report($error);

            return [];
        }

        return self::pick($rows, $now);
    }

    /**
     * The soonest power task of each server within WINDOW, soonest first, at most SHOWN.
     *
     * @param  list<array{server: string, name: string, action: string, at: int, when_online: bool}>  $rows
     * @return list<array{server: string, name: string, action: string, at: int, when_online: bool}>
     */
    public static function pick(array $rows, int $now): array
    {
        $next = [];
        foreach ($rows as $row) {
            $action = self::ACTIONS[$row['action']] ?? null;
            if ($action === null || $row['at'] < $now || $row['at'] > $now + self::WINDOW) {
                continue;
            }
            $row = ['server' => $row['server'], 'name' => mb_substr($row['name'], 0, 80), 'action' => $action, 'at' => $row['at'], 'when_online' => $row['when_online']];
            if (! isset($next[$row['server']]) || $row['at'] < $next[$row['server']]['at']) {
                $next[$row['server']] = $row;
            }
        }
        usort($next, fn (array $a, array $b) => [$a['at'], $a['name']] <=> [$b['at'], $b['name']]);

        return array_slice(array_values($next), 0, self::SHOWN);
    }
}
