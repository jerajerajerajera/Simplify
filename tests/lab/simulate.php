<?php

// Walks through a throwaway Pelican panel the way its people would, with every installed plugin, and fails on any
// error: every page and file route is opened for a root admin, a server owner, a subuser with one right and a
// visitor who is not signed in; every part of a page that a browser loads afterwards (Livewire's lazy parts,
// wire:init and wire:poll) is loaded too; and the scheduler runs once. Wings is played by canned answers, the
// outside world is offline. Everything runs twice: with an empty cache and with a filled one, because a cache
// (Redis above all) does not always give a value back the way it went in.
//
// Run from the panel folder: php <this file> [--fresh] [--label=empty] [--part=1/4] [--quick] [--only=text] [--wings=up|down] [--verbose]
// One run is one walk. lab.sh runs it with an empty cache (--fresh) and again with the filled one, in parts side by
// side: every visit starts a fresh application, and a process that starts thousands of them runs out of memory.
// Only on a test panel: it empties the cache and leaves page visits in the logs. It asks for the file
// storage/simplify-lab to be there, so it never runs on a real panel by accident.

declare(strict_types=1);

use App\Models\Server;
use App\Models\User;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\Concerns\InteractsWithAuthentication;
use Illuminate\Foundation\Testing\Concerns\InteractsWithSession;
use Illuminate\Foundation\Testing\Concerns\MakesHttpRequests;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;

define('LARAVEL_START', microtime(true));
require getcwd().'/vendor/autoload.php';

$options = ['fresh' => false, 'label' => '', 'part' => '1/1', 'quick' => false, 'only' => '', 'wings' => 'up', 'verbose' => false];
foreach (array_slice($argv, 1) as $argument) {
    if (! preg_match('/^--([a-z]+)(?:=(.*))?$/', $argument, $match) || ! array_key_exists($match[1], $options)) {
        echo "Unknown option $argument\n";
        exit(2);
    }
    $options[$match[1]] = $match[2] ?? true;
}
if (! is_file(getcwd().'/storage/simplify-lab')) {
    echo "This is not a test panel: storage/simplify-lab is missing. The simulation empties the cache, so it only runs where that file says it may.\n";
    exit(2);
}

