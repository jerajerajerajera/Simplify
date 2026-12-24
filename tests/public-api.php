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
    'src/Embed/Services/Sharing.php' => ['allowed'],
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
$names = ['simplify.addons', 'simplify.problems', 'simplify.push', 'simplify.embed.server', 'simplify.share.incident', 'simplify:create', 'simplify::problem.actions',
    'data-simplify-unsaved', 'data-simplify-save', 'SimplifyUnsaved', 's-fit', 'ps-card-background', 'ps-card-logo', 'ps-card-title',
    // The parts of a server card a theme may move, hide or restyle (API 16).
    'ps-card-part-icon', 'ps-card-part-egg', 'ps-card-part-title', 'ps-card-part-motd', 'ps-card-part-status', 'ps-card-part-dot',
    'ps-card-part-game', 'ps-card-part-badge', 'ps-card-part-extras', 'ps-card-part-players', 'ps-card-part-open', 'data-status'];
foreach ($names as $name) {
    $check(str_contains($code, $name), "the code still has $name");
    $check(str_contains($docs, $name), "ADDONS.md names $name");
}
// Themes before the part classes finds the player count as the first element of the card's bottom row: it stays first.
$check((bool) preg_match('/class="ps-card-bottom"[^>]*>\s*<span class="ps-card-part-players"/', $code), 'the player count is still the first element of .ps-card-bottom');
// CPU and RAM get their class from the metric's key, so the code holds the two names in one piece.
$check(str_contains($code, "'ps-card-part-'+metric.key"), 'the code still gives CPU and RAM their ps-card-part- class');
$check(str_contains($docs, 'ps-card-part-cpu') && str_contains($docs, 'ps-card-part-ram'), 'ADDONS.md names ps-card-part-cpu and ps-card-part-ram');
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

// The shape of every public method: a changed parameter, type or default breaks an add-on that calls or overrides it
// (a method an add-on overrides with another signature is a fatal error in PHP). tests/public-api.signatures holds each
// one as it was promised; a line there never changes within 2.x, new ones are added.
$signature = function (string $file, string $name) use ($root): ?string {
    $code = (string) file_get_contents($root.'/'.$file);
    if (ctype_upper($name[0])) {
        return preg_match('/public const '.$name.'\b/', $code) ? 'const' : null;
    }
    if (! preg_match('/public (?:static )?function '.$name.'\(([^{;]*?)\)(\s*:\s*[^\s{;]+)?\s*(?:\{|;)/s', $code, $found)) {
        return null;
    }
    $parameters = trim((string) preg_replace('/\s+/', ' ', $found[1]));
    $parameters = (string) preg_replace('/\b(?:public|protected|private|readonly) /', '', rtrim($parameters, ', '));

    return '('.$parameters.')'.(isset($found[2]) ? ': '.trim($found[2], ": \n") : '');
};
$now = [];
foreach ((new ReflectionClass(Addon::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
    $now['Addon::'.$method->name] = $signature('src/Addons/Addon.php', $method->name);
}
$now['Button::__construct'] = $signature('src/Addons/Button.php', '__construct');
$now['ThemeHooks::all'] = $signature('src/Themes/ThemeHooks.php', 'all');
foreach ($helpers as $file => $names) {
    foreach ($names as $name) {
        $now[basename($file, '.php').'::'.$name] = $signature($file, $name);
    }
}
$kept = [];
foreach (file($root.'/tests/public-api.signatures', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if ($line[0] !== '#') {
        [$name, $shape] = explode(' ', $line, 2);
        $kept[$name] = $shape;
    }
}
$lowest = (int) ($kept['Addon::API>='] ?? 0);
unset($kept['Addon::API>=']);
foreach ($kept as $name => $shape) {
    $check(($now[$name] ?? null) === $shape, "$name is still $shape (tests/public-api.signatures), not ".($now[$name] ?? 'gone'));
}
foreach ($now as $name => $shape) {
    $check(isset($kept[$name]), "$name is in tests/public-api.signatures (add the line: $name $shape)");
}
$check($lowest > 0 && $lowest <= Addon::API, 'Addon::API never goes down: at least '.$lowest.' (tests/public-api.signatures)');

// Names that are not public API, but that a released add-on of ours builds on (tests/first-party.names: the name and
// who uses it). They stay in the code until those add-ons have a release without them; then the line goes.
foreach (file($root.'/tests/first-party.names', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if ($line[0] !== '#') {
        [$name, $users] = array_map('trim', explode('|', $line, 2));
        $check((bool) preg_match('/(?<![\w-])'.preg_quote($name, '/').'(?![\w-])/', $code), "the code still has $name, which $users builds on (tests/first-party.names)");
    }
}

if ($failures) {
    echo "FAIL public add-on API:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS public add-on API\n";
