<?php

// Uploaded backgrounds and banners become WebP of at most 1920 px wide, upright, with their transparency; anything
// that cannot be converted well is kept as it is. Run: php tests/picture.php
declare(strict_types=1);

require __DIR__.'/../src/Support/Picture.php';

use Simplify\Core\Support\Picture;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}

/** A picture of $w × $h with some detail, as $type ('png' or 'jpeg'); $clear leaves the top-left corner transparent. */
function picture(int $w, int $h, string $type, bool $clear = false): string
{
    $image = imagecreatetruecolor($w, $h);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    mt_srand(7);
    for ($y = 0; $y < $h; $y += 4) {
        for ($x = 0; $x < $w; $x += 4) {
            imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, imagecolorallocate($image, intdiv($x * 255, $w), intdiv($y * 255, $h), mt_rand(0, 255)));
        }
    }
    if ($clear) {
        imagefilledrectangle($image, 0, 0, 40, 40, imagecolorallocatealpha($image, 0, 0, 0, 127));
    }
    ob_start();
    $type === 'png' ? imagepng($image) : imagejpeg($image, null, 92);

    return (string) ob_get_clean();
}

if (! function_exists('imagewebp')) {
    echo "SKIP picture: this PHP has no WebP in GD\n";
    exit(0);
}

$wide = Picture::webp(picture(3000, 1500, 'png'));
$size = $wide === null ? false : getimagesizefromstring($wide);
check($size !== false && $size[2] === IMAGETYPE_WEBP, 'a large PNG becomes WebP');
check($size !== false && $size[0] === 1920 && $size[1] === 960, 'a large picture is made 1920 px wide, keeping its shape (got '.($size === false ? '-' : $size[0].'x'.$size[1]).')');

$png = picture(800, 400, 'png');
$small = Picture::webp($png);
check($small !== null && strlen($small) < strlen($png), 'a small PNG becomes a smaller WebP');
check($small !== null && getimagesizefromstring($small)[0] === 800, 'a small picture keeps its size');

$clear = Picture::webp(picture(800, 400, 'png', true));
$back = $clear === null ? false : imagecreatefromstring($clear);
check($back !== false && ((imagecolorat($back, 5, 5) >> 24) & 0x7F) > 120, 'a transparent corner stays transparent');

$turned = Picture::webp(picture(400, 200, 'jpeg'), 6);
$size = $turned === null ? false : getimagesizefromstring($turned);
check($size !== false && $size[0] === 200 && $size[1] === 400, 'a phone photo taken upright (EXIF 6) is stored upright');

check(Picture::webp(picture(400, 200, 'jpeg'), 2) === null, 'a mirrored photo is kept as it is');
check(Picture::webp(picture(400, 200, 'jpeg'), null) === null, 'a JPEG whose rotation cannot be read is kept as it is');
check(Picture::webp('not a picture') === null, 'something that is no picture is kept as it is (and then refused by validation)');
if (function_exists('exif_read_data')) {
    $orientation = new ReflectionMethod(Picture::class, 'orientation');
    check($orientation->invoke(null, picture(40, 20, 'jpeg')) === 1, 'a JPEG without EXIF counts as upright');
    check($orientation->invoke(null, picture(40, 20, 'png')) === 1, 'a PNG counts as upright');
}

$root = dirname(__DIR__);
foreach (['src/Filament/Server/ServerPage.php', 'src/Embed/Filament/Website.php'] as $file) {
    $source = (string) file_get_contents($root.'/'.$file);
    check(str_contains($source, 'Picture::store(') && ! str_contains($source, '->storeAs('), "$file stores uploads through Picture::store");
}

if ($failures) {
    echo "FAIL picture:\n  ".implode("\n  ", $failures)."\n";
    exit(1);
}
echo "PASS picture: backgrounds and banners are stored as WebP of at most 1920 px\n";
