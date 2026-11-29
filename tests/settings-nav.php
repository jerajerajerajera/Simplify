<?php

// Which tab of the settings' row a page is on (SettingsNav): Simplify's own settings get the row, an add-on's own page
// does not (Jeroen 29-11: "overbodig en verwarrend"), and other pages neither.
declare(strict_types=1);

require __DIR__.'/../src/Filament/Admin/SettingsNav.php';

use Simplify\Core\Filament\Admin\SettingsNav;

$base = 'https://panel.test/admin';
$settings = $base.'/simplify-settings';
$tabs = ['appearance', 'general', 'app', 'addons'];
$items = [
    ['key' => 'appearance', 'url' => $settings.'?tab=appearance', 'tab' => true],
    ['key' => 'general', 'url' => $settings.'?tab=general', 'tab' => true],
    ['key' => 'website', 'url' => $base.'/simplify-website', 'tab' => false],
    ['key' => 'announcements', 'url' => $base.'/announcements', 'tab' => false],
    ['key' => 'addon:simplify-themes', 'url' => $base.'/simplify-themes', 'tab' => false],
    ['key' => 'addons', 'url' => $settings.'?tab=addons', 'tab' => true],
    ['key' => 'pelican', 'url' => $base.'/settings', 'tab' => false],
];
$cases = [
    [$settings, 'appearance', 'the settings page opens on its first tab'],
    [$settings.'?tab=general', 'general', 'a tab of the settings page'],
    [$settings.'?tab=nothing', 'appearance', 'an unknown tab is the first one'],
    [$base.'/simplify-website', 'website', 'Website, a settings page of its own, has the row'],
    [$base.'/announcements/12/edit', 'announcements', 'a page under Announcements has the row'],
    [$base.'/simplify-themes', null, 'an add-on\'s own page has no row of Simplify\'s settings'],
    [$base.'/simplify-themes/edit/3', null, 'nor a page under it'],
    [$base.'/settings', null, 'Pelican\'s settings have no row'],
    [$base.'/servers', null, 'other pages have no row'],
];
$failures = [];
foreach ($cases as [$url, $want, $what]) {
    $got = SettingsNav::active($items, $url, $settings, $tabs);
    if ($got !== $want) {
        $failures[] = $what.': '.json_encode($got);
    }
}
if ($failures) {
    echo "FAIL settings row:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS settings row only over Simplify's own settings\n";
