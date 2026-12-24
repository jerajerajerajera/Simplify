<?php

// Every language has exactly the English keys of every file, and keeps every :placeholder of the English text.
// And every text the code asks for by name exists: a missing one shows as "simplify::dashboard.ui.create_server" (K-B183).
declare(strict_types=1);

function flat(array $lines, string $prefix = ''): array
{
    $out = [];
    foreach ($lines as $key => $value) {
        if (is_array($value)) {
            $out += flat($value, $prefix.$key.'.');
        } else {
            $out[$prefix.$key] = $value;
        }
    }

    return $out;
}

$root = __DIR__.'/../lang';
$failures = [];
$files = array_map('basename', glob($root.'/en/*.php'));
$locales = array_map('basename', glob($root.'/*', GLOB_ONLYDIR));
foreach ($locales as $locale) {
    foreach ($files as $file) {
        $path = "$root/$locale/$file";
        if (! is_file($path)) {
            $failures[] = "$locale: $file is missing";

            continue;
        }
        $en = flat(require "$root/en/$file");
        $lines = flat(require $path);
        foreach (array_diff_key($en, $lines) as $key => $_) {
            $failures[] = "$locale/$file: missing $key";
        }
        foreach (array_diff_key($lines, $en) as $key => $_) {
            $failures[] = "$locale/$file: unknown key $key";
        }
        foreach (array_intersect_key($lines, $en) as $key => $text) {
            preg_match_all('/:[a-z_]+/', $en[$key], $want);
            preg_match_all('/:[a-z_]+/', (string) $text, $have);
            $lost = array_diff($want[0], $have[0]);
            if ($lost) {
                $failures[] = "$locale/$file: $key lost ".implode(', ', $lost);
            }
        }
    }
}
$known = [];
foreach ($files as $file) {
    foreach (flat(require "$root/en/$file") as $key => $_) {
        // Each group of texts counts too: some code reads a whole group at once.
        for ($name = basename($file, '.php').'.'.$key; str_contains($name, '.'); $name = substr($name, 0, (int) strrpos($name, '.'))) {
            $known[$name] = true;
        }
    }
}
$asked = 0;
foreach (['src', 'resources'] as $folder) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/../$folder", FilesystemIterator::SKIP_DOTS)) as $source) {
        if ($source->getExtension() !== 'php') {
            continue;
        }
        $code = (string) file_get_contents($source->getPathname());
        // Only whole names: one that the code puts together ('simplify::settings.'.$key) goes on after the quote.
        preg_match_all("/(?:__|trans|trans_choice)\(['\"]simplify::([a-z_-]+(?:\.\w+)+)['\"]\s*[,)]/", $code, $full);
        // The views' own short form, $u('create_server') for dashboard.ui.create_server.
        preg_match_all("/\\\$u\('(\w+(?:\.\w+)*)'/", $code, $short);
        foreach ([...$full[1], ...array_map(fn (string $key) => 'dashboard.ui.'.$key, $short[1])] as $name) {
            $asked++;
            if (! isset($known[$name])) {
                $failures[] = $source->getFilename().": asks for $name, which no language has";
            }
        }
    }
}
if ($asked < 500) {
    $failures[] = "only $asked texts found in the code; the search no longer works";
}
if ($failures) {
    echo "FAIL translations:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo 'PASS '.count($locales).' languages have every key and placeholder, and every text the code asks for exists'."\n";
