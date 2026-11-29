<?php

// Admin › Servers and Nodes load their rows after the page while a node still has to be asked (Jeroen 29-11); with
// every answer known the rows come with the page. Run: php tests/slow-lists.php
declare(strict_types=1);

require __DIR__.'/../src/Filament/Admin/SlowLists.php';

use Simplify\Core\Filament\Admin\SlowLists;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}

$keys = SlowLists::serverKeys(['a1', 'b2']);
check($keys === ['servers.a1.status', 'servers.b2.status'], 'Pelican\'s cache key for a server\'s state: '.json_encode($keys));
check(SlowLists::unknown($keys, fn (string $key): bool => false), 'no answer known: the rows load after the page');
check(SlowLists::unknown($keys, fn (string $key): bool => $key === 'servers.a1.status'), 'one answer missing: the rows load after the page');
check(! SlowLists::unknown($keys, fn (string $key): bool => true), 'every answer known: the rows come with the page');
check(! SlowLists::unknown([], fn (string $key): bool => false), 'nothing to ask (no servers, or all installing): the rows come with the page');
$asked = 0;
$many = SlowLists::serverKeys(array_map(strval(...), range(1, SlowLists::LIMIT + 1)));
check(SlowLists::unknown($many, function (string $key) use (&$asked): bool {
    $asked++;

    return true;
}) && $asked === 0, 'more servers than are looked up: the rows load after the page, without looking');
check(SlowLists::keys('other') === [], 'an unknown list waits for nothing');
check(SlowLists::SERVERS === 'App\\Filament\\Admin\\Resources\\Servers\\Pages\\ListServers' && SlowLists::NODES === 'App\\Filament\\Admin\\Resources\\Nodes\\Pages\\ListNodes', 'Pelican\'s Servers and Nodes lists');

if ($failures !== []) {
    echo "FAIL slow-lists:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS slow-lists: Servers and Nodes load their rows after the page while a node has to be asked\n";
