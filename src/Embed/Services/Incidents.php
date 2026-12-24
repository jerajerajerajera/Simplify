<?php

declare(strict_types=1);

namespace Simplify\Core\Embed\Services;

use App\Models\Role;
use App\Models\Server;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Simplify\Core\Announcements\Support\StartTrigger;
use Simplify\Core\Push\Push;
use Simplify\Core\Support\SafeCache;
use Simplify\Core\WebApp\WebApp;
use Throwable;

/**
 * The status page's incidents: one opens by itself when a server on the website is unreachable for a few minutes and
 * closes when it is back (IncidentRules decides). A stop asked for in the panel is Planned and sends no alert; any
 * other incident goes to Discord (one message, edited when it closes), the RSS feed and the root admins' bell.
 * A node that does not answer is one incident for all its servers on the website (node_id and servers instead of
 * server_id). Its name goes to the bell, and elsewhere only where the admin shares it (Sharing).
 */
final class Incidents
{
    public const TABLE = 'simplify_core_embed_incidents';

    /** The Discord webhook, encrypted, in the embed's settings table; never in the public list. */
    public const WEBHOOK = 'alert_webhook';

    /** For an add-on's place (Addon::sharePlaces): its key and the incident, when one opens and when it closes. */
    public const EVENT = 'simplify.share.incident';

    /**
     * Follows the servers after Uptime::record(): opens, closes and reopens incidents and sends their alerts.
     *
     * @param  array<int, bool>  $online  server id => runs now
     * @param  Collection<int, Server>  $servers
     * @param  array<int, bool>  $nodes  node id => Wings answered now (NodeUsage::answers)
     */
    public static function follow(array $online, Collection $servers, int $now, array $nodes = []): void
    {
        $options = EmbedOptions::all();
        $looks = NodeWatch::look($nodes, $now);
        $byId = $servers->keyBy('id');
        $ids = array_keys($online);
        $stretches = [];
        foreach (DB::table(Uptime::TABLE)->whereIn('server_id', $ids)->where('seen_at', '>=', $now - Uptime::GAP)->orderBy('started_at')->get() as $row) {
            $stretches[(int) $row->server_id] = ['online' => (bool) $row->online, 'since' => (int) $row->started_at];
        }
        // An offline stretch counts only when Simplify saw the server go down: a stretch before it ended where this began.
        foreach ($stretches as $id => $stretch) {
            $node = $looks[(int) $byId->get($id)?->node_id] ?? null;
            if (IncidentRules::wentWithNode($stretch, $node)) {
                // It ran until the node went away, and is off now that the node is back.
                $stretches[$id] = ['online' => false, 'since' => $node['since'],
                    'seen' => DB::table(Uptime::TABLE)->where('server_id', $id)->where('online', true)->where('seen_at', '>=', $node['away'])->exists()];
            } elseif (! $stretch['online']) {
                $stretches[$id]['seen'] = DB::table(Uptime::TABLE)->where('server_id', $id)->where('online', true)->where('seen_at', $stretch['since'])->exists();
            }
        }
        $open = [];
        foreach (DB::table(self::TABLE)->whereNull('node_id')->whereNull('ended_at')->get() as $row) {
            $open[(int) $row->server_id] = (int) $row->id;
        }
        // A server taken off the website closes its incident without an alert.
        $shown = EmbedServers::ids();
        foreach (array_diff_key($open, array_flip($shown)) as $incident) {
            DB::table(self::TABLE)->where('id', $incident)->update(['ended_at' => $now]);
        }
        $closed = [];
        foreach (DB::table(self::TABLE)->whereIn('server_id', $ids)->whereNotNull('ended_at')->where('ended_at', '>=', $now - 86400)->orderBy('ended_at')->get() as $row) {
            $closed[(int) $row->server_id] = ['id' => (int) $row->id, 'ended' => (int) $row->ended_at];
        }
        foreach (IncidentRules::decide($online, $stretches, $open, $closed, $now, $options['incident_after'] * 60) as $action) {
            $server = $byId->get($action['server']);
            if (! $server instanceof Server) {
                continue;
            }
            try {
                match ($action['do']) {
                    'open' => self::open($server, (int) $action['at'], $options),
                    'close' => self::close((int) $action['incident'], (int) $action['at']),
                    'reopen' => self::reopen((int) $action['incident']),
                };
            } catch (Throwable $error) {
                report($error);
            }
        }
        self::followNodes($nodes, $looks, $servers, $now, $options['incident_after'] * 60);
        DB::table(self::TABLE)->where('started_at', '<', $now - IncidentRules::KEEP_DAYS * 86400)->whereNotNull('ended_at')->delete();
        SafeCache::forget(ServerList::CACHE);
        SafeCache::forget(ServerList::INCIDENTS);
    }