/** What Wings would answer. One node is busy, one server is off, one is missing on the node. */
function wings(ClientRequest $request, string $mode): mixed
{
    $path = (string) parse_url($request->url(), PHP_URL_PATH);
    $host = (string) parse_url($request->url(), PHP_URL_HOST);
    if (! str_starts_with($path, '/api/')) {
        // The outside world (Mojang, Modrinth, the Hub, Steam, Cloudflare, Discord) is offline in the simulation.
        throw new ConnectionException('The simulation is offline: '.$host);
    }
    if ($mode === 'down') {
        throw new ConnectionException('Wings is down in this run: '.$host);
    }
    $usage = function (string $uuid): array {
        $n = hexdec(substr(md5($uuid), 0, 4));
        $state = ['running', 'running', 'running', 'offline', 'starting', 'stopping'][$n % 6];

        return ['state' => $state, 'is_suspended' => false, 'utilization' => [
            'memory_bytes' => $state === 'offline' ? 0 : ($n % 2000) * 1048576, 'memory_limit_bytes' => 4096 * 1048576,
            'cpu_absolute' => $state === 'offline' ? 0 : ($n % 380) / 1.7, 'disk_bytes' => ($n % 9000) * 1048576,
            'network' => ['rx_bytes' => $n * 1000, 'tx_bytes' => $n * 700], 'uptime' => $state === 'offline' ? 0 : $n * 1000, 'state' => $state,
        ]];
    };
    if (preg_match('#^/api/servers/([0-9a-f-]{36})$#', $path, $match)) {
        return hexdec(substr(md5($match[1]), 4, 2)) % 11 === 0 ? Http::response(['error' => 'The requested resource was not found.'], 404) : Http::response($usage($match[1]));
    }
    if ($path === '/api/servers') {
        return Http::response(Server::query()->pluck('uuid')->map(fn (string $uuid) => ['state' => $usage($uuid)['state'], 'configuration' => ['uuid' => $uuid], 'utilization' => $usage($uuid)['utilization']])->all());
    }
    if ($path === '/api/system' || $path === '/api/system/') {
        return Http::response(['architecture' => 'amd64', 'cpu_count' => 8, 'kernel_version' => '6.8.0', 'os' => 'linux', 'version' => '1.0.0-rc.4',
            'docker' => ['version' => '27.0.0', 'cgroups' => ['driver' => 'systemd', 'version' => '2'], 'containers' => ['total' => 12, 'running' => 9, 'paused' => 0, 'stopped' => 3], 'storage' => ['driver' => 'overlay2', 'filesystem' => 'extfs'], 'runc' => ['version' => '1.1.12']],
            'system' => ['architecture' => 'amd64', 'cpu_threads' => 8, 'memory_bytes' => 33554432000, 'kernel_version' => '6.8.0', 'os' => 'Ubuntu 24.04', 'os_type' => 'linux']]);
    }
    if (str_contains($path, '/api/system/utilization')) {
        return Http::response(['memory_total' => 33554432000, 'memory_used' => 12000000000, 'swap_total' => 0, 'swap_used' => 0, 'load_average1' => 0.5, 'load_average5' => 0.7, 'load_average15' => 0.6,
            'cpu_percent' => 12.5, 'disk_total' => 500000000000, 'disk_used' => 200000000000, 'disk_details' => []]);
    }
    if (str_contains($path, '/files/list-directory')) {
        $file = fn (string $name, bool $isFile, int $size, string $mime) => ['name' => $name, 'created' => '2026-05-01T10:00:00Z', 'modified' => '2026-05-20T10:00:00Z', 'mode' => $isFile ? '-rw-r--r--' : 'drwxr-xr-x',
            'mode_bits' => $isFile ? '644' : '755', 'size' => $size, 'directory' => ! $isFile, 'file' => $isFile, 'symlink' => false, 'mime' => $mime];

        return Http::response([$file('plugins', false, 4096, 'inode/directory'), $file('mods', false, 4096, 'inode/directory'), $file('world', false, 4096, 'inode/directory'),
            $file('server.properties', true, 1200, 'text/plain'), $file('eula.txt', true, 10, 'text/plain'), $file('server.jar', true, 48000000, 'application/java-archive'),
            $file('server-icon.png', true, 4000, 'image/png'), $file('latest.log', true, 90000, 'text/plain')]);
    }
    if (str_contains($path, '/files/contents')) {
        return Http::response("motd=A demo server\nmax-players=20\nserver-port=25565\nonline-mode=true\neula=true\n", 200, ['Content-Type' => 'text/plain']);
    }
    if (str_contains($path, '/logs')) {
        return Http::response(['data' => ['[10:00:00] [Server thread/INFO]: Done (3.2s)! For help, type "help"', '[10:00:05] [Server thread/ERROR]: Could not load plugin Example']]);
    }

    // Anything else Wings is asked (power, commands, backups): accepted without an answer.
    return Http::response([], str_contains($path, '/install') ? 202 : 200);
}

/** A fresh application, like a real request: Filament keeps panel state for the whole process. */
function boot(string $wings): Application
{
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    Http::preventStrayRequests();
    Http::fake(fn (ClientRequest $request) => wings($request, $wings));

    return $app;
}

/** One request to the panel; null is a visitor who is not signed in. */
function simRequest(Application $app, ?int $user, string $method, string $url, array $data = [], array $headers = []): TestResponse
{
    $client = new class($app)
    {
        use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

        public function __construct(public $app) {}
    };
    $client->withSession(['_token' => 'simulation']);
    $headers += ['X-CSRF-TOKEN' => 'simulation'];
    if ($user) {
        $client->actingAs(User::query()->findOrFail($user));
    }

    // A page request does not run in the console: Filament 5.12 answers Livewire calls differently there.
    $console = new ReflectionProperty(Application::class, 'isRunningInConsole');
    $console->setValue($app, false);

    try {
        return $method === 'GET' ? $client->get($url, $headers) : $client->postJson($url, $data, $headers);
    } finally {
        $console->setValue($app, true);
        // Pelican 1.0.0 lists every session on the profile page: this walk makes one per visit.
        if ($user && Schema::hasTable('user_sessions')) {
            DB::table('user_sessions')->where('user_id', $user)->delete();
        }
        release($app);
    }
}

/** Lets go of the connections an application opened: hundreds of applications follow each other in one process. */
function release(Application $app): void
{
    foreach (['db' => fn ($db) => array_map(fn (string $name) => $db->disconnect($name), array_keys($db->getConnections())),
        'redis' => fn ($redis) => array_map(fn ($connection) => $connection->disconnect(), $redis->connections() ?? [])] as $name => $close) {
        try {
            if ($app->resolved($name)) {
                $close($app->make($name));
            }
        } catch (Throwable) {
            // A connection that is already gone needs no closing.
        }
    }
    // And of the memory: the handlers and the application point at each other.
    restore_error_handler();
    restore_exception_handler();
    gc_collect_cycles();
}

