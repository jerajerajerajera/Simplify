<?php

// Fills a fresh Pterodactyl 1.11 panel with made-up demo data, the way an older panel looks before its move to
// Pelican: several owners, nodes, servers in every state, subusers, schedules, backups, databases, API keys and
// values that are empty or missing here and there. Run from the Pterodactyl folder: php <this file>
// Everything here is invented; passwords and tokens are random and only fit this throwaway database.

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

mt_srand(20261130);
$now = '2026-06-01 10:00:00';
$uuid = fn (): string => (string) Str::uuid();
$at = fn (int $daysAgo, int $minutes = 0): string => date('Y-m-d H:i:s', strtotime('2026-06-01 10:00:00') - $daysAgo * 86400 + $minutes * 60);

if (DB::table('users')->count() > 0) {
    echo "This panel already has users; the demo data goes into an empty panel only.\n";
    exit(1);
}

// People: one root admin, a second admin, and owners with and without a name or language (old accounts).
$people = [
    ['admin', 'admin@example.com', 'Ada', 'Admin', 'en', 1],
    ['bram', 'bram@example.com', 'Bram', 'de Boer', 'nl', 1],
    ['carla', 'carla@example.com', 'Carla', 'Customer', 'de', 0],
    ['dirk', 'dirk@example.com', null, null, 'en', 0],
    ['eva', 'eva@example.com', 'Eva', '', 'fr', 0],
    ['long.user.name.with.dots', 'a.very.long.address.for.testing@subdomain.example.com', 'Maximiliaan-Alexander', 'van der Westhuizen-Hoogendoorn', 'en', 0],
];
$users = [];
foreach ($people as $i => [$username, $email, $first, $last, $language, $root]) {
    $users[$username] = DB::table('users')->insertGetId([
        'external_id' => $i === 2 ? 'billing-1042' : null, 'uuid' => $uuid(), 'username' => $username, 'email' => $email,
        'name_first' => $first, 'name_last' => $last, 'password' => password_hash(Str::random(24), PASSWORD_BCRYPT),
        'language' => $language, 'root_admin' => $root, 'use_totp' => $i === 1 ? 1 : 0,
        'totp_secret' => $i === 1 ? encrypt(Str::random(16)) : null, 'totp_authenticated_at' => $i === 1 ? $at(40) : null,
        'gravatar' => $i % 2, 'created_at' => $at(900 - $i * 100), 'updated_at' => $at(30),
    ]);
}
DB::table('recovery_tokens')->insert(['user_id' => $users['bram'], 'token' => password_hash(Str::random(10), PASSWORD_BCRYPT), 'created_at' => $at(40)]);
DB::table('user_ssh_keys')->insert(['user_id' => $users['carla'], 'name' => 'laptop', 'fingerprint' => 'SHA256:'.base64_encode(random_bytes(24)),
    'public_key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAI'.Str::random(43).' demo', 'created_at' => $at(100), 'updated_at' => $at(100)]);

