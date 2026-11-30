<?php

// Puts the parts of one walk (walk.sh) together: one list of different errors, and the numbers. With --json after the
// folder it prints the same as JSON.
declare(strict_types=1);

$out = rtrim($argv[1] ?? '.', '/');
$total = ['visits' => 0, 'seconds' => 0, 'statuses' => [], 'failures' => [], 'parts' => 0];
$about = '';
foreach (glob($out.'/*-*.txt') ?: [] as $file) {
    // Each part ends with one line "REPORT {...}"; a part without it stopped before the end.
    if (! preg_match('/^REPORT (\{.*\})$/m', (string) file_get_contents($file), $line)) {
        continue;
    }
    $part = json_decode($line[1], true);
    $total['parts']++;
    $total['visits'] += $part['visits'];
    $total['seconds'] = max($total['seconds'], $part['seconds']);
    $about = 'cache '.$part['cache'].', database '.$part['database'].', Wings '.$part['wings'];
    foreach ($part['statuses'] as $status => $count) {
        $total['statuses'][$status] = ($total['statuses'][$status] ?? 0) + $count;
    }
    foreach ($part['failures'] as $failure) {
        $key = preg_replace('/[0-9a-f]{8}(-[0-9a-f-]{27})?|\d+/', '#', $failure['what'].'|'.$failure['why']);
        $total['failures'][$key] ??= ['times' => 0] + $failure;
        $total['failures'][$key]['times'] += $failure['times'];
    }
}
// What Pelican gets wrong without any plugin is named, not counted.
$known = array_values(array_filter(array_map(trim(...), file(__DIR__.'/known-pelican.txt') ?: []), fn (string $line) => $line !== '' && $line[0] !== '#'));
$pelican = [];
foreach ($total['failures'] as $key => $failure) {
    foreach ($known as $text) {
        if (str_contains($failure['why'], $text)) {
            $pelican[] = $failure;
            unset($total['failures'][$key]);

            break;
        }
    }
}
$expected = count(glob($out.'/*-*.txt') ?: []);
ksort($total['statuses']);
$total['failures'] = array_values($total['failures']);
if (($argv[2] ?? '') === '--json') {
    echo json_encode(['about' => $about] + $total + ['pelican' => $pelican], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    exit(0);
}
foreach ($total['failures'] as $failure) {
    echo 'FAIL ['.$failure['pass'].', '.$failure['who'].', '.$failure['times'].'x] '.$failure['what'].': '.$failure['why']."\n";
}
foreach ($pelican as $failure) {
    echo 'Pelican itself ['.$failure['times'].'x] '.$failure['what'].': '.substr($failure['why'], 0, 160)."\n";
}
echo ucfirst($about).': '.$total['visits'].' visits, answers '.json_encode($total['statuses']).', '.count($total['failures'])." different errors\n";
if ($total['parts'] !== $expected) {
    echo 'FAIL '.($expected - $total['parts'])." part(s) of the walk stopped before the end; see the .txt files in $out\n";
    exit(1);
}
if ($total['failures']) {
    exit(1);
}
echo "Simulation passed\n";
