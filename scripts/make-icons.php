<?php

/**
 * Generates the site icons and share image from the original HENEX wordmark
 * (database/seeders/media/logo/henex-logo.png). Small icons use the wordmark's "H".
 *
 *   php scripts/make-icons.php
 *
 * Writes into public/: favicon.ico (16/32/48), favicon-32.png, apple-touch-icon.png,
 * icon-192.png, icon-512.png, icon-maskable-512.png, images/henex-logo.png, images/henex-og.jpg
 * Needs the GD extension. The share image text uses Windows fonts when present.
 */

$root = dirname(__DIR__);
$public = "$root/public";
$source = "$root/database/seeders/media/logo/henex-logo.png";
is_file($source) || exit("Missing $source\n");
@mkdir("$public/images", 0775, true);

$logo = imagecreatefrompng($source);
imagepalettetotruecolor($logo);
imagealphablending($logo, false);
imagesavealpha($logo, true);
[$lw, $lh] = [imagesx($logo), imagesy($logo)];

// Width of the first letter: columns up to the first fully transparent one.
$opaque = function (int $x) use ($logo, $lh): bool {
    for ($y = 0; $y < $lh; $y++) {
        if (((imagecolorat($logo, $x, $y) >> 24) & 0x7F) < 120) {
            return true;
        }
    }

    return false;
};
$x0 = 0;
while ($x0 < $lw && ! $opaque($x0)) {
    $x0++;
}
$x1 = $x0;
while ($x1 < $lw && $opaque($x1)) {
    $x1++;
}
$hw = $x1 - $x0;

/** Square canvas with the "H" centred; $fill = share of the canvas the letter may take. */
function icon(int $size, ?array $bg, float $fill): GdImage
{
    global $logo, $x0, $hw, $lh;

    $im = imagecreatetruecolor($size, $size);
    imagealphablending($im, false);
    imagefill($im, 0, 0, $bg ? imagecolorallocate($im, ...$bg) : imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, true);
    imagesavealpha($im, true);

    $scale = $size * $fill / max($hw, $lh);
    [$w, $h] = [(int) round($hw * $scale), (int) round($lh * $scale)];
    imagecopyresampled($im, $logo, intdiv($size - $w, 2), intdiv($size - $h, 2), $x0, 0, $w, $h, $hw, $lh);

    return $im;
}

function png(GdImage $im): string
{
    ob_start();
    imagepng($im, null, 9);

    return ob_get_clean();
}

$white = [255, 255, 255];

copy($source, "$public/images/henex-logo.png");
file_put_contents("$public/favicon-32.png", png(icon(32, null, 1.0)));
file_put_contents("$public/icon-192.png", png(icon(192, null, 0.9)));
file_put_contents("$public/icon-512.png", png(icon(512, null, 0.9)));
file_put_contents("$public/apple-touch-icon.png", png(icon(180, $white, 0.62)));
file_put_contents("$public/icon-maskable-512.png", png(icon(512, $white, 0.5)));

// favicon.ico with PNG-compressed entries
$entries = array_map(fn (int $s) => [$s, png(icon($s, null, 1.0))], [16, 32, 48]);
$ico = pack('vvv', 0, 1, count($entries));
$offset = 6 + 16 * count($entries);
foreach ($entries as [$s, $data]) {
    $ico .= pack('CCCCvvVV', $s, $s, 0, 0, 1, 32, strlen($data), $offset);
    $offset += strlen($data);
}
file_put_contents("$public/favicon.ico", $ico . implode('', array_column($entries, 1)));

// Share image 1200 × 630: wordmark on the site's dark surface
$og = imagecreatetruecolor(1200, 630);
imagefill($og, 0, 0, imagecolorallocate($og, 0x0B, 0x0E, 0x13));
$grid = imagecolorallocate($og, 0x15, 0x1A, 0x22);
for ($x = 0; $x <= 1200; $x += 60) {
    imageline($og, $x, 0, $x, 630, $grid);
}
for ($y = 30; $y <= 630; $y += 60) {
    imageline($og, 0, $y, 1200, $y, $grid);
}
$w = 640;
$h = (int) round($w * $lh / $lw);
imagecopyresampled($og, $logo, 90, 215, 0, 0, $w, $h, $lw, $lh);

$mono = 'C:/Windows/Fonts/consola.ttf';
if (is_file($mono)) {
    $muted = imagecolorallocate($og, 0x9A, 0xA3, 0xAF);
    imagettftext($og, 30, 0, 92, 390, imagecolorallocate($og, 255, 255, 255), $mono, 'UZBEKISTAN');
    imagettftext($og, 27, 0, 92, 440, $muted, $mono, 'Barcode scanners / Official distributor');
    imagettftext($og, 24, 0, 92, 560, $muted, $mono, 'henex.uz');
}
imagejpeg($og, "$public/images/henex-og.jpg", 90);

echo "Icons written to $public (H glyph: {$hw}px wide)\n";