    /**
     * The same for the nodes: one incident for a node that does not answer, however many servers it has.
     *
     * @param  array<int, bool>  $nodes
     * @param  array<int, array{online: bool, since: int, seen: bool, looked: int, away: ?int}>  $looks
     * @param  Collection<int, Server>  $servers
     */
    private static function followNodes(array $nodes, array $looks, Collection $servers, int $now, int $after): void
    {
        $open = $closed = [];
        foreach (DB::table(self::TABLE)->whereNotNull('node_id')->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>=', $now - 86400))->orderBy('ended_at')->get() as $row) {
            if ($row->ended_at === null) {
                $open[(int) $row->node_id] = (int) $row->id;
            } else {
                $closed[(int) $row->node_id] = ['id' => (int) $row->id, 'ended' => (int) $row->ended_at];
            }
        }
        // A node without servers on the website (any more) closes its incident without an alert.
        $onSite = $servers->groupBy('node_id');
        foreach (array_diff_key($open, $onSite->all()) as $incident) {
            DB::table(self::TABLE)->where('id', $incident)->update(['ended_at' => $now]);
        }
        foreach (IncidentRules::decide($nodes, $looks, $open, $closed, $now, $after) as $action) {
            try {
                if ($action['do'] === 'open') {
                    self::alert((int) DB::table(self::TABLE)->insertGetId(['node_id' => $action['server'], 'started_at' => (int) $action['at'], 'planned' => false,
                        'servers' => json_encode($onSite->get($action['server'], collect())->pluck('id')->map(fn ($id) => (int) $id)->values()->all())]));
                } elseif ($action['do'] === 'close') {
                    self::close((int) $action['incident'], (int) $action['at']);
                } else {
                    self::reopen((int) $action['incident']);
                }
            } catch (Throwable $error) {
                report($error);
            }
        }
    }

    /** @param  array{planned_stops: bool}  $options */
    private static function open(Server $server, int $since, array $options): void
    {
        $planned = $options['planned_stops'] && self::asked($server, $since);
        $id = (int) DB::table(self::TABLE)->insertGetId(['server_id' => $server->id, 'started_at' => $since, 'planned' => $planned]);
        if (! $planned) {
            self::alert($id);
        }
    }

    private static function close(int $id, int $at): void
    {
        DB::table(self::TABLE)->where('id', $id)->update(['ended_at' => $at]);
        if (! (bool) DB::table(self::TABLE)->where('id', $id)->value('planned')) {
            self::alert($id);
        }
    }

    private static function reopen(int $id): void
    {
        DB::table(self::TABLE)->where('id', $id)->update(['ended_at' => null]);
        if (! (bool) DB::table(self::TABLE)->where('id', $id)->value('planned')) {
            self::alert($id);
        }
    }