// Places: two locations, a busy node, a node in maintenance and an empty one.
$nl = DB::table('locations')->insertGetId(['short' => 'ams', 'long' => 'Amsterdam', 'created_at' => $at(900), 'updated_at' => $at(900)]);
$de = DB::table('locations')->insertGetId(['short' => 'fra', 'long' => null, 'created_at' => $at(500), 'updated_at' => $at(500)]);
$nodes = [];
foreach ([['node-1', $nl, 'node1.example.com', 0, 32768, 0, 512000, 0, 'Main node'], ['node-2 (maintenance)', $de, 'node2.example.com', 1, 16384, 20, 256000, -1, null], ['empty-node', $de, 'node3.example.com', 0, 8192, -1, 102400, 10, '']] as [$name, $location, $fqdn, $maintenance, $memory, $memoryOver, $disk, $diskOver, $description]) {
    $nodes[] = DB::table('nodes')->insertGetId([
        'uuid' => $uuid(), 'public' => 1, 'name' => $name, 'description' => $description, 'location_id' => $location, 'fqdn' => $fqdn,
        'scheme' => 'https', 'behind_proxy' => 0, 'maintenance_mode' => $maintenance, 'memory' => $memory, 'memory_overallocate' => $memoryOver,
        'disk' => $disk, 'disk_overallocate' => $diskOver, 'upload_size' => 100, 'daemon_token_id' => Str::random(16),
        'daemon_token' => encrypt(Str::random(64)), 'daemonListen' => 8080, 'daemonSFTP' => 2022, 'daemonBase' => '/var/lib/pterodactyl/volumes',
        'created_at' => $at(900), 'updated_at' => $at(20),
    ]);
}
$allocations = [];
foreach ([$nodes[0] => ['203.0.113.10', 25565, 40, 'play.example.com'], $nodes[1] => ['198.51.100.7', 27015, 16, null]] as $node => [$ip, $first, $count, $alias]) {
    for ($port = $first; $port < $first + $count; $port++) {
        $allocations[$node][] = DB::table('allocations')->insertGetId(['node_id' => $node, 'ip' => $ip, 'ip_alias' => $port % 3 === 0 ? $alias : null, 'port' => $port,
            'notes' => $port % 7 === 0 ? 'reserved for events' : null, 'created_at' => $at(900), 'updated_at' => $at(900)]);
    }
}
$dbHost = DB::table('database_hosts')->insertGetId(['name' => 'db-1', 'host' => '127.0.0.1', 'port' => 3306, 'username' => 'pterodactyl', 'password' => encrypt(Str::random(20)),
    'max_databases' => null, 'node_id' => $nodes[0], 'created_at' => $at(800), 'updated_at' => $at(800)]);

// An egg of the panel's own making (no update URL, no features, one variable without rules), as old panels have.
$custom = DB::table('eggs')->insertGetId([
    'uuid' => $uuid(), 'nest_id' => 1, 'author' => 'admin@example.com', 'name' => 'Custom modpack (own egg)', 'description' => null,
    'features' => null, 'docker_images' => json_encode(['ghcr.io/pterodactyl/yolks:java_17' => 'ghcr.io/pterodactyl/yolks:java_17']),
    'file_denylist' => null, 'update_url' => null, 'config_files' => '{}', 'config_startup' => '{"done": "Done"}', 'config_logs' => '{}', 'config_stop' => 'stop',
    'config_from' => null, 'startup' => 'java -Xms128M -Xmx{{SERVER_MEMORY}}M -jar {{SERVER_JARFILE}}', 'script_container' => 'alpine:3.4', 'copy_script_from' => null,
    'script_entry' => 'ash', 'script_is_privileged' => 1, 'script_install' => null, 'created_at' => $at(700), 'updated_at' => $at(700), 'force_outgoing_ip' => 0,
]);
foreach ([['Server Jar File', 'SERVER_JARFILE', 'server.jar', 'required|regex:/^([\w\d._-]+)(\.jar)$/'], ['Max players', 'MAX_PLAYERS', '20', 'nullable|numeric'], ['Old setting', 'OLD_SETTING', '', '']] as $n => [$name, $env, $default, $rules]) {
    DB::table('egg_variables')->insert(['egg_id' => $custom, 'name' => $name, 'description' => '', 'env_variable' => $env, 'default_value' => $default,
        'user_viewable' => 1, 'user_editable' => $n === 1 ? 1 : 0, 'rules' => $rules, 'created_at' => $at(700), 'updated_at' => $at(700)]);
}

