<?php

// ThemeHooks::core() reads resources/theme-hooks.json for Themes (ADDONS.md, "Stable classes and tokens").
// Run: php tests/theme-hooks.php
declare(strict_types=1);

require __DIR__.'/../src/Themes/ThemeHooks.php';

use Simplify\Core\Themes\ThemeHooks;

$hooks = ThemeHooks::core();
$json = json_decode((string) file_get_contents(__DIR__.'/../resources/theme-hooks.json'), true);
$failures = [];
if (count($hooks['blocks']) !== count($json['blocks']) || count($hooks['blocks']) < 20) {
    $failures[] = 'blocks: '.count($hooks['blocks']);
}
if (count($hooks['tokens']) !== count($json['tokens']) || ! in_array('--ps-text-scale', array_column($hooks['tokens'], 'name'), true)) {
    $failures[] = 'tokens: '.count($hooks['tokens']);
}
foreach ($hooks['blocks'] as $block) {
    if (($block['owner'] ?? null) !== 'simplify' || ! isset($block['parts'], $block['states'], $block['vars'])) {
        $failures[] = 'block shape: '.json_encode($block);
    }
}
if (! method_exists(ThemeHooks::class, 'all')) {
    $failures[] = 'ThemeHooks::all() is missing';
}
foreach ($failures as $failure) {
    echo "FAIL {$failure}\n";
}
if ($failures) {
    exit(1);
}
echo 'PASS ThemeHooks reads '.count($hooks['blocks'])." blocks and every token\n";
