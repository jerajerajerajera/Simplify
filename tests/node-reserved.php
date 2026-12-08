<?php

// What the servers on a node have reserved against its limit (Health node card): the same sums as Pelican's
// Node::isViable() and Server Maker's NodeRoom, so both say the same. Run: php tests/node-reserved.php
declare(strict_types=1);

require __DIR__.'/../src/Health/NodeReserved.php';

use Simplify\Core\Health\NodeReserved;

$failures = [];
$check = function (bool $ok, string $what) use (&$failures): void {
    if (! $ok) {
        $failures[] = $what;
    }
};
$MB = 1048576;

// Khion's node: 32 GB RAM without overallocation, four servers with 31 GB together; CPU 400% full; disk half.
$r = NodeReserved::of(
    ['memory' => 32768, 'memory_overallocate' => 0, 'cpu' => 400, 'cpu_overallocate' => 0, 'disk' => 200000, 'disk_overallocate' => 0],
    ['memory' => '31744', 'cpu' => '400', 'disk' => '40960'],
);
$check($r['memory']['reserved'] === 31744.0 * $MB && $r['memory']['limit'] === 32768.0 * $MB, 'RAM in bytes against the limit: '.json_encode($r['memory']));
$check($r['memory']['state'] === 'warning', 'RAM 97% reserved is nearly full: '.$r['memory']['state']);
$check($r['cpu']['reserved'] === 400.0 && $r['cpu']['limit'] === 400.0 && $r['cpu']['state'] === 'warning', 'CPU 400 of 400% is full: '.json_encode($r['cpu']));
$check($r['disk']['state'] === 'healthy', 'disk at 20% is calm');

// Overallocation as Pelican counts it: limit × (1 + %/100); -1 or a limit of 0 means no limit.
$r = NodeReserved::of(
    ['memory' => 8192, 'memory_overallocate' => 50, 'cpu' => 0, 'cpu_overallocate' => 0, 'disk' => 10000, 'disk_overallocate' => -1],
    ['memory' => 13000, 'cpu' => 900, 'disk' => 50000],
);
$check($r['memory']['limit'] === 12288.0 * $MB && $r['memory']['state'] === 'critical', 'overallocation raises the limit, past it is red: '.json_encode($r['memory']));
$check($r['cpu']['limit'] === null && $r['cpu']['state'] === 'healthy', 'a limit of 0 is no limit');
$check($r['disk']['limit'] === null && $r['disk']['state'] === 'healthy', 'overallocate -1 is no limit');

// An empty node, or numbers missing.
$r = NodeReserved::of(['memory' => 4096], []);
$check($r['memory']['reserved'] === 0.0 && $r['memory']['state'] === 'healthy', 'no servers: nothing reserved');

if ($failures) {
    echo "FAIL node reserved:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS node reserved: Pelican's sums with overallocation, nearly full and no limit\n";
