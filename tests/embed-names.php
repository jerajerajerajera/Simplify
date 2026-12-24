<?php

// The website side of Embed is a promise for all of 2.x (README, "Embed on your website: what stays"): the code to
// paste, its data-* attributes and the iframe's query, the ::part() names, the --simplify-embed-* variables, the fields
// of /simplify/embed/servers.json and the public addresses. Websites (deckzwabbers.nl among them) build on these, and
// no plugin test notices when one goes. Every name in tests/embed.names must still be in the code.
// Run: php tests/embed-names.php
declare(strict_types=1);

$root = dirname(__DIR__);
$read = fn (string $file): string => (string) file_get_contents($root.'/'.$file);
$js = $read('resources/js/embed.js');
$snippet = $read('src/Embed/Services/Snippet.php');
$routes = $read('src/Providers/SimplifyServiceProvider.php');
$controller = $read('src/Embed/EmbedController.php');
$list = $read('src/Embed/Services/ServerList.php');
$upcoming = $read('src/Embed/Services/Upcoming.php');
// The fields of one incident: the map in Incidents::recent(), minus the id that ServerList drops.
$incidents = $read('src/Embed/Services/Incidents.php');
$incidents = substr($incidents, (int) strpos($incidents, '$incidents[] = ['), 1000);

// The part names that embed.js writes, also the state-<state> family (`state state-${server.state}`).
preg_match_all('/part:\s*(?:\'([^\']*)\'|`([^`]*)`|down \? \'([^\']*)\' : \'([^\']*)\')/', $js, $found, PREG_SET_ORDER);
$parts = [];
foreach ($found as $match) {
    foreach (array_slice($match, 1) as $value) {
        foreach (preg_split('/\s+/', $value) ?: [] as $name) {
            $parts[$name] = true;
        }
    }
}
// From collect() on: one server on the list (entry(), and pinned in collect()).
$entry = substr($list, (int) strpos($list, 'private static function collect'));
$states = ['online', 'starting', 'stopping', 'installing', 'offline'];

$checks = 0;
$failures = [];
$lines = array_filter(array_map('trim', file($root.'/tests/embed.names') ?: []), fn (string $line) => $line !== '' && $line[0] !== '#');
foreach ($lines as $line) {
    [$kind, $name] = array_pad(explode(' ', $line, 2), 2, '');
    $ok = match ($kind) {
        'snippet' => str_contains($snippet, $name),
        'address' => str_contains($routes, "Route::get('".$name."'"),
        'attribute' => str_contains($js, 'attr.'.$name) || ($name === 'target' && str_contains($js, 'attr.target')),
        'query' => (bool) preg_match("/'".preg_quote($name, '/')."'/", substr($controller, (int) strpos($controller, 'function frame'), 2500)),
        'part' => isset($parts[$name]) || (str_starts_with($name, 'state-') && in_array(substr($name, 6), $states, true) && str_contains($js, 'state-${server.state}')),
        'variable' => str_contains($js, 'var('.$name.','),
        'json' => (bool) preg_match("/'".preg_quote($name, '/')."' =>/", substr($list, (int) strpos($list, 'function payload'), 2000)),
        'server' => (bool) preg_match("/'".preg_quote($name, '/')."' =>/", $entry),
        'incident' => str_contains($incidents, "'".$name."' =>"),
        'upcoming' => str_contains($upcoming, "'".$name."' =>"),
        default => false,
    };
    $checks++;
    if (! $ok) {
        $failures[] = "$kind $name";
    }
}

if ($checks < 90) {
    $failures[] = "only $checks names read from tests/embed.names";
}
if ($failures !== []) {
    foreach ($failures as $failure) {
        echo "FAIL the promised Embed name is gone or moved: $failure\n";
    }
    echo "A name in tests/embed.names stays for all of 2.x: put it back, or deprecate it first (README, CHANGELOG).\n";
    exit(1);
}
echo "PASS $checks promised Embed names (code, attributes, parts, variables, servers.json, addresses) are all in the code\n";
