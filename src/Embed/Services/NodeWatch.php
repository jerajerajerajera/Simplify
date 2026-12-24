<?php

declare(strict_types=1);

namespace Simplify\Core\Embed\Services;

use Illuminate\Support\Facades\DB;

/**
 * Whether the nodes behind the servers on the website answer, from one minute to the next. A node that does not answer
 * leaves the state of its servers unknown, so without this nobody was told that a whole node went away (K-B186).
 */
final class NodeWatch
{
    /** The last look at each node, in the embed's settings table; never in the public list. */
    public const KEY = 'node_looks';

    /**
     * Notes who answers now and gives each node's stretch, as Uptime does for a server (IncidentRules::nodeLook).
     *
     * @param  array<int, bool>  $answers  node id => Wings answered; a node in maintenance is left out
     * @return array<int, array{online: bool, since: int, seen: bool, looked: int, away: ?int}>
     */
    public static function look(array $answers, int $now): array
    {
        if ($answers === []) {
            return [];
        }
        $before = json_decode((string) DB::table(EmbedOptions::TABLE)->where('key', self::KEY)->value('value'), true);
        $before = is_array($before) ? $before : [];
        $looks = [];
        foreach ($answers as $id => $answered) {
            $looks[$id] = IncidentRules::nodeLook(is_array($before[$id] ?? null) ? $before[$id] : null, $answered, $now);
        }
        // A node left out now (maintenance) keeps its last look; nodeLook() starts again once that is too old.
        DB::table(EmbedOptions::TABLE)->updateOrInsert(['key' => self::KEY], ['value' => json_encode($looks + $before)]);

        return $looks;
    }
}