    /**
     * Whether someone asked for the stop: Pelican's activity holds a Stop, Restart or Kill (or the stop command) of the
     * server in the ten minutes before, a schedule of the server with a power task ran then, or Pelican itself keeps
     * it off (installing, suspended, restoring a backup).
     */
    private static function asked(Server $server, int $since): bool
    {
        if ($server->status !== null) {
            return true;
        }
        try {
            $activity = $server->activity()
                ->where('activity_logs.timestamp', '>=', Carbon::createFromTimestamp($since - StartTrigger::CRASH_LOOK_BACK))
                ->where('activity_logs.timestamp', '<=', Carbon::createFromTimestamp($since + 60))
                ->get()
                ->map(fn ($log): array => ['event' => (string) $log->getAttribute('event'), 'command' => $log->getAttribute('properties')['command'] ?? null]);
            if (StartTrigger::asked($activity, $server->egg->config_stop)) {
                return true;
            }
            $runs = $server->schedules()->whereHas('tasks', fn ($tasks) => $tasks->where('action', 'power')->whereIn('payload', ['stop', 'restart', 'kill']))
                ->whereNotNull('last_run_at')->pluck('last_run_at')
                ->map(fn ($at) => Carbon::parse($at)->getTimestamp())->all();

            return IncidentRules::scheduled($runs, $since);
        } catch (Throwable $error) {
            report($error);

            return false;
        }
    }

    /**
     * The incidents the page and the feed show: the last DAYS days, newest first, of servers still on the website. One of
     * a node has no server of its own but the list of its servers. Whoever sends it on asks Sharing::incident() first.
     *
     * @return list<array{id: int, server: string, servers: list<string>, name: string, node: ?string, started: int, ended: ?int, planned: bool, note: ?string}>
     */
    public static function recent(int $now, ?int $limit = null): array
    {
        $shown = Server::query()->whereIn('id', EmbedServers::ids())->orderBy('name')->get(['id', 'name', 'uuid_short'])->keyBy('id');
        $rows = DB::table(self::TABLE)
            ->where(fn ($query) => $query->whereIn('server_id', $shown->keys()->all())->orWhereNotNull('node_id'))
            ->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>=', $now - IncidentRules::DAYS * 86400))
            ->orderByDesc('started_at')->limit($limit ?? IncidentRules::SHOWN)->get();
        $nodes = DB::table('nodes')->whereIn('id', $rows->pluck('node_id')->filter()->all())->pluck('name', 'id');
        $incidents = [];
        foreach ($rows as $row) {
            $servers = $shown->only($row->node_id === null ? [(int) $row->server_id] : self::serverIds($row));
            if ($servers->isEmpty()) {
                continue;
            }
            $names = $servers->map(fn (Server $server) => mb_substr((string) $server->name, 0, 80))->values()->all();
            $incidents[] = [
                'id' => (int) $row->id,
                'server' => $row->node_id === null ? (string) $servers->first()->uuid_short : '',
                'servers' => $servers->map(fn (Server $server) => (string) $server->uuid_short)->values()->all(),
                'name' => IncidentRules::names($names),
                'node' => $row->node_id === null ? null : (string) ($nodes[$row->node_id] ?? ''),
                'started' => (int) $row->started_at,
                'ended' => $row->ended_at === null ? null : (int) $row->ended_at,
                'planned' => (bool) $row->planned,
                'note' => IncidentRules::note($row->note),
            ];
        }

        return $incidents;
    }

    /** @return list<int> the servers a node's incident took along */
    private static function serverIds(object $row): array
    {
        $ids = json_decode((string) $row->servers, true);

        return is_array($ids) ? array_values(array_map(intval(...), $ids)) : [];
    }

    /**
     * What an alert says. $node is the node's name where only admins read it, '' where anyone may, null for a server;
     * $names is the server, or the node's servers.
     */
    private static function title(bool $down, string $names, ?string $node, string $locale): string
    {
        $key = match ($node) {
            null => $down ? 'alert_down' : 'alert_back',
            '' => $down ? 'machine_down' : 'machine_back',
            default => $down ? 'node_down' : 'node_back',
        };

        return __('simplify::embed-list.'.$key, ['name' => $node ?? $names], $locale);
    }

