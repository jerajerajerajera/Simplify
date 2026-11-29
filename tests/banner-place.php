<?php

// Where a server's banner sits in its card (Looks::place): always within range, and the middle is stored as nothing.
declare(strict_types=1);

require __DIR__.'/../src/Server/Looks.php';

use Simplify\Core\Server\Looks;

$failures = [];
$cases = [
    [[50, 50, 100], null, 'the middle, not zoomed, is the standard: nothing to store'],
    [[20, 80, 150], ['x' => 20, 'y' => 80, 'zoom' => 150], 'a place within range is kept'],
    [[-5, 140, 900], ['x' => 0, 'y' => 100, 'zoom' => 300], 'x and y stay within 0-100, zoom within 100-300'],
    [[50, 50, 20], null, 'a zoom below 100 % is 100 %'],
    [['33.6', '10', '120.4'], ['x' => 34, 'y' => 10, 'zoom' => 120], 'numbers as text are rounded'],
    [[null, 10, 120], null, 'no x: no place'],
    [['left', 10, 120], null, 'text is no place'],
    [[[1], 10, 120], null, 'a list is no place'],
];
foreach ($cases as [$in, $want, $what]) {
    $got = Looks::place(...$in);
    if ($got !== $want) {
        $failures[] = $what.': '.json_encode($got);
    }
}

if ($failures) {
    echo "FAIL banner place:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS banner place\n";
