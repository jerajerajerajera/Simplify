<?php

// The public add-on API (ADDONS.md, "Versions and guarantees"): every name ADDONS.md promises still exists in the code,
// every Addon method is described in ADDONS.md, and the example add-on only overrides methods Addon has.
declare(strict_types=1);

require __DIR__.'/../src/Addons/Addon.php';
require __DIR__.'/../src/Addons/Button.php';
require __DIR__.'/../examples/hello-addon/src/HelloAddon.php';

use Hello\Addon\HelloAddon;
use Simplify\Core\Addons\Addon;

$root = dirname(__DIR__);
$docs = (string) file_get_contents($root.'/ADDONS.md');
$failures = [];
$check = function (bool $ok, string $what) use (&$failures): void {
    if (! $ok) {
        $failures[] = $what;
    }
};

// Helpers: file => public static methods and public constants that add-ons may use.
$helpers = [
    'src/Subdomains/Subdomains.php' => ['ready', 'domain', 'check', 'suggest', 'allocationFor', 'address', 'gameAddress', 'state', 'request'],
    'src/Server/Looks.php' => ['for', 'save', 'COLORS', 'DIRECTORY'],
    'src/Support/PanelSettings.php' => ['friendsMode', 'supportUrl'],
    'src/Embed/Services/EmbedServers.php' => ['visible', 'setVisible'],
    'src/Health/HostHealth.php' => ['cached'],
    'src/Filament/Admin/Pages/Settings.php' => ['addonUrl'],
];
foreach ($helpers as $file => $names) {
    $code = (string) file_get_contents($root.'/'.$file);
    $class = basename($file, '.php');
    $check(str_contains($docs, $class), "ADDONS.md names $class");
    foreach ($names as $name) {
        $pattern = ctype_upper($name[0]) ? '/public const '.$name.'\b/' : '/public static function '.$name.'\(/';
        $check((bool) preg_match($pattern, $code), "$class::$name is still public in $file");
        $check(str_contains($docs, $name), "ADDONS.md names $class::$name");
    }
}

// Tags, events, render hooks, attributes, CSS classes and the partial: each is in the code and in ADDONS.md.
$code = '';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/src', FilesystemIterator::SKIP_DOTS)) as $file) {
    $code .= file_get_contents((string) $file);
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources', FilesystemIterator::SKIP_DOTS)) as $file) {
    $code .= file_get_contents((string) $file);
}
$names = ['simplify.addons', 'simplify.problems', 'simplify.push', 'simplify.embed.server', 'simplify:create', 'simplify::problem.actions',
    'data-simplify-unsaved', 'data-simplify-save', 'SimplifyUnsaved', 's-fit', 'ps-card-background', 'ps-card-logo', 'ps-card-title'];
foreach ($names as $name) {
    $check(str_contains($code, $name), "the code still has $name");
    $check(str_contains($docs, $name), "ADDONS.md names $name");
}
$check(is_file($root.'/resources/views/partials/page-head.blade.php') && str_contains($docs, 'simplify::partials.page-head'), 'the partial simplify::partials.page-head is there and described');

// Every method of Addon is described, and the list of versions reaches the current one.
foreach ((new ReflectionClass(Addon::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
    $check(str_contains($docs, '`'.$method->name.'('), 'ADDONS.md describes Addon::'.$method->name.'()');
}
$check(str_contains($docs, Addon::API.' since'), 'ADDONS.md lists Addon::API '.Addon::API.' under "Rules"');

// The example add-on only uses what Addon has, and needs only id() and name() plus what it shows.
$example = new ReflectionClass(HelloAddon::class);
$check($example->isSubclassOf(Addon::class), 'the example extends Addon');
foreach ($example->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
    $check(method_exists(Addon::class, $method->name), 'the example only overrides Addon methods, not '.$method->name.'()');
}

if ($failures) {
    echo "FAIL public add-on API:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS public add-on API\n";