    /** The line that names the servers of a node's incident, after the times; nothing for a server's own. */
    private static function behind(bool $node, string $names, string $locale): string
    {
        return $node && $names !== '' ? ' '.__('simplify::embed-list.machine_servers', ['names' => $names], $locale) : '';
    }

    /**
     * The admin's notes and Planned marks from Settings › Website.
     *
     * @param  array<int|string, mixed>  $edits  incident id => {note, planned}
     */
    public static function edit(array $edits): void
    {
        foreach ($edits as $id => $edit) {
            if (! is_numeric($id) || ! is_array($edit)) {
                continue;
            }
            $row = DB::table(self::TABLE)->where('id', (int) $id)->first(['note', 'message']);
            $note = IncidentRules::note($edit['note'] ?? null);
            DB::table(self::TABLE)->where('id', (int) $id)->update(['note' => $note, 'planned' => (bool) ($edit['planned'] ?? false)]);
            // Discord has the incident's message already: its note follows, where the note is shared.
            if ($row !== null && $row->message !== null && $note !== IncidentRules::note($row->note) && Sharing::allowed('note', Sharing::DISCORD)) {
                self::alert((int) $id, true);
            }
        }
        SafeCache::forget(ServerList::CACHE);
        SafeCache::forget(ServerList::INCIDENTS);
    }

    /** The saved webhook, or '' (also when it cannot be decrypted, after the app key changed). */
    public static function webhook(): string
    {
        $value = DB::table(EmbedOptions::TABLE)->where('key', self::WEBHOOK)->value('value');
        try {
            $url = is_string($value) && $value !== '' ? Crypt::decryptString((string) json_decode($value, true)) : '';
        } catch (Throwable) {
            return '';
        }

        return IncidentRules::validWebhook($url) ? $url : '';
    }

    /** Saves a new webhook (encrypted), or removes it with ''. */
    public static function saveWebhook(string $url): void
    {
        if ($url === '') {
            DB::table(EmbedOptions::TABLE)->where('key', self::WEBHOOK)->delete();

            return;
        }
        if (IncidentRules::validWebhook($url)) {
            DB::table(EmbedOptions::TABLE)->updateOrInsert(['key' => self::WEBHOOK], ['value' => json_encode(Crypt::encryptString($url))]);
        }
    }

    /** Sends a test message to the webhook; null when Discord took it, else why not, in plain words. */
    public static function test(string $url): ?string
    {
        $name = self::pageName();
        $payload = IncidentRules::discord($name, __('simplify::embed-list.alert_test'), __('simplify::embed-list.alert_test_body'), StatusAddress::pageUrl(), false);

        return self::post($url, $payload)['error'];
    }