// Servers: every egg at least once, every state, limits from "unlimited" (0) to tight, and old servers without a date.
$eggs = DB::table('eggs')->get()->keyBy('id');
$states = [null, null, null, null, 'installing', 'install_failed', 'suspended', 'restoring_backup', null, 'reinstall_failed'];
$owners = ['carla', 'carla', 'dirk', 'eva', 'long.user.name.with.dots', 'admin', 'bram'];
$servers = [];
$n = 0;
// Paper is what most servers run, as on most panels: enough of them to know how long an installation usually takes.
foreach ([...$eggs->keys()->all(), 5, 5, 5, 5, 5, 5, 5, 5, 5, 4, 5, 2, 14, $custom] as $eggId) {
    $egg = $eggs[$eggId];
    $node = $n % 4 === 3 ? $nodes[1] : $nodes[0];
    $allocation = array_shift($allocations[$node]);
    $status = $states[$n % count($states)];
    $images = array_values(json_decode($egg->docker_images, true));
    $name = [0 => 'Survival', 3 => 'A server with a very long name that should still fit on its card and in every list', 6 => 'Ünïcödé & <b>tags</b> "quotes"', 9 => 'x'][$n] ?? $egg->name.' #'.($n + 1);
    $id = DB::table('servers')->insertGetId([
        'external_id' => $n === 2 ? 'order-778' : null, 'uuid' => $u = $uuid(), 'uuidShort' => substr($u, 0, 8), 'node_id' => $node, 'name' => $name,
        'description' => $n % 3 === 0 ? '' : 'Demo server '.($n + 1), 'status' => $status, 'skip_scripts' => $n % 5 === 0 ? 1 : 0, 'owner_id' => $users[$owners[$n % count($owners)]],
        'memory' => [0, 1024, 2048, 4096, 8192][$n % 5], 'swap' => [0, -1, 512][$n % 3], 'disk' => [0, 5120, 10240, 51200][$n % 4], 'io' => 500, 'cpu' => [0, 100, 250, 50][$n % 4],
        'threads' => $n === 4 ? '0-1' : null, 'oom_disabled' => $n % 2, 'allocation_id' => $allocation, 'nest_id' => $egg->nest_id, 'egg_id' => $egg->id,
        'startup' => $egg->startup, 'image' => $n === 7 ? 'ghcr.io/old/image:removed' : $images[0], 'allocation_limit' => [null, 0, 2][$n % 3],
        'database_limit' => [null, 0, 3][$n % 3], 'backup_limit' => [0, 2, 5][$n % 3], 'created_at' => $at(600 - $n * 20), 'updated_at' => $at(10, $n),
        // Servers from before Pterodactyl 1.0 have no installation date; a server that is installing has none either.
        'installed_at' => in_array($status, ['installing', 'install_failed'], true) || $n === 8 ? null : $at(600 - $n * 20, 3 + $n),
    ]);
    DB::table('allocations')->where('id', $allocation)->update(['server_id' => $id]);
    if ($n % 4 === 0 && $allocations[$node]) {
        DB::table('allocations')->where('id', array_shift($allocations[$node]))->update(['server_id' => $id]);
    }
    // Variables: mostly the defaults, a changed value, an empty value, and (older servers) rows that are not there.
    foreach (DB::table('egg_variables')->where('egg_id', $egg->id)->get() as $v => $variable) {
        if ($n % 6 === 5 && $v > 0) {
            continue;
        }
        $value = match (true) {
            $variable->env_variable === 'MINECRAFT_VERSION' && $n % 2 === 0 => '1.21.1',
            $variable->env_variable === 'BUILD_NUMBER' && $n % 2 === 0 => '128',
            $n % 7 === 6 => '',
            default => (string) $variable->default_value,
        };
        DB::table('server_variables')->insert(['server_id' => $id, 'variable_id' => $variable->id, 'variable_value' => $value, 'created_at' => $at(600 - $n * 20), 'updated_at' => $at(600 - $n * 20)]);
    }
    $servers[] = $id;
    $n++;
}

