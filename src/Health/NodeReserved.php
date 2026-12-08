<?php

declare(strict_types=1);

namespace Simplify\Core\Health;

/**
 * What the servers on a node have reserved (the sum of their RAM, CPU and disk limits) against the node's limit with
 * overallocation, for the node card under Health. Same sums as Pelican's Node::isViable(): limit × (1 + overallocate
 * %), and a limit of 0 or an overallocate of -1 means no limit. That, not live use, decides whether a new server
 * fits (Khion's "no room", 8-12).
 */
final class NodeReserved
{
    /** Health key => node and server column. */
    public const RESOURCES = ['memory' => 'memory', 'cpu' => 'cpu', 'disk' => 'disk'];

    /** From this share of the limit the line turns orange; over the limit red. */
    public const NEARLY_FULL = 90;

    /**
     * Pure: per resource what is reserved and the limit, in bytes for RAM and disk and in % for CPU. limit is null
     * without a limit.
     *
     * @param  array<string, int|float|string|null>  $node  memory, memory_overallocate, cpu, cpu_overallocate, disk, disk_overallocate
     * @param  array<string, int|float|string|null>  $servers  memory, cpu, disk the node's servers have together (MB, %, MB)
     * @return array<string, array{reserved: float, limit: ?float, state: string}>
     */
    public static function of(array $node, array $servers): array
    {
        $result = [];
        foreach (self::RESOURCES as $key => $column) {
            // Pelican keeps RAM and disk in MiB; the card shows bytes like its live numbers.
            $unit = $column === 'cpu' ? 1 : 1048576;
            $limit = (float) ($node[$column] ?? 0);
            $over = (float) ($node[$column.'_overallocate'] ?? 0);
            $reserved = max(0.0, (float) ($servers[$column] ?? 0)) * $unit;
            $total = $limit <= 0 || $over < 0 ? null : floor($limit * (1 + $over / 100)) * $unit;
            $share = $total === null || $total <= 0 ? 0 : $reserved / $total * 100;
            $result[$key] = [
                'reserved' => $reserved,
                'limit' => $total,
                'state' => $total === null ? 'healthy' : ($share > 100 ? 'critical' : ($share >= self::NEARLY_FULL ? 'warning' : 'healthy')),
            ];
        }

        return $result;
    }
}
