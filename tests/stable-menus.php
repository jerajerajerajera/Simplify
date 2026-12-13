<?php

// Menus and options that did not add up in the stable check (13-12), read from the code without a panel:
// - K-B151 Announcements had "Create & create another" next to Create;
// - K-B152 the setup said "Set up in the last step" for an add-on (Themes) that asks nothing there;
// - K-B148 Appearance offered an accent colour while a theme for everyone (Themes) sets the colours;
// - K-B153 Settings › Add-ons and Simplify add-ons overlapped: every add-on with settings is now a leaf (Jeroen: A).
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
check(str_contains($page, 'if ($url = self::addonLeafUrl($addon))') && ! str_contains($page, "! \$addon['form']"), 'every add-on with settings is a leaf under Simplify add-ons (K-B153)');
check(! str_contains($list, '<details') && substr_count($list, '@livewire(') === 1 && str_contains($list, "@livewire(\$one['form']"), 'the add-on list holds no settings forms; only one add-on\'s page does (K-B153)');

$en = require __DIR__.'/../lang/en/setup.php';
$settings = require __DIR__.'/../lang/en/settings.php';
check(isset($en['set_up_on_page']) && isset($settings['appearance']['accent_theme']), 'the new texts are in English');

if ($failures !== []) {
    echo 'FAIL stable menus: '.implode('; ', $failures)."\n";
    exit(1);
}
echo "PASS stable menus\n";