// Around the servers: subusers, schedules with tasks, backups, databases, a transfer, mounts.
$permissions = ['control.console', 'control.start', 'control.stop', 'control.restart', 'file.read', 'file.read-content', 'backup.read', 'websocket.connect'];
DB::table('subusers')->insert([
    ['user_id' => $users['dirk'], 'server_id' => $servers[0], 'permissions' => json_encode($permissions), 'created_at' => $at(200), 'updated_at' => $at(200)],
    ['user_id' => $users['eva'], 'server_id' => $servers[0], 'permissions' => json_encode(['websocket.connect']), 'created_at' => $at(100), 'updated_at' => $at(100)],
    ['user_id' => $users['carla'], 'server_id' => $servers[3], 'permissions' => json_encode([]), 'created_at' => $at(50), 'updated_at' => $at(50)],
]);
foreach ([[$servers[0], 'Nightly restart', '*', '*', '*', '4', '0', 1, 0], [$servers[0], 'Weekly backup', '0', '*', '*', '5', '30', 1, 1], [$servers[1], 'Paused', '*', '*', '*/2', '*', '*/15', 0, 0], [$servers[5], 'No tasks', '1-5', '*', '*', '12', '0', 1, 0]] as $s => [$server, $name, $dow, $month, $dom, $hour, $minute, $active, $online]) {
    $schedule = DB::table('schedules')->insertGetId(['server_id' => $server, 'name' => $name, 'cron_day_of_week' => $dow, 'cron_month' => $month, 'cron_day_of_month' => $dom,
        'cron_hour' => $hour, 'cron_minute' => $minute, 'is_active' => $active, 'is_processing' => 0, 'only_when_online' => $online,
        'last_run_at' => $s === 0 ? $at(1) : null, 'next_run_at' => $s === 2 ? null : $at(-1), 'created_at' => $at(300), 'updated_at' => $at(1)]);
    if ($s < 3) {
        DB::table('tasks')->insert([
            ['schedule_id' => $schedule, 'sequence_id' => 1, 'action' => 'command', 'payload' => 'say Restarting in one minute', 'time_offset' => 0, 'is_queued' => 0, 'continue_on_failure' => 0, 'created_at' => $at(300), 'updated_at' => $at(300)],
            ['schedule_id' => $schedule, 'sequence_id' => 2, 'action' => $s === 1 ? 'backup' : 'power', 'payload' => $s === 1 ? '' : 'restart', 'time_offset' => 60, 'is_queued' => 0, 'continue_on_failure' => 1, 'created_at' => $at(300), 'updated_at' => $at(300)],
        ]);
    }
}
foreach ([[$servers[0], 'Before update', 1, 0, 734003200, 5], [$servers[0], 'Locked backup', 1, 1, 12884901888, 30], [$servers[0], 'Failed backup', 0, 0, 0, 2], [$servers[1], 'Still running', 0, 0, 0, 0], [$servers[2], 'Deleted backup', 1, 0, 1048576, 90]] as $b => [$server, $name, $ok, $locked, $bytes, $days]) {
    DB::table('backups')->insert(['server_id' => $server, 'uuid' => $uuid(), 'upload_id' => null, 'is_successful' => $ok, 'is_locked' => $locked, 'name' => $name,
        'ignored_files' => $b === 0 ? json_encode(['*.log', 'cache/']) : '[]', 'disk' => $b === 1 ? 's3' : 'wings', 'checksum' => $ok ? 'sha1:'.sha1((string) $b) : null, 'bytes' => $bytes,
        'completed_at' => $b === 3 ? null : $at($days), 'created_at' => $at($days, -5), 'updated_at' => $at($days), 'deleted_at' => $b === 4 ? $at(60) : null]);
}
foreach ([[$servers[0], 's1_luckperms', '%'], [$servers[0], 's1_dynmap', '203.0.113.%'], [$servers[4], 's5_data', '%']] as [$server, $name, $remote]) {
    DB::table('databases')->insert(['server_id' => $server, 'database_host_id' => $dbHost, 'database' => $name, 'username' => 'u'.$server.'_'.Str::random(8), 'remote' => $remote,
        'password' => encrypt(Str::random(24)), 'max_connections' => $remote === '%' ? 0 : null, 'created_at' => $at(250), 'updated_at' => $at(250)]);
}
DB::table('server_transfers')->insert(['server_id' => $servers[2], 'successful' => 1, 'old_node' => $nodes[1], 'new_node' => $nodes[0], 'old_allocation' => $allocations[$nodes[1]][0],
    'new_allocation' => DB::table('servers')->where('id', $servers[2])->value('allocation_id'), 'old_additional_allocations' => null, 'new_additional_allocations' => '[]', 'archived' => 1, 'created_at' => $at(150), 'updated_at' => $at(150)]);