    /**
     * Discord, the places of add-ons, the bell and the devices of root admins for one incident, as it is now. With
     * $edited only Discord's message changes: the admin wrote another note.
     */
    private static function alert(int $id, bool $edited = false): void
    {
        $row = DB::table(self::TABLE)->where('id', $id)->first();
        if ($row === null) {
            return;
        }
        $isNode = $row->node_id !== null;
        $servers = Server::query()->whereIn('id', $isNode ? array_intersect(self::serverIds($row), EmbedServers::ids()) : [(int) $row->server_id])->orderBy('name')->get(['id', 'name', 'uuid_short']);
        if ($servers->isEmpty()) {
            return;
        }
        $options = EmbedOptions::all();
        $down = $row->ended_at === null;
        $name = IncidentRules::names($servers->map(fn (Server $server) => (string) $server->name)->values()->all());
        $node = $isNode ? (string) DB::table('nodes')->where('id', $row->node_id)->value('name') : null;
        $incident = ['server' => $isNode ? '' : (string) $servers->first()->uuid_short, 'servers' => $servers->map(fn (Server $server) => (string) $server->uuid_short)->values()->all(),
            'name' => $name, 'node' => $node, 'started' => (int) $row->started_at, 'ended' => $down ? null : (int) $row->ended_at, 'planned' => (bool) $row->planned, 'note' => IncidentRules::note($row->note)];
        if (Sharing::on($options['share'], 'incidents', Sharing::DISCORD) && ($webhook = self::webhook()) !== '') {
            $told = self::told(Sharing::incident($incident, $options['share'], Sharing::DISCORD), $isNode, fn (int $at, string $locale, bool $long) => '<t:'.$at.($long ? ':f>' : ':t>'));
            $sent = self::post($webhook, IncidentRules::discord(self::pageName(), $told['title'], $told['body'], StatusAddress::pageUrl(), $down), is_string($row->message) ? $row->message : null);
            if ($sent['message'] !== null && $sent['message'] !== $row->message) {
                DB::table(self::TABLE)->where('id', $id)->update(['message' => $sent['message']]);
            }
        }
        if ($edited) {
            return;
        }
        // An add-on's own place, such as another chat: it gets what is ticked for it and sends that itself.
        foreach (array_keys(Sharing::addonPlaces()) as $place) {
            if (Sharing::on($options['share'], 'incidents', $place)) {
                $shared = Sharing::incident($incident, $options['share'], $place);
                try {
                    Event::dispatch(self::EVENT, [$place, [...$shared, ...self::told($shared, $isNode, fn (int $at, string $locale) => self::time($at, $locale)), 'id' => $id, 'url' => StatusAddress::pageUrl()]]);
                } catch (Throwable $error) {
                    report($error);
                }
            }
        }
        if ($options['bell']) {
            self::bell($id, $name, $node, $down, (int) $row->started_at, $down ? null : (int) $row->ended_at);
        }
    }

    /**
     * The title and text of an incident as a place may have it (Sharing::incident), in the panel's language.
     *
     * @param  array<string, mixed>  $incident
     * @param  Closure(int, string, bool): string  $time  how this place writes a time; true: with the date
     * @return array{title: string, body: string}
     */
    private static function told(array $incident, bool $isNode, Closure $time): array
    {
        $locale = (string) config('app.locale', 'en');
        $down = $incident['ended'] === null;
        $body = $down
            ? __('simplify::embed-list.alert_down_body', ['time' => $time($incident['started'], $locale, true)], $locale)
            : __('simplify::embed-list.alert_back_body', ['from' => $time($incident['started'], $locale, false), 'to' => $time($incident['ended'], $locale, false),
                'duration' => self::duration($incident['ended'] - $incident['started'], $locale)], $locale);

        return [
            'title' => self::title($down, $incident['name'], $isNode ? (string) $incident['node'] : null, $locale),
            'body' => $body.self::behind($isNode, $incident['name'], $locale).($incident['note'] === null ? '' : ' '.$incident['note']),
        ];
    }

    private static function bell(int $id, string $name, ?string $node, bool $down, int $started, ?int $ended): void
    {
        $admins = User::role(Role::ROOT_ADMIN)->get();
        foreach ($admins->groupBy(fn (User $admin) => $admin->language ?: config('app.locale')) as $locale => $group) {
            $locale = (string) $locale;
            $title = self::title($down, $name, $node, $locale);
            $body = $down
                ? __('simplify::embed-list.alert_down_body', ['time' => self::time($started, $locale)], $locale)
                : __('simplify::embed-list.alert_back_body', ['from' => self::time($started, $locale), 'to' => self::time((int) $ended, $locale), 'duration' => self::duration((int) $ended - $started, $locale)], $locale);
            $body .= self::behind($node !== null, $name, $locale);
            foreach ($group as $admin) {
                $notification = Notification::make()->title($title)->body($body)->viewData(['simplify_push' => true]);
                $admin->notifyNow(($down ? $notification->danger() : $notification->success())->toDatabase());
            }
            Push::send($group, 'updates', ['title' => $title, 'body' => $body, 'url' => StatusAddress::pageUrl(), 'tag' => 'incident-'.$id.($down ? '-down-'.$started : '-back-'.$ended)]);
        }
    }

