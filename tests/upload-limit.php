<?php

// How big a background may be (tester, rc.1): Simplify takes up to 10 MB, unless PHP on the panel takes less; the
// system check of the setup says so. Run: php tests/upload-limit.php
declare(strict_types=1);

require __DIR__.'/../src/Support/Picture.php';
require __DIR__.'/../src/Support/UploadLimit.php';

use Simplify\Core\Support\UploadLimit;

$failures = [];
/** megabytes() and phpTakesAll() for a PHP with these limits. */
function limits(string $upload, string $post): array
{
    $php = UploadLimit::php($upload, $post);

    return [UploadLimit::megabytes($php), UploadLimit::phpTakesAll($php)];
}

foreach ([
    ['2M', '8M', [2, false], 'PHP\'s 2 MB upload limit is the size shown, and the check fails'],
    ['64M', '8M', [8, false], 'a smaller post_max_size counts too'],
    ['100M', '100M', [10, true], 'with room in PHP the size is Simplify\'s own 10 MB, and the check passes'],
    ['0', '0', [10, true], 'no limit in PHP: 10 MB'],
    ['1G', '10M', [10, true], 'exactly 10 MB passes'],
] as [$upload, $post, $expected, $what]) {
    $got = limits($upload, $post);
    if ($got !== $expected) {
        $failures[] = $what.': '.json_encode($got);
    }
}
$banner = (string) file_get_contents(__DIR__.'/../src/Filament/Server/ServerPage.php');
if (! str_contains($banner, "'banner' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:'.UploadLimit::KILOBYTES]")) {
    $failures[] = 'the server card background is not checked against UploadLimit';
}

foreach ($failures as $failure) {
    echo "FAIL $failure\n";
}
echo $failures === [] ? "PASS upload limit: 10 MB for backgrounds, less when PHP takes less\n" : '';
exit($failures === [] ? 0 : 1);
