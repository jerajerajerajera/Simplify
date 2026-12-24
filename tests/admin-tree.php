<?php

// The groups of Admin tools and host mode (AdminTree) without a panel: every page once, in its group.
declare(strict_types=1);

namespace {
    function __(string $key): string
    {
        return $key;
    }
}

namespace Simplify\Core\Filament\Admin\Pages {
    final class Settings {}
}

namespace {
    require __DIR__.'/../src/Overview/AdminTree.php';

    use Simplify\Core\Overview\AdminTree;

    $data = json_decode((string) file_get_contents(__DIR__.'/admin-tree.json'), true);
    $shape = fn (array $tree) => json_encode(array_map(fn (array $s) => [$s['key'], array_map(fn (array $p) => $p['key'] ?? $p['label'], $s['pages'])], $tree));
    // V72: what you work with, then Settings, then Plugins, in the plan's order and not in the order they are given. K-B72:
    // the pages Pelican added in rc.3 (Activity) and rc.4 (Backups) stand with Pelican's pages, not under plugins. An
    // add-on's settings stand by its name under Settings › Plugins, also of an add-on that is not Simplify's (hello-addon);
    // pages of their own under Plugins, Simplify's first, then the others from A to Z.
    $top = '["health",["health"]],["servers",["serverresource","eggresource","backupresource"]],["nodes",["noderesource"]],["people",["userresource","roleresource","announcementresource"]],["logs",["activityresource","listlogs"]]';
    $want = [
        'settings' => "[$top".',["system",["settings:general","pluginresource","settings:maintenance","settings:emails","settings:signin","apikeyresource","settings:advanced"]],["appearance",["settings:appearance","settings:app"]],["website",["website:servers","website:share","website:style","website:code","website:status","website:alerts"]],["addons",["addon:simplify-eggupdates","addon:hello-addon","addon:simplify-toolkit"]],["plugin:page:themes",["page:themes"]],["plugin:page:tickets",["page:tickets"]],["plugin:page:reports",["page:reports"]],["plugin:hosting",["hosting"]],["plugin:sitedirectory",["sitedirectory"]]]',
        // Someone who may open Pelican's settings and not Simplify's: Pelican's page as one line.
        'none' => "[$top".',["system",["pluginresource","apikeyresource","settings"]],["website",["embedsettings"]],["plugin:hosting",["hosting"]],["plugin:sitedirectory",["sitedirectory"]]]',
    ];
    $failures = [];
    // Two add-ons place their pages themselves (adminPages): Pelican's menu items of theirs are not shown a second time.
    $placed = ['Simplify\\ServerMaker\\', 'Simplify\\EggUpdates\\'];
    foreach (['settings' => $data['menu'], 'none' => []] as $name => $menu) {
        $got = $shape(AdminTree::group($data['items'], $menu, $placed));
        if ($got !== $want[$name]) {
            $failures[] = "with $name settings menu: $got";
        }
    }
    $tree = AdminTree::group($data['items'], $data['menu'], $placed);
    $section = fn (array $tree, string $key) => array_values(array_filter($tree, fn (array $s) => $s['key'] === $key))[0] ?? null;
    $parts = array_column($tree, 'part', 'key');
    if (array_slice(array_values(array_unique($parts)), 0) !== ['', 'settings', 'plugins'] || $parts['logs'] !== '' || $parts['addons'] !== 'settings' || $parts['plugin:page:themes'] !== 'plugins') {
        $failures[] = 'the menu is not in three parts, in order: '.json_encode($parts);
    }
    // An address without a line of its own marks the line it belongs to.
    if (array_column($section($tree, 'system')['aliases'] ?? [], 'key') !== ['settings:addons']) {
        $failures[] = 'the list of add-ons does not belong to All plugins';
    }
    // The logo is for what Simplify made, never for a plugin of someone else.
    $logos = [...array_column(array_filter($tree, fn (array $s) => $s['ours']), 'key'), ...array_column(array_filter($section($tree, 'addons')['pages'], fn (array $p) => $p['ours']), 'key')];
    if ($logos !== ['plugin:page:themes', 'plugin:page:tickets', 'addon:simplify-eggupdates', 'addon:simplify-toolkit']) {
        $failures[] = 'the wrong lines have the Simplify logo: '.json_encode($logos);
    }
    // K-B97: one add-on is a line under Plugins, so the group's name says what it is.
    $one = $section(AdminTree::group([], [['key' => 'addon:hello-addon', 'group' => 'addons', 'label' => 'Hello', 'url' => '/x', 'ours' => false]]), 'addons');
    if ($one === null || $one['single'] || array_column($one['pages'], 'label') !== ['Hello']) {
        $failures[] = 'one add-on does not stand under Settings › Plugins: '.json_encode($one);
    }
    if (! ($section($tree, 'health')['single'] ?? false)) {
        $failures[] = 'Health, one page, still opens as one line';
    }
    // V71: whoever has one page of a group reads that page's name, such as Tickets instead of People.
    $only = AdminTree::group(array_values(array_filter($data['items'], fn (array $item) => $item['key'] === 'userresource')), []);
    if (count($only) !== 1 || ! $only[0]['single'] || $only[0]['label'] !== $only[0]['pages'][0]['label'] || $only[0]['key'] !== 'people') {
        $failures[] = 'a group with one page does not carry the name of that page: '.json_encode($only);
    }
    // Three things are called Plugins; the list of everything installed says so.
    if (array_column($section($tree, 'system')['pages'], 'label', 'key')['pluginresource'] !== 'simplify::menu.pages.plugins') {
        $failures[] = 'the list of plugins is not called All plugins';
    }
    foreach ($failures as $failure) {
        echo "FAIL $failure\n";
    }
    echo $failures === [] ? "PASS admin tree: groups and every page once\n" : '';
    exit($failures === [] ? 0 : 1);
}