/** New lines the panel wrote to its logs since the last look. */
function logged(): array
{
    static $seen = [];
    $new = [];
    foreach (glob(getcwd().'/storage/logs/*.log') ?: [] as $file) {
        clearstatcache(true, $file);
        $size = filesize($file);
        $from = $seen[$file] ?? $size;
        if ($size > $from) {
            $text = (string) file_get_contents($file, false, null, $from, min($size - $from, 400000));
            preg_match_all('/^\[[0-9-]+ [0-9:]+\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY|WARNING): (.{0,400})/m', $text, $found, PREG_SET_ORDER);
            foreach ($found as $line) {
                // That the outside world is offline here is the simulation's own doing; a plugin may write that down.
                if (! str_contains($line[2], 'The simulation is offline') && ! str_contains($line[2], 'Wings is down in this run')) {
                    $new[] = $line[1].': '.$line[2];
                }
            }
        }
        $seen[$file] = $size;
    }

    return $new;
}

/** The pages and files of the panel: every GET route with its parameters filled in from the database. */
function urls(bool $quick): array
{
    $servers = Server::query()->orderBy('id')->get();
    if ($quick) {
        // One server per egg and state is enough to see every kind of page.
        $servers = $servers->unique(fn (Server $server) => $server->egg_id.'|'.$server->status?->value)->values();
    }
    $skip = '#(^|/)(logout|_debugbar|_ignition|telescope|horizon|up$)|oauth|/download|/callback|livewire|filament/(exports|imports)|^docs|^api/#';
    $urls = [];
    foreach (Route::getRoutes() as $route) {
        /** @var LaravelRoute $route */
        $uri = $route->uri();
        if (! in_array('GET', $route->methods(), true) || preg_match($skip, $uri)) {
            continue;
        }
        preg_match_all('/\{(\w+)(?::\w+)?(\?)?\}/', $uri, $parameters, PREG_SET_ORDER);
        $name = (string) $route->getName();
        $sets = [[]];
        foreach ($parameters as [$token, $parameter]) {
            $values = values($route, $parameter, $name, $quick);
            if ($parameter === 'tenant') {
                $values = $servers->pluck('uuid_short')->all();
            }
            $next = [];
            foreach ($sets as $set) {
                foreach ($values as $value) {
                    $next[] = $set + [$token => $value];
                }
            }
            $sets = $next;
        }
        foreach ($sets as $set) {
            // A record of another server gives a 404, which is right; one visit per server is enough to see it.
            $urls['/'.ltrim(strtr($uri, array_map(fn ($value) => rawurlencode((string) $value), $set)), '/')] = $name ?: $uri;
        }
    }

    return $urls;
}

/** Values for one route parameter: real records where the route names a model, else a few likely and unlikely ones. */
function values(LaravelRoute $route, string $parameter, string $name, bool $quick): array
{
    $limit = $quick ? 3 : 30;
    if ($parameter === 'record') {
        $page = $route->getAction('controller') ?? $route->getAction('uses');
        $page = is_string($page) ? explode('@', $page)[0] : null;
        if ($page && class_exists($page) && method_exists($page, 'getResource')) {
            $model = $page::getResource()::getModel();
            if (class_exists($model)) {
                $instance = new $model;
                $key = method_exists($page::getResource(), 'getRecordRouteKeyName') ? ($page::getResource()::getRecordRouteKeyName() ?: $instance->getRouteKeyName()) : $instance->getRouteKeyName();

                return [...$model::query()->withoutGlobalScopes()->limit($limit)->pluck($key)->all(), 'does-not-exist'];
            }
        }

        return [1, 'does-not-exist'];
    }

    return match ($parameter) {
        'user' => [...User::query()->limit(3)->pluck('id')->all(), 0],
        'server' => [...Server::query()->limit(3)->pluck('uuid')->all(), ...Server::query()->limit(2)->pluck('id')->all(), 'nope'],
        'size' => [192, 512, 'big', 0],
        'file', 'filename', 'name' => ['logo.png', 'app.css', 'app.js', '../.env', 'missing'],
        'path' => ['', 'plugins', 'server.properties'],
        'token' => ['wrong-token'],
        'component' => ['missing'],
        default => ['1', 'missing'],
    };
}

