<?php

declare(strict_types=1);

namespace Simplify\Core\Health;

/**
 * One node of Host health as the rows on admin › Health show it: the same numbers and units as the node card on the
 * overview (dashboard.js hostValue, hostReserved, rateLabel), worked out here because that page is drawn on the server.
 * Pure: the words stay in the view.
 */
final class NodeRows
{
    private const GB = 1073741824;

    private const MB = 1048576;

    /**
     * @param  array<string, mixed>  $node  one entry of HostHealth's nodes
     * @param  array{0: int, 1: int}  $limits  [yellow from, red from] in %
     * @return array{reporting: bool, metrics: array<string, array{value: string, percent: ?float, load: string, reserved: ?array{amount: string, limit: ?string, state: string}}>, rate: string, traffic: string}
     */
    public static function of(array $node, array $limits): array
    {
        $metrics = [];
        foreach (['cpu' => null, 'memory' => 'memory', 'disk' => 'disk'] as $kind => $field) {
            $percent = self::percent($kind, $node);
            $metrics[$kind] = [
                'value' => $percent === null ? '—' : ($kind === 'cpu' ? number_format($percent, 1, '.', '').'%' : self::pair((float) $node[$field.'_used'], (float) $node[$field.'_total'])),
                'percent' => $percent === null ? null : min(100.0, max(0.0, $percent)),
                'load' => $percent === null ? '' : HostHealth::loadState($percent, $limits),
                'reserved' => self::reserved($kind, $node['reserved'][$kind] ?? null),
            ];
        }
        $rx = $node['network_rx_per_second'] ?? null;
        $tx = $node['network_tx_per_second'] ?? null;
        $rxTotal = $node['network_rx_bytes'] ?? null;
        $txTotal = $node['network_tx_bytes'] ?? null;

        return [
            'reporting' => $metrics['memory']['percent'] !== null,
            'metrics' => $metrics,
            'rate' => is_numeric($rx) && is_numeric($tx) ? '↓ '.self::bytes((float) $rx).'/s / ↑ '.self::bytes((float) $tx).'/s' : '—',
            'traffic' => is_numeric($rxTotal) && is_numeric($txTotal) ? '↓ '.self::bytes((float) $rxTotal).' / ↑ '.self::bytes((float) $txTotal) : '—',
        ];
    }

    /** @param  array<string, mixed>  $node */
    private static function percent(string $kind, array $node): ?float
    {
        if ($kind === 'cpu') {
            return is_numeric($node['cpu_percent'] ?? null) ? (float) $node['cpu_percent'] : null;
        }
        $used = $node[$kind.'_used'] ?? null;
        $total = $node[$kind.'_total'] ?? null;

        return is_numeric($used) && is_numeric($total) && (float) $total > 0 ? (float) $used / (float) $total * 100 : null;
    }

    /** "6.8 / 19.3 GB", or in MB below one GB: as memoryLabel in dashboard.js. */
    public static function pair(float $used, float $total): string
    {
        $gb = max($used, $total) >= self::GB;
        $number = fn (float $value) => $gb ? number_format($value / self::GB, 1, '.', '') : (string) round($value / self::MB);

        return $number($used).' / '.$number($total).($gb ? ' GB' : ' MB');
    }

    /** As trafficBytes in dashboard.js. */
    public static function bytes(float $value): string
    {
        return match (true) {
            $value < 0 || ! is_finite($value) => '—',
            $value >= self::GB => number_format($value / self::GB, 1, '.', '').' GB',
            $value >= self::MB => number_format($value / self::MB, 1, '.', '').' MB',
            $value >= 1024 => number_format($value / 1024, 1, '.', '').' KB',
            default => round($value).' B',
        };
    }

    /**
     * As hostReserved in dashboard.js: the amount and the limit in one unit; limit null without one.
     *
     * @return array{amount: string, limit: ?string, state: string}|null
     */
    public static function reserved(string $kind, mixed $reserved): ?array
    {
        if (! is_array($reserved) || ! is_numeric($reserved['reserved'] ?? null)) {
            return null;
        }
        $amount = (float) $reserved['reserved'];
        $limit = is_numeric($reserved['limit'] ?? null) ? (float) $reserved['limit'] : null;
        $state = (string) ($reserved['state'] ?? 'healthy');
        if ($kind === 'cpu') {
            return ['amount' => round($amount).'%', 'limit' => $limit === null ? null : round($limit).'%', 'state' => $state];
        }
        $gb = max($amount, $limit ?? 0) >= self::GB;
        $number = fn (float $value) => $gb ? number_format($value / self::GB, 1, '.', '') : (string) round($value / self::MB);
        $suffix = $gb ? ' GB' : ' MB';

        return ['amount' => $number($amount).($limit === null ? $suffix : ''), 'limit' => $limit === null ? null : $number($limit).$suffix, 'state' => $state];
    }
}
