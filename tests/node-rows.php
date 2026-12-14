<?php

// One node of Host health as a row on admin › Health (NodeRows): the same numbers and units as the node card on the
// overview (dashboard.js hostValue, hostReserved, rateLabel). Run: php tests/node-rows.php
declare(strict_types=1);

require __DIR__.'/../src/Health/HostHealth.php';
require __DIR__.'/../src/Health/NodeRows.php';

use Simplify\Core\Health\NodeRows;

$failures = [];
$check = function (bool $ok, string $what) use (&$failures): void {
    if (! $ok) {
        $failures[] = $what;
    }
};
$GB = 1073741824;
$MB = 1048576;

// Jeroen's Beelink from the screenshot (14-12): 2.1% CPU, 6.8 of 19.3 GB RAM, 46.6 of 468.4 GB storage.
$row = NodeRows::of([
    'cpu_percent' => 2.1, 'memory_used' => 6.8 * $GB, 'memory_total' => 19.3 * $GB, 'disk_used' => 46.6 * $GB, 'disk_total' => 468.4 * $GB,
    'network_rx_per_second' => 0, 'network_tx_per_second' => 0, 'network_rx_bytes' => 5.2 * $GB, 'network_tx_bytes' => 7.2 * $GB,
    'reserved' => [
        'cpu' => ['reserved' => 300.0, 'limit' => 400.0, 'state' => 'healthy'],
        'memory' => ['reserved' => 14 * $GB, 'limit' => 18 * $GB, 'state' => 'healthy'],
        'disk' => ['reserved' => 120 * $GB, 'limit' => null, 'state' => 'healthy'],
    ],
], [85, 95]);
$check($row['reporting'], 'a node with numbers is reporting');
$check($row['metrics']['cpu']['value'] === '2.1%', 'CPU as on the card: '.$row['metrics']['cpu']['value']);
$check($row['metrics']['memory']['value'] === '6.8 / 19.3 GB', 'RAM as on the card: '.$row['metrics']['memory']['value']);
$check($row['metrics']['disk']['value'] === '46.6 / 468.4 GB', 'storage as on the card: '.$row['metrics']['disk']['value']);
$check(abs($row['metrics']['memory']['percent'] - 35.23) < 0.01 && $row['metrics']['memory']['load'] === 'healthy', 'RAM bar: '.json_encode($row['metrics']['memory']));
$check($row['rate'] === '↓ 0 B/s / ↑ 0 B/s', 'network rate: '.$row['rate']);
$check($row['traffic'] === '↓ 5.2 GB / ↑ 7.2 GB', 'network used: '.$row['traffic']);
$check($row['metrics']['cpu']['reserved'] === ['amount' => '300%', 'limit' => '400%', 'state' => 'healthy'], 'CPU reserved: '.json_encode($row['metrics']['cpu']['reserved']));
$check($row['metrics']['memory']['reserved'] === ['amount' => '14.0', 'limit' => '18.0 GB', 'state' => 'healthy'], 'RAM reserved in one unit: '.json_encode($row['metrics']['memory']['reserved']));
$check($row['metrics']['disk']['reserved'] === ['amount' => '120.0 GB', 'limit' => null, 'state' => 'healthy'], 'storage reserved without a limit: '.json_encode($row['metrics']['disk']['reserved']));

// A busy node: the bars follow the host's own limits, and a node with less than a GB counts in MB.
$row = NodeRows::of(['cpu_percent' => 96, 'memory_used' => 900 * $MB, 'memory_total' => 1000 * $MB, 'disk_used' => 1, 'disk_total' => 2], [85, 95]);
$check($row['metrics']['cpu']['load'] === 'critical' && $row['metrics']['memory']['load'] === 'warning', 'loads follow the limits: '.json_encode($row['metrics']));
$check($row['metrics']['memory']['value'] === '900 / 1000 MB', 'below a GB in MB: '.$row['metrics']['memory']['value']);
$check($row['metrics']['cpu']['reserved'] === null && $row['rate'] === '—', 'no reserved or network numbers: nothing made up');

// A node that does not answer: no numbers, so the row says why instead.
$row = NodeRows::of(['name' => 'Old test node', 'cpu_percent' => null, 'memory_used' => null, 'memory_total' => null], [85, 95]);
$check(! $row['reporting'] && $row['metrics']['memory']['value'] === '—', 'a silent node is not reporting: '.json_encode($row));

// Thousands keep no separator, as toFixed in dashboard.js.
$check(NodeRows::bytes(1500 * $GB) === '1500.0 GB', 'no thousands separator: '.NodeRows::bytes(1500 * $GB));

if ($failures) {
    foreach ($failures as $failure) {
        echo "FAIL {$failure}\n";
    }
    exit(1);
}
echo "PASS node rows on admin › Health\n";