/** What a browser does after the page arrived: load the lazy parts and run wire:init and wire:poll once. */
function followUps(string $html): array
{
    $calls = [];
    if (! preg_match_all('/<[a-z0-9-]+\b[^>]*\bwire:snapshot="([^"]+)"[^>]*>/i', $html, $tags, PREG_SET_ORDER)) {
        return [];
    }
    foreach ($tags as [$tag, $snapshot]) {
        $snapshot = html_entity_decode($snapshot, ENT_QUOTES | ENT_HTML5);
        $memo = json_decode($snapshot, true)['memo'] ?? [];
        $component = (string) ($memo['name'] ?? '?');
        if (preg_match('/__lazyLoad\(&#039;([^&]+)&#039;\)|__lazyLoad\(\'([^\']+)\'\)/', $tag, $lazy)) {
            $calls[] = [$component.' (lazy part)', $snapshot, [['path' => '', 'method' => '__lazyLoad', 'params' => [$lazy[1] ?: $lazy[2]]]]];
        }
        foreach (['wire:init', 'wire:poll(?:\.[a-z0-9.-]+)?'] as $attribute) {
            if (preg_match('/\b'.$attribute.'="([A-Za-z_][A-Za-z0-9_]*)(?:\(\))?"/', $tag, $method)) {
                $calls[] = [$component.' ('.explode('(', $attribute)[0].' '.$method[1].')', $snapshot, [['path' => '', 'method' => $method[1], 'params' => []]]];
            }
        }
    }

    return $calls;
}

[$part, $parts] = array_map(intval(...), explode('/', (string) $options['part']) + [1, 1]);
$app = boot($options['wings']);
if ($options['fresh']) {
    Artisan::call('optimize:clear');
    Cache::flush();
}
$livewire = collect(Route::getRoutes()->getRoutes())->first(fn (LaravelRoute $route) => in_array('POST', $route->methods(), true) && str_ends_with((string) $route->getName(), 'livewire.update'));
$livewire = $livewire ? '/'.ltrim($livewire->uri(), '/') : '/livewire/update';
$base = rtrim((string) config('app.url'), '/');

$root = User::query()->orderBy('id')->get()->first(fn (User $user) => $user->isRootAdmin());
$owner = User::query()->orderBy('id')->get()->first(fn (User $user) => ! $user->isRootAdmin() && Server::query()->where('owner_id', $user->id)->exists());
$subuser = User::query()->orderBy('id')->get()->first(fn (User $user) => ! $user->isRootAdmin() && $user->id !== $owner?->id && DB::table('subusers')->where('user_id', $user->id)->exists());
$people = array_filter(['root admin' => $root, 'owner' => $owner, 'subuser' => $subuser]);
if (! $root) {
    echo "This panel has no root admin to walk through it with.\n";
    exit(2);
}
$urls = urls((bool) $options['quick']);
// Who can reach which server, looked up once: outside a visit the walk asks the database nothing.
$reach = [];
foreach (Server::query()->get(['id', 'uuid_short', 'owner_id']) as $server) {
    $reach[$server->uuid_short] = ['id' => $server->id, 'people' => [$server->owner_id, ...DB::table('subusers')->where('server_id', $server->id)->pluck('user_id')->all()]];
}
release($app);
if ($options['only'] !== '') {
    $urls = array_filter($urls, fn (string $name, string $url) => str_contains($url.' '.$name, (string) $options['only']), ARRAY_FILTER_USE_BOTH);
}
$all = count($urls);
$urls = array_slice($urls, 0, null, true);
$index = 0;
$urls = array_filter($urls, function () use (&$index, $part, $parts): bool {
    return $index++ % max(1, $parts) === $part - 1;
});
logged();

$failures = [];
$statuses = [];
$visits = 0;
$started = microtime(true);
$fail = function (string $pass, string $who, string $what, string $why) use (&$failures): void {
    // The same error on twenty servers is one finding.
    $key = preg_replace('/[0-9a-f]{8}(-[0-9a-f-]{27})?|\d+/', '#', $what.'|'.$why);
    $failures[$key] ??= ['pass' => $pass, 'who' => $who, 'what' => $what, 'why' => $why, 'times' => 0];
    $failures[$key]['times']++;
    if ($failures[$key]['times'] === 1) {
        echo "FAIL [$pass, $who] $what: $why\n";
    }
};
$check = function (string $pass, string $who, string $what, TestResponse $response) use ($fail, &$statuses, $options): void {
    $status = $response->getStatusCode();
    if ($options['verbose']) {
        echo "$status [$who] $what (".intdiv(memory_get_usage(), 1048576)." MB)\n";
    }
    $statuses[$status] = ($statuses[$status] ?? 0) + 1;
    $e = property_exists($response->baseResponse, 'exception') ? $response->baseResponse->exception : null;
    if ($status >= 500) {
        $fail($pass, $who, $what, 'HTTP '.$status.($e ? ': '.get_class($e).': '.substr($e->getMessage(), 0, 300).' ('.str_replace(getcwd().'/', '', $e->getFile()).':'.$e->getLine().')' : ''));
    }
    foreach (logged() as $line) {
        // The log is one file for every part of the walk: a line is one finding, whoever stood next to it. An error
        // page writes its own line too; that one is already counted.
        if (! ($status >= 500 && $e && str_contains($line, substr($e->getMessage(), 0, 60)))) {
            $fail($pass, 'the log', 'storage/logs', 'logged '.$line);
        }
    }
};

