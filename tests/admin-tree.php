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
    // V71: by subject. Pelican's pages, Simplify's settings and the add-ons' parts stand together, in the plan's order
    // and not in the order they are given; K-B149: Plugins, Panel logs and Activity are the group System. K-B72: the
    // pages Pelican added in rc.3 (Activity) and rc.4 (Backups) stand with Pelican's pages, not under plugins.
    $want = [
        'settings' => '[["servers",["serverresource","page:create-servers","eggresource","backupresource"]],["nodes",["noderesource"]],["people",["userresource","roleresource","announcementresource"]],["look",["settings:appearance","page:themes","settings:app"]],["website",["embedsettings"]],["connections",["page:game-sites","page:billing","apikeyresource"]],["settings",["settings:general","settings:emails","settings:pelican-oauth","page:smoke"]],["system",["pluginresource","listlogs","activityresource"]],["health",["health"]],["addons",["hosting"]],["extensions",["sitedirectory"]]]',
        // Someone who may open Pelican's settings and not Simplify's: Pelican's page as one line.
        'none' => '[["servers",["serverresource","eggresource","backupresource"]],["nodes",["noderesource"]],["people",["userresource","roleresource","announcementresource"]],["website",["embedsettings"]],["connections",["apikeyresource"]],["settings",["settings"]],["system",["pluginresource","listlogs","activityresource"]],["health",["health"]],["addons",["hosting"]],["extensions",["sitedirectory"]]]',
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
    if (array_column(array_filter($tree, fn (array $s) => $s['apart']), 'key') !== ['addons']) {
        $failures[] = 'only Simplify add-ons starts the part apart';
    }
    // An address without a line of its own marks the line it belongs to.
    $aliases = fn (string $key) => array_column($section($tree, $key)['aliases'] ?? [], 'key');
    if ($aliases('system') !== ['settings:addons'] || $aliases('settings') !== ['settings:emails-design'] || $aliases('servers') !== ['addon:simplify-eggupdates']) {
        $failures[] = 'an address without a line does not belong to its line: '.json_encode([$aliases('system'), $aliases('settings'), $aliases('servers')]);
    }
    // Without any add-on that says nothing about its place, Pelican plugins start the part apart.
    $items = array_values(array_filter($data['items'], fn (array $item) => ($item['origin'] ?? '') !== 'addon'));
    $plugins = AdminTree::group($items, $data['menu']);
    if (array_column(array_filter($plugins, fn (array $s) => $s['apart']), 'key') !== ['extensions']) {
        $failures[] = 'without loose add-ons Pelican plugins stands apart';
    }
    // K-B97: one add-on with its own page shows under its own name, not as "Simplify add-ons".
    $addons = $section($tree, 'addons');
    if ($addons === null || $addons['single'] || array_column($addons['pages'], 'key') !== ['hosting']) {
        $failures[] = 'one add-on page stands under its own name: '.json_encode($addons);
    }
    if (! ($section($tree, 'health')['single'] ?? false)) {
        $failures[] = 'Health, one page, still opens as one line';
    }
    // V71: whoever has one page of a group reads that page's name, such as Tickets instead of People.
    $only = AdminTree::group(array_values(array_filter($data['items'], fn (array $item) => $item['key'] === 'userresource')), []);
    if (count($only) !== 1 || ! $only[0]['single'] || $only[0]['label'] !== $only[0]['pages'][0]['label'] || $only[0]['key'] !== 'people') {
        $failures[] = 'a group with one page does not carry the name of that page: '.json_encode($only);
    }
    // V71: a line is named after what someone looks for; Plugins holds the add-ons too and says so.
    if (($section($tree, 'system')['pages'][0]['label'] ?? '') !== 'simplify::menu.pages.plugins') {
        $failures[] = 'Plugins does not say it holds the add-ons';
    }
    foreach ($failures as $failure) {
        echo "FAIL $failure\n";
    }
    echo $failures === [] ? "PASS admin tree: groups and every page once\n" : '';
    exit($failures === [] ? 0 : 1);
}
