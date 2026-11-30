<?php

// Explain's button on Simplify's own error toasts: every message a script passes to failed() is on the list the server
// accepts (ToastProblems::KEYS) and has a text in lang/en/js.php, and nothing on that list is unused.
declare(strict_types=1);

require __DIR__.'/../src/Problems/ToastProblems.php';

use Simplify\Core\Problems\ToastProblems;

$failures = [];
$used = [];
foreach (glob(__DIR__.'/../resources/js/*.js') as $file) {
    preg_match_all('/\bfailed\(\s*\'([a-z0-9_.]+)\'/', (string) file_get_contents($file), $m);
    array_push($used, ...$m[1]);
}
$used = array_values(array_unique($used));
$texts = require __DIR__.'/../lang/en/js.php';
foreach ($used as $key) {
    if (! in_array($key, ToastProblems::KEYS, true)) {
        $failures[] = "failed('$key') is not in ToastProblems::KEYS, so it never gets Explain's button";
    }
}
foreach (ToastProblems::KEYS as $key) {
    if (! in_array($key, $used, true)) {
        $failures[] = "ToastProblems::KEYS has $key, which no script uses";
    }
    [$group, $name] = explode('.', $key, 2);
    if (! is_string($texts[$group][$name] ?? null)) {
        $failures[] = "$key has no text in lang/en/js.php";
    }
}
if ($failures) {
    echo "FAIL toast problems:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo 'PASS toast problems: '.count($used)." error toasts can get Explain's button\n";