$label = $options['fresh'] || $options['label'] === 'empty' ? 'empty cache' : 'filled cache';

foreach ($urls as $url => $name) {
    $panel = str_starts_with($url, '/admin') ? 'admin' : (str_starts_with($url, '/server/') ? 'server' : 'app');
    foreach ([...$people, 'visitor' => null] as $who => $user) {
        // An admin sees every server; the others only walk through the servers they can reach, and one they cannot.
        if ($panel === 'server' && $who !== 'root admin') {
            $server = $reach[explode('/', $url)[2] ?? ''] ?? null;
            if ($server && ! in_array($user?->id, $server['people'], true) && $server['id'] % 7 !== 1) {
                continue;
            }
        }
        if ($panel === 'admin' && $who !== 'root admin' && preg_match('#/\d+(/|$)|does-not-exist#', $url)) {
            continue;
        }
        try {
            $response = simRequest(boot($options['wings']), $user?->id, 'GET', $url);
        } catch (Throwable $e) {
            $fail($label, $who, 'GET '.$url, get_class($e).': '.substr($e->getMessage(), 0, 300));

            continue;
        }
        $visits++;
        $check($label, $who, 'GET '.$url, $response);
        if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'html')) {
            continue;
        }
        foreach (followUps((string) $response->getContent()) as [$piece, $snapshot, $calls]) {
            try {
                $answer = simRequest(boot($options['wings']), $user?->id, 'POST', $livewire,
                    ['components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => $calls]]], ['X-Livewire' => 'true', 'Referer' => $base.$url]);
            } catch (Throwable $e) {
                $fail($label, $who, $url.' › '.$piece, get_class($e).': '.substr($e->getMessage(), 0, 300));

                continue;
            }
            $visits++;
            $check($label, $who, $url.' › '.$piece, $answer);
        }
    }
}
// What the panel does on its own every minute.
if ($part === 1) {
    try {
        $scheduler = boot($options['wings']);
        foreach ($scheduler->make(Schedule::class)->events() as $event) {
            // In this process, so Wings and the outside world stay the canned ones; due or not, every task runs once.
            $task = $event instanceof CallbackEvent ? null : (preg_match("/artisan'? '?([a-z0-9:_-]+)/i", (string) $event->command, $match) ? $match[1] : null);
            try {
                $task === null ? $event->run($scheduler) : Artisan::call($task);
            } catch (Throwable $e) {
                $fail($label, 'scheduler', $task ?? $event->getSummaryForDisplay(), get_class($e).': '.substr($e->getMessage(), 0, 300).' ('.str_replace(getcwd().'/', '', $e->getFile()).':'.$e->getLine().')');
            }
            foreach (logged() as $line) {
                $fail($label, 'scheduler', $task ?? $event->getSummaryForDisplay(), 'logged '.$line);
            }
            if ($options['verbose']) {
                echo 'ran [scheduler] '.($task ?? $event->getSummaryForDisplay())."\n";
            }
        }
        release($scheduler);
        foreach (logged() as $line) {
            $fail($label, 'scheduler', 'schedule:run', 'logged '.$line);
        }
    } catch (Throwable $e) {
        $fail($label, 'scheduler', 'schedule:run', get_class($e).': '.substr($e->getMessage(), 0, 300));
    }
}

ksort($statuses);
$last = boot($options['wings']);
$summary = ['label' => $label, 'part' => $options['part'], 'cache' => config('cache.default'), 'database' => config('database.default'), 'wings' => $options['wings'], 'urls' => count($urls), 'visits' => $visits,
    'statuses' => $statuses, 'seconds' => (int) round(microtime(true) - $started), 'failures' => array_values($failures)];
// One line for report.php, which puts the parts of a walk together.
echo 'REPORT '.json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
echo ucfirst($label).', part '.$options['part'].', cache '.$summary['cache'].', database '.$summary['database'].', Wings '.$summary['wings'].': '.count($urls).' addresses, '.$visits.' visits, answers '.json_encode($statuses).', '.$summary['seconds']." s\n";
if ($failures) {
    echo count($failures)." different errors\n";
    exit(1);
}
echo "Simulation passed\n";
