<?php

// Menus and options that did not add up in the stable check (13-12), read from the code without a panel:
// - K-B151 Announcements had "Create & create another" next to Create;
// - K-B152 the setup said "Set up in the last step" for an add-on (Themes) that asks nothing there;
// - K-B148 Appearance offered an accent colour while a theme for everyone (Themes) sets the colours;
// - K-B167 "Advanced" stood in the server menu without anything in it (someone with only the console, a suspended server);
// - K-B168 texts pointed to menus that were renamed (Settings › Website, Settings › Branding, Pelican › Mail);
// - K-B153 Settings › Add-ons and Simplify add-ons overlapped; since V72 every add-on has its own line under Settings › Plugins.
declare(strict_types=1);

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}
$read = fn (string $file) => (string) file_get_contents(__DIR__.'/../'.$file);

$manage = $read('src/Announcements/Filament/ManageAnnouncements.php');
check(str_contains($manage, '->createAnother(false)'), 'Announcements: Create has no "Create & create another" (K-B151)');

$catalog = $read('src/Addons/Catalog.php');
$cards = $read('resources/views/partials/setup-addons.blade.php');
check(str_contains($catalog, "'asks' =>") && str_contains($catalog, 'setupFields()'), 'the catalog knows which add-ons ask something in the setup (K-B152)');
check(str_contains($cards, "\$addon['asks'] ? 'simplify::setup.set_up_later' : 'simplify::setup.set_up_on_page'"), 'only an add-on that asks says "Set up in the last step" (K-B152)');

$fields = $read('src/Filament/Admin/SettingsFields.php');
check(str_contains($fields, "MailLook::themeAccent() !== null ? 'appearance.accent_theme' : 'appearance.accent_help'"), 'Appearance points to Themes while a theme sets the colours (K-B148)');

$page = $read('src/Filament/Admin/Pages/Settings.php');
$list = $read('resources/views/partials/addon-list.blade.php');
check(str_contains($page, "'key' => 'addon:'.\$row['id'], 'group' => 'addons', 'label' => \$row['name']"), 'an add-on with settings has a line of its own, by its name, under Settings › Plugins (K-B153, V72)');
check(! str_contains($list, '<details') && substr_count($list, '@livewire(') === 1 && str_contains($list, "@livewire(\$one['form']"), 'the add-on list holds no settings forms; only one add-on\'s page does (K-B153)');

$server = $read('resources/views/pages/server.blade.php');
check(preg_match('/@if \(\$menu\[\'advanced\'\] !== \[\]\)\s*<details class="ps-server-menu-more"/', $server) === 1, 'no Advanced in the server menu when it holds nothing (K-B167)');

foreach (glob(__DIR__.'/../lang/*', GLOB_ONLYDIR) ?: [] as $folder) {
    foreach (glob($folder.'/*.php') ?: [] as $file) {
        check(preg_match('/(?:Settings › (?:Website|Branding|Look)|Pelican › Mail)\b/u', (string) file_get_contents($file)) !== 1, basename($folder).'/'.basename($file).' names a menu that no longer exists; use MenuPath (K-B168)');
    }
    $embed = require $folder.'/embed.php';
    foreach ([$embed['settings']['auto_off'], $embed['settings']['auto_link'], $embed['settings']['state_permission_help'], $embed['settings']['permission_rules_step_save'], $embed['status']['no_cloudflare']] as $text) {
        check(str_contains($text, ':page') && ! str_contains($text, 'Subdomains'), basename($folder).'/embed.php names the page Domains itself instead of asking the menu (K-B168, V72)');
    }
}

$en = require __DIR__.'/../lang/en/setup.php';
$settings = require __DIR__.'/../lang/en/settings.php';
check(isset($en['set_up_on_page']) && isset($settings['appearance']['accent_theme']), 'the new texts are in English');

if ($failures !== []) {
    echo 'FAIL stable menus: '.implode('; ', $failures)."\n";
    exit(1);
}
echo "PASS stable menus\n";
