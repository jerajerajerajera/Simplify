<?php

// Update all and Update selected on Pelican's Plugins page queue Pelican's own update jobs one after another, Simplify
// first, so an add-on that needs the new core finds it (PluginBatch). Run: php tests/plugin-batch.php
declare(strict_types=1);

require __DIR__.'/../src/Filament/Admin/PluginBatch.php';

use Simplify\Core\Filament\Admin\PluginBatch;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}

check(PluginBatch::order(['simplify-toolkit', 'simplify', 'other']) === ['simplify', 'simplify-toolkit', 'other'], 'Simplify goes first');
check(PluginBatch::order(['b', 'a', 'c']) === ['b', 'a', 'c'], 'the others keep the order of the list');
check(PluginBatch::order(['a', 'simplify', 'a', 'simplify']) === ['simplify', 'a'], 'each plugin once');
check(PluginBatch::order([]) === [], 'nothing chosen, nothing queued');
check(PluginBatch::order(['simplify-themes']) === ['simplify-themes'], 'an add-on alone is not mistaken for the core');
check(PluginBatch::ICON === 'tabler-circle-arrow-up', 'the same icon as Update all on the Eggs page (Egg Updates)');

if ($failures !== []) {
    echo 'FAIL '.implode("\nFAIL ", $failures)."\n";
    exit(1);
}
echo "PASS plugin batch order\n";