    /**
     * Posts a new message, or edits the incident's message when there is one (a removed message gets a new one). The
     * webhook's address holds its secret, so it never goes into a log: only what Discord answered does.
     *
     * @param  array<string, mixed>  $payload
     * @return array{message: ?string, error: ?string}
     */
    private static function post(string $url, array $payload, ?string $message = null): array
    {
        try {
            if ($message !== null && preg_match('/^[0-9]{5,30}$/', $message) === 1) {
                $response = Http::timeout(8)->acceptJson()->patch($url.'/messages/'.$message, $payload);
                if ($response->successful()) {
                    return ['message' => $message, 'error' => null];
                }
            }
            $response = Http::timeout(8)->acceptJson()->post($url.'?wait=true', $payload);
        } catch (Throwable) {
            Log::warning('Simplify status alerts: Discord could not be reached.');

            return ['message' => null, 'error' => __('simplify::embed.settings.alert_unreachable')];
        }
        if (! $response->successful()) {
            Log::warning('Simplify status alerts: Discord answered HTTP '.$response->status().'.');

            return ['message' => null, 'error' => __('simplify::embed.settings.alert_refused', ['code' => $response->status()])];
        }
        $id = $response->json('id');

        return ['message' => is_scalar($id) ? (string) $id : null, 'error' => null];
    }

    /** The RSS feed: an item when an unplanned incident opened and one when it closed. */
    public static function feed(): string
    {
        $locale = (string) config('app.locale', 'en');
        $items = [];
        $share = EmbedOptions::all()['share'];
        foreach (self::recent(time()) as $incident) {
            if ($incident['planned']) {
                continue;
            }
            // A node's incident always names its servers, and the node only when the admin shares that here.
            $isNode = $incident['node'] !== null;
            $incident = [...Sharing::incident($incident, $share, Sharing::FEED), 'id' => $incident['id']];
            $node = $isNode ? (string) $incident['node'] : null;
            $note = self::behind($node !== null, $incident['name'], $locale).($incident['note'] === null ? '' : ' '.$incident['note']);
            $items[] = ['guid' => 'incident-'.$incident['id'].'-down-'.$incident['started'], 'at' => $incident['started'],
                'title' => self::title(true, $incident['name'], $node, $locale),
                'body' => __('simplify::embed-list.alert_down_body', ['time' => self::time($incident['started'], $locale)], $locale).$note];
            if ($incident['ended'] !== null) {
                $items[] = ['guid' => 'incident-'.$incident['id'].'-back-'.$incident['ended'], 'at' => $incident['ended'],
                    'title' => self::title(false, $incident['name'], $node, $locale),
                    'body' => __('simplify::embed-list.alert_back_body', ['from' => self::time($incident['started'], $locale), 'to' => self::time($incident['ended'], $locale),
                        'duration' => self::duration($incident['ended'] - $incident['started'], $locale)], $locale).$note];
            }
        }
        $name = self::pageName();

        return IncidentRules::feed($name, StatusAddress::pageUrl(), StatusAddress::pageUrl('feed.xml'), __('simplify::embed-list.feed_description', ['name' => $name], $locale), $items);
    }

    /** The status page's title: its own, or "<panel> servers". */
    public static function pageName(): string
    {
        $title = EmbedOptions::all()['page_title'];

        return $title !== '' ? $title : __('simplify::embed-list.title', ['name' => WebApp::name()]);
    }

    private static function time(int $at, string $locale): string
    {
        return Carbon::createFromTimestamp($at, (string) config('app.timezone', 'UTC'))->locale($locale)->isoFormat('D MMM HH:mm (z)');
    }

    private static function duration(int $seconds, string $locale): string
    {
        return CarbonInterval::seconds(max(60, $seconds))->cascade()->locale($locale)->forHumans(['parts' => 2]);
    }
}
