<?php

declare(strict_types=1);

namespace Simplify\Core\Subdomains\Services;

use Illuminate\Support\Facades\DB;
use Simplify\Core\Subdomains\Models\Subdomain;
use Throwable;

/**
 * What a root admin fills in on the Automatic subdomains page. The Cloudflare token is stored encrypted and
 * never sent back to the browser.
 */
final class Settings
{
    public const TABLE = 'simplify_core_subdomain_settings';

    public const HOST = '/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i';

    public const ZONE = '/^[a-f0-9]{32}$/';

    /** What the records in Cloudflare were made for: domain|game address|zone. */
    private const MADE_FOR = 'made_for';

    private const OLD_ZONES = 'old_zones';

    /** A left zone the token cannot reach any more is tried for a week. */
    private const KEEP_OLD_ZONE = 7 * 86400;

    private const DEFAULTS = [
        'domain' => '',
        'target' => '',
        'port_min' => 25565,
        'port_max' => 25600,
        'zone_id' => '',
    ];

    /** @var array<string, string>|null */
    private static ?array $rows = null;

    /** @return array{domain: string, target: string, port_min: int, port_max: int, zone_id: string, has_token: bool} */
    public static function all(): array
    {
        $rows = self::rows();

        return [
            'domain' => $rows['domain'] ?? self::DEFAULTS['domain'],
            'target' => $rows['target'] ?? self::DEFAULTS['target'],
            'port_min' => (int) ($rows['port_min'] ?? self::DEFAULTS['port_min']),
            'port_max' => (int) ($rows['port_max'] ?? self::DEFAULTS['port_max']),
            'zone_id' => $rows['zone_id'] ?? self::DEFAULTS['zone_id'],
            'has_token' => ($rows['token'] ?? '') !== '',
        ];
    }

    /**
     * The shared game address with the port, such as play.example.com:25566, when the port is forwarded there.
     *
     * @param  array{target: string, port_min: int, port_max: int}|null  $settings  all() when null
     */
    public static function gameAddress(int $port, ?array $settings = null): ?string
    {
        $settings ??= self::all();

        return $settings['target'] !== '' && $port >= $settings['port_min'] && $port <= $settings['port_max'] ? $settings['target'].':'.$port : null;
    }

    public static function domain(): string
    {
        return self::all()['domain'];
    }

    /**
     * Saves the addresses. A typed token replaces the saved one, an empty token keeps it and $removeToken deletes it.
     *
     * @param  array{domain?: ?string, target?: ?string, port_min: int|string, port_max: int|string, zone_id?: ?string, token?: ?string}  $input  already validated
     */
    public static function save(array $input, bool $removeToken = false): void
    {
        $values = [
            'domain' => strtolower(trim((string) ($input['domain'] ?? ''))),
            'target' => strtolower(trim((string) ($input['target'] ?? ''))),
            'port_min' => (string) (int) $input['port_min'],
            'port_max' => (string) (int) $input['port_max'],
            'zone_id' => strtolower(trim((string) ($input['zone_id'] ?? ''))),
        ];
        $token = trim((string) ($input['token'] ?? ''));
        if ($removeToken) {
            $values['token'] = '';
        } elseif ($token !== '') {
            $values['token'] = encrypt($token);
        }

        self::$rows = null;
        $old = self::all();
        DB::transaction(function () use ($values, $old) {
            if (self::fingerprint($values) !== self::fingerprint($old)) {
                $values += self::leaving($old['zone_id'], $values['zone_id']);
                // Made for the old addresses: not shown as working until tick() has made them again (K-B163).
                Subdomain::query()->where('status', Subdomain::ACTIVE)->update(['status' => Subdomain::PENDING, 'message' => '']);
            }
            foreach ($values as $key => $value) {
                DB::table(self::TABLE)->updateOrInsert(['key' => $key], ['value' => $value]);
            }
        });
        self::$rows = null;
    }

    /** Whether the records in Cloudflare were made for another domain, game address or zone than the saved ones. */
    public static function changed(): bool
    {
        return (self::rows()[self::MADE_FOR] ?? '') !== self::fingerprint(self::all());
    }

    /** Every server had its turn with the saved addresses. */
    public static function markMade(): void
    {
        self::put(self::MADE_FOR, self::fingerprint(self::all()));
    }

    /**
     * Zones that were left, with the servers whose records may still be there. Never the zone in use.
     *
     * @return array<string, array{until: int, uuids: list<string>}>
     */
    public static function oldZones(): array
    {
        $zones = json_decode(self::rows()[self::OLD_ZONES] ?? '', true);
        $zones = is_array($zones) ? $zones : [];
        unset($zones[self::all()['zone_id']]);

        return $zones;
    }

    /** @param  array<string, array{until: int, uuids: list<string>}>  $zones */
    public static function keepOldZones(array $zones): void
    {
        self::put(self::OLD_ZONES, (string) json_encode($zones));
    }

    /**
     * Notes the zone that is left behind, so tick() can remove its records once the new ones work.
     *
     * @return array<string, string>
     */
    private static function leaving(string $zone, string $new): array
    {
        if ($zone === '' || $zone === $new) {
            return [];
        }
        $zones = self::oldZones();
        $uuids = [...($zones[$zone]['uuids'] ?? []), ...Subdomain::query()->pluck('server_uuid')->all()];
        $zones[$zone] = ['until' => time() + self::KEEP_OLD_ZONE, 'uuids' => array_slice(array_values(array_unique($uuids)), 0, 1500)];

        return [self::OLD_ZONES => (string) json_encode($zones)];
    }

    /** @param  array<string, mixed>  $settings */
    private static function fingerprint(array $settings): string
    {
        return $settings['domain'].'|'.$settings['target'].'|'.$settings['zone_id'];
    }

    private static function put(string $key, string $value): void
    {
        DB::table(self::TABLE)->updateOrInsert(['key' => $key], ['value' => $value]);
        self::$rows = null;
    }

    /** @return array{0: string, 1: string} the token and zone ID, or empty strings when no token is saved */
    public static function credentials(): array
    {
        $rows = self::rows();
        if (($rows['token'] ?? '') === '') {
            return ['', ''];
        }

        try {
            return [(string) decrypt($rows['token']), $rows['zone_id'] ?? ''];
        } catch (Throwable $error) {
            // Saved with another APP_KEY: the admin has to paste the token again.
            report($error);

            return ['', ''];
        }
    }

    /** @return list<string> what is still missing before subdomains work: domain, target, token and/or zone */
    public static function missing(): array
    {
        $settings = self::all();
        [$token, $zone] = self::credentials();

        return array_keys(array_filter([
            'domain' => $settings['domain'] === '',
            'target' => $settings['target'] === '',
            'token' => $token === '',
            'zone' => $zone === '',
        ]));
    }

    public static function ready(): bool
    {
        return self::missing() === [];
    }

    public static function forwarded(int $port): bool
    {
        $settings = self::all();

        return $port >= $settings['port_min'] && $port <= $settings['port_max'];
    }

    /** Forgets what was read, for example after another process saved. */
    public static function flush(): void
    {
        self::$rows = null;
    }

    /** @return array<string, string> */
    private static function rows(): array
    {
        return self::$rows ??= DB::table(self::TABLE)->pluck('value', 'key')->map(fn ($value) => (string) $value)->all();
    }
}