$mount = DB::table('mounts')->insertGetId(['uuid' => $uuid(), 'name' => 'Shared maps', 'description' => null, 'source' => '/mnt/maps', 'target' => '/home/container/maps', 'read_only' => 1, 'user_mountable' => 0]);
DB::table('mount_node')->insert(['node_id' => $nodes[0], 'mount_id' => $mount]);
DB::table('egg_mount')->insert(['egg_id' => 5, 'mount_id' => $mount]);
DB::table('mount_server')->insert(['server_id' => $servers[0], 'mount_id' => $mount]);

// Keys and the activity log.
foreach ([[$users['admin'], 2, 'Billing system', 1], [$users['carla'], 1, 'My script', 0], [$users['admin'], 2, null, 3]] as [$user, $type, $memo, $rights]) {
    DB::table('api_keys')->insert(['user_id' => $user, 'key_type' => $type, 'identifier' => ($type === 2 ? 'ptla_' : 'ptlc_').Str::random(11), 'token' => encrypt(Str::random(32)),
        'allowed_ips' => $memo === 'My script' ? json_encode(['203.0.113.50']) : null, 'memo' => $memo, 'last_used_at' => $memo ? $at(3) : null, 'expires_at' => null,
        'created_at' => $at(400), 'updated_at' => $at(3), 'r_servers' => $rights, 'r_nodes' => $rights, 'r_allocations' => $rights, 'r_users' => $rights, 'r_locations' => $rights,
        'r_nests' => $rights, 'r_eggs' => $rights, 'r_database_hosts' => $rights, 'r_server_databases' => $rights]);
}
$events = ['auth:success', 'auth:fail', 'server:power.start', 'server:power.stop', 'server:console.command', 'server:file.write', 'server:backup.start', 'server:schedule.execute', 'user:account.email-changed', 'server:subuser.create'];
for ($i = 0; $i < 120; $i++) {
    $event = $events[$i % count($events)];
    $server = $servers[$i % 5];
    $log = DB::table('activity_logs')->insertGetId(['batch' => $i % 10 === 0 ? $uuid() : null, 'event' => $event, 'ip' => $i % 9 === 0 ? '2001:db8::'.dechex($i + 1) : '203.0.113.'.($i % 200 + 1),
        'description' => null, 'actor_type' => $i % 11 === 0 ? null : 'Pterodactyl\\Models\\User', 'actor_id' => $i % 11 === 0 ? null : $users[$owners[$i % 5]], 'api_key_id' => null,
        'properties' => json_encode(match ($event) {
            'server:console.command' => ['command' => 'say hello '.$i], 'server:file.write' => ['file' => '/server.properties'], 'auth:fail' => ['useragent' => 'Mozilla/5.0'], default => []
        }),
        'timestamp' => $at(intdiv($i, 4), $i)]);
    if (str_starts_with($event, 'server:')) {
        DB::table('activity_log_subjects')->insert(['activity_log_id' => $log, 'subject_type' => 'Pterodactyl\\Models\\Server', 'subject_id' => $server]);
    }
}

// Panel settings an admin once saved in Pterodactyl's settings page (kept as text, as Pterodactyl does).
foreach (['settings::app:name' => 'Demo Hosting', 'settings::app:locale' => 'en', 'settings::pterodactyl:auth:2fa_required' => '0', 'settings::pterodactyl:client_features:allocations:enabled' => 'true',
    'settings::pterodactyl:client_features:allocations:range_start' => '25565', 'settings::pterodactyl:client_features:allocations:range_end' => '25600', 'settings::recaptcha:enabled' => 'false',
    'settings::mail:mailers:smtp:host' => 'smtp.example.com', 'settings::mail:mailers:smtp:port' => '587', 'settings::mail:from:address' => 'panel@example.com', 'settings::mail:from:name' => 'Demo Hosting',
    'settings::pterodactyl:guzzle:timeout' => '15', 'settings::pterodactyl:guzzle:connect_timeout' => '5'] as $key => $value) {
    DB::table('settings')->insert(['key' => $key, 'value' => $value]);
}

echo 'Demo data: '.count($users).' users, '.count($nodes).' nodes, '.count($servers).' servers, '.DB::table('server_variables')->count()." variable values.\n";
