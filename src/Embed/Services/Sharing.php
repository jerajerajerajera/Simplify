<?php

declare(strict_types=1);

namespace Simplify\Core\Embed\Services;

use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\AddonRegistry;

/**
 * What Simplify shares outside the panel, and where (Settings › Website › What you share, V75). Every place asks here
 * before it sends: what is not ticked for a place leaves the panel nowhere, so it is not in the page's source either.
 *
 * A server's name, egg, short id and state are always shared, for the servers on the website only (EmbedServers).
 * An add-on adds a detail (Addon::shareItems) or a place (Addon::sharePlaces); both start unticked.
 */
final class Sharing
{
    /** The list on other websites, and with it /simplify/embed/servers.json, which that list reads in the visitor's browser. */
    public const WEB = 'web';

    public const STATUS = 'status';

    public const FEED = 'feed';

    public const DISCORD = 'discord';

    public const PLACES = [self::WEB, self::STATUS, self::FEED, self::DISCORD];

    /** Detail => place => shared unless the admin says otherwise. A place that cannot show a detail is not listed. */
    public const DEFAULTS = [
        'players' => ['web' => true, 'status' => true],
        'version' => ['web' => true, 'status' => true],
        'modpack' => ['web' => true, 'status' => true],
        'join' => ['web' => true, 'status' => true],
        'uptime' => ['web' => true, 'status' => true],
        'about' => ['web' => true],
        'motd' => ['web' => true],
        'incidents' => ['web' => true, 'status' => true, 'feed' => true, 'discord' => true],
        'note' => ['web' => true, 'status' => true, 'feed' => true, 'discord' => false],
        'node' => ['web' => false, 'status' => false, 'feed' => false, 'discord' => true],
        'upcoming' => ['web' => true, 'status' => true],
    ];

    /** The details about incidents; the others are about servers. */
    public const INCIDENTS = ['incidents', 'note', 'node', 'upcoming'];

    /** Part of an incident: shared only where incidents are. */
    public const OF_INCIDENT = ['note', 'node'];

    /** The key of an add-on's detail or place: its plugin id and its own key. */
    public const ADDON = '/^[a-z0-9][a-z0-9-]{0,60}:[a-z0-9_-]{1,40}$/';

    /**
     * Known details and places as booleans. Without a saved choice the switches from before this page count: what was
     * off stays off. An add-on's keys are kept as saved, also while the add-on is off.
     *
     * @param  array<string, mixed>  $options  the saved options, with the switches from before
     * @return array<string, array<string, bool>>
     */
    public static function normalize(mixed $saved, array $options = []): array
    {
        $share = is_array($saved) ? self::DEFAULTS : self::before($options);
        foreach (is_array($saved) ? $saved : [] as $item => $places) {
            $known = isset(self::DEFAULTS[$item]);
            if (! is_array($places) || (! $known && preg_match(self::ADDON, (string) $item) !== 1)) {
                continue;
            }
            foreach ($places as $place => $on) {
                $allowed = $known ? isset(self::DEFAULTS[$item][$place]) : in_array($place, self::PLACES, true);
                if ($allowed || preg_match(self::ADDON, (string) $place) === 1) {
                    $share[$item][$place] = (bool) $on;
                }
            }
        }

        return $share;
    }

    /**
     * The choice as the switches under Style and Alerts had it.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, array<string, bool>>
     */
    private static function before(array $options): array
    {
        $share = self::DEFAULTS;
        foreach (['players', 'modpack', 'join', 'uptime', 'incidents', 'upcoming'] as $item) {
            if (array_key_exists($item, $options) && ! $options[$item]) {
                $share[$item][self::WEB] = $share[$item][self::STATUS] = false;
            }
        }
        if (array_key_exists('feed', $options) && ! $options['feed']) {
            $share['incidents'][self::FEED] = false;
        }

        return $share;
    }

    /**
     * The same choice as those switches, for a Simplify from before this page: on only where every place has it, so
     * going back a version never shows more.
     *
     * @param  array<string, array<string, bool>>  $share
     * @return array<string, bool>
     */
    public static function switches(array $share): array
    {
        $out = [];
        foreach (['players', 'modpack', 'join', 'uptime', 'incidents', 'upcoming'] as $item) {
            $out[$item] = self::on($share, $item, self::WEB) && self::on($share, $item, self::STATUS);
        }

        return [...$out, 'feed' => self::on($share, 'incidents', self::FEED)];
    }

    /** @param  array<string, array<string, bool>>  $share */
    public static function on(array $share, string $item, string $place): bool
    {
        return ($share[$item][$place] ?? false) && (! in_array($item, self::OF_INCIDENT, true) || ($share['incidents'][$place] ?? false));
    }

    /** Whether the admin shares this detail in this place, for example allowed('players', 'web'). */
    public static function allowed(string $item, string $place): bool
    {
        return self::on(EmbedOptions::all()['share'], $item, $place);
    }

