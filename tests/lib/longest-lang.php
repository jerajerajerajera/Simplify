<?php

// The widest text every translation key has in any language, as one set of language files: what a screen looks like
// when every label is as long as its longest translation (K-B115). For tests only; the plugin never loads this.
//
//   php tests/lib/longest-lang.php <word|text> <plugin folder> <file in lang/en, such as dashboard.php>  > that file
//
// word: per key the translation with the longest single word (a German or Finnish compound in a tile or a tab).
// text: per key the translation that is longest as a whole (a Greek or Hungarian sentence in a row or a button).
// Prints the language file; the caller writes it where the panel reads its English texts (checks.yml).
declare(strict_types=1);

[$mode, $plugin, $file] = [$argv[1] ?? '', rtrim($argv[2] ?? '', '/'), basename($argv[3] ?? '')];
if (! in_array($mode, ['word', 'text'], true) || $file === '' || ! is_file($plugin.'/lang/en/'.$file)) {
    echo "usage: php longest-lang.php <word|text> <plugin folder> <file in lang/en>\n";
    exit(2);
}

// Chinese, Japanese and Korean characters are about twice as wide as a Latin letter and break after every character.
const WIDE = '\x{1100}-\x{115F}\x{2E80}-\x{A4CF}\x{AC00}-\x{D7A3}\x{F900}-\x{FAFF}\x{FE30}-\x{FE4F}\x{FF00}-\x{FF60}';

function width(string $text): float
{
    return mb_strlen($text) + 0.8 * preg_match_all('/['.WIDE.']/u', $text);
}

// The text as a browser lays it out: no tags, one space between words, a placeholder as a short word.
function shown(string $text): string
{
    return trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) preg_replace('/:[a-z_]+/i', 'xxxxx', $text))));
}

function score(string $text, string $mode): float
{
    $text = shown($text);
    if ($mode === 'text') {
        return width($text);
    }
    $words = preg_split('/[\s\-\x{00AD}\x{200B}]+/u', (string) preg_replace('/['.WIDE.']/u', ' ', $text)) ?: [];

    return (float) max([0.0, ...array_map(width(...), $words)]);
}

/** @return array<string, string> */
function leaves(array $texts, string $prefix = ''): array
{
    $flat = [];
    foreach ($texts as $key => $value) {
        $name = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        $flat += is_array($value) ? leaves($value, $name) : [$name => (string) $value];
    }

    return $flat;
}

function put(array &$texts, string $name, string $value): void
{
    $at = &$texts;
    foreach (explode('.', $name) as $key) {
        $at[$key] = is_array($at[$key] ?? null) ? $at[$key] : [];
        $at = &$at[$key];
    }
    $at = $value;
}

$english = leaves(require $plugin.'/lang/en/'.$file);
$best = [];
foreach (glob($plugin.'/lang/*', GLOB_ONLYDIR) ?: [] as $folder) {
    $translated = is_file($folder.'/'.$file) ? leaves(require $folder.'/'.$file) : [];
    foreach (array_intersect_key($translated, $english) as $name => $value) {
        $score = score($value, $mode);
        if (! isset($best[$name]) || $score > $best[$name][0]) {
            $best[$name] = [$score, $value];
        }
    }
}
$longest = [];
foreach ($english as $name => $value) {
    put($longest, $name, $best[$name][1] ?? $value);
}
echo "<?php\n\nreturn ".var_export($longest, true).";\n";