    /**
     * One server of the list as this place may have it. No field goes away: what is not shared is null.
     *
     * @param  array<string, mixed>  $entry  ServerList::entry()
     * @param  array<string, array<string, bool>>  $share
     * @return array<string, mixed>
     */
    public static function server(array $entry, array $share, string $place): array
    {
        $on = fn (string $item) => self::on($share, $item, $place);
        $without = is_array($entry['plain'] ?? null) ? $entry['plain'] : [];
        unset($entry['plain']);
        // The modpack's own logo and download would name it just as well.
        if (! $on('modpack')) {
            $entry = [...$entry, 'modpack' => null, 'icon' => $without['icon'] ?? null, 'logo' => (bool) ($without['logo'] ?? false), 'download' => $without['download'] ?? null];
        }
        $fields = ['players' => ['players', 'max_players'], 'version' => ['software', 'version'], 'join' => ['address', 'address2'], 'uptime' => ['uptime'],
            'about' => ['description', 'banner', 'download'], 'motd' => ['motd']];
        foreach ($fields as $item => $names) {
            if (! $on($item)) {
                $entry = [...$entry, ...array_fill_keys($names, null)];
            }
        }
        $entry['extra'] = array_values(array_filter((array) ($entry['extra'] ?? []), fn (mixed $extra) => is_array($extra) && $on((string) ($extra['key'] ?? ''))));

        return $entry;
    }

    /**
     * One incident as this place may have it, without its id. The servers on a node are always named, the node only
     * where that is ticked.
     *
     * @param  array<string, mixed>  $incident  Incidents::recent()
     * @param  array<string, array<string, bool>>  $share
     * @return array<string, mixed>
     */
    public static function incident(array $incident, array $share, string $place): array
    {
        unset($incident['id']);
        $node = $incident['node'] ?? null;

        return [
            ...$incident,
            'node' => is_string($node) && $node !== '' && self::on($share, 'node', $place) ? $node : null,
            'note' => self::on($share, 'note', $place) ? ($incident['note'] ?? null) : null,
        ];
    }

    /**
     * The details add-ons add, by their full key.
     *
     * @return array<string, array{addon: string, label: string, help: string, places: list<string>}>
     */
    public static function addonItems(): array
    {
        return self::fromAddons(fn (Addon $addon) => $addon->shareItems(), 'places', self::PLACES);
    }

    /**
     * The places add-ons add, by their full key, with the details of the core each can show.
     *
     * @return array<string, array{addon: string, label: string, help: string, items: list<string>}>
     */
    public static function addonPlaces(): array
    {
        return self::fromAddons(fn (Addon $addon) => $addon->sharePlaces(), 'items', array_keys(self::DEFAULTS));
    }

    /**
     * The table of the settings page: every detail with the places that can show it.
     *
     * @return list<array{key: string, addon: string, label: string, help: string, places: list<string>}>
     */
    public static function rows(): array
    {
        $rows = [];
        $places = self::addonPlaces();
        foreach (self::DEFAULTS as $item => $own) {
            $rows[] = ['key' => $item, 'addon' => '', 'label' => '', 'help' => '',
                'places' => [...array_keys($own), ...array_keys(array_filter($places, fn (array $place) => in_array($item, $place['items'], true)))]];
        }
        foreach (self::addonItems() as $key => $item) {
            // An add-on's own place shows its own details.
            $own = array_keys(array_filter($places, fn (array $place) => $place['addon'] === $item['addon']));
            $rows[] = ['key' => $key, 'addon' => $item['addon'], 'label' => $item['label'], 'help' => $item['help'], 'places' => [...$item['places'], ...$own]];
        }

        return $rows;
    }

    /**
     * The choice with a value for every box on the page, so the form has something to bind to.
     *
     * @param  array<string, array<string, bool>>  $share
     * @return array<string, array<string, bool>>
     */
    public static function filled(array $share): array
    {
        foreach (self::rows() as $row) {
            foreach ($row['places'] as $place) {
                $share[$row['key']][$place] ??= self::DEFAULTS[$row['key']][$place] ?? false;
            }
        }

        return $share;
    }

    /**
     * @param  \Closure(Addon): array<int, array<string, mixed>>  $read
     * @param  list<string>  $known
     * @return array<string, array<string, mixed>>
     */
    private static function fromAddons(\Closure $read, string $list, array $known): array
    {
        $found = [];
        $entries = app(AddonRegistry::class)->collect(fn (Addon $addon) => array_map(fn (array $entry) => [$addon->id(), $addon->name(), $entry], array_values($read($addon))));
        foreach ($entries as [$id, $name, $entry]) {
            $key = $id.':'.(string) ($entry['key'] ?? '');
            if (preg_match(self::ADDON, $key) === 1) {
                $found[$key] = ['addon' => $name, 'label' => (string) ($entry['label'] ?? $key), 'help' => (string) ($entry['help'] ?? ''),
                    $list => array_values(array_intersect($known, (array) ($entry[$list] ?? [])))];
            }
        }

        return $found;
    }
}
