<?php
/**
 * Stoots website: builds the site's icon set and share image from the Stoots logo (public/static/img/logo.png, copied
 * unchanged from the Stoots repository's web/assets/logo.png; public/favicon.svg and static/img/logo.svg are its SVG).
 * Run by hand after changing the logo:  php scripts/make-icons.php
 *
 *   public/favicon.ico                      16, 32 and 48 px (PNG inside ICO): browsers and crawlers ask for
 *                                           /favicon.ico whatever the page says
 *   public/apple-touch-icon.png             180 px, on solid white (iOS rounds the corners itself and would fill
 *                                           transparency with black)
 *   public/static/img/icon-32.png           tab icon for browsers that prefer a PNG
 *   public/static/img/icon-192.png          web manifest / Android
 *   public/static/img/icon-512.png          web manifest, large
 *   public/static/img/icon-maskable-512.png Android home screen: the logo inside the safe zone on solid white, so any
 *                                           mask shape (circle, squircle...) keeps it whole
 *   public/static/img/og.png                1200 x 630 share image: the logo and name on the Stoots gradient
 *   public/site.webmanifest                 the web app manifest, listing the 192, 512 and maskable 512 icons
 *
 * Colours are Stoots' own: pink #e22c5b to blue #123791.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const PINK = [0xE2, 0x2C, 0x5B];
const BLUE = [0x12, 0x37, 0x91];
$root = dirname(__DIR__);
$logo = imagecreatefrompng("$root/public/static/img/logo.png");
if (!$logo) {
    fwrite(STDERR, "Can't read public/static/img/logo.png\n");
    exit(1);
}

/** A transparent (or $bg-filled) square canvas of $size px. */
function canvas(int $w, int $h, ?array $bg = null)
{
    $im = imagecreatetruecolor($w, $h);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, $bg ? imagecolorallocate($im, ...$bg) : imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, true);
    return $im;
}

/** Draws the logo onto $im, fitted into a $box px square centred on ($cx, $cy), keeping its shape. */
function place($im, $logo, int $box, int $cx, int $cy): void
{
    $lw = imagesx($logo);
    $lh = imagesy($logo);
    $k = $box / max($lw, $lh);
    $w = (int) round($lw * $k);
    $h = (int) round($lh * $k);
    imagecopyresampled($im, $logo, (int) round($cx - $w / 2), (int) round($cy - $h / 2), 0, 0, $w, $h, $lw, $lh);
}

/** The logo alone at $size px: transparent around it, or on $bg, filling $scale of the square. */
function icon($logo, int $size, ?array $bg = null, float $scale = 1.0)
{
    $im = canvas($size, $size, $bg);
    place($im, $logo, (int) round($size * $scale), intdiv($size, 2), intdiv($size, 2));
    return $im;
}

function png($im): string
{
    ob_start();
    imagepng($im, null, 9);
    return (string) ob_get_clean();
}

$write = function (string $path, string $data) use ($root) {
    file_put_contents("$root/$path", $data);
    echo str_pad($path, 42), strlen($data), " bytes\n";
};

$white = [0xFF, 0xFF, 0xFF];
$write('public/static/img/icon-32.png', png(icon($logo, 32)));
$write('public/static/img/icon-192.png', png(icon($logo, 192)));
$write('public/static/img/icon-512.png', png(icon($logo, 512)));
$write('public/static/img/icon-maskable-512.png', png(icon($logo, 512, $white, 0.66)));
$write('public/apple-touch-icon.png', png(icon($logo, 180, $white, 0.8)));

// ICO: a directory of entries, each pointing at a PNG (supported by every current browser).
$images = [];
foreach ([16, 32, 48] as $size) {
    $images[$size] = png(icon($logo, $size));
}
$ico = pack('vvv', 0, 1, count($images));
$offset = 6 + 16 * count($images);
foreach ($images as $size => $data) {
    $ico .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($data), $offset);
    $offset += strlen($data);
}
$write('public/favicon.ico', $ico . implode('', $images));

// The share image: a diagonal pink-to-blue gradient, a white tile holding the logo, and the name and tagline in white
// when a bold TrueType font can be found (DejaVu on Linux, Segoe UI or Arial on Windows, Helvetica on macOS).
$W = 1200;
$H = 630;
$og = canvas($W, $H, $white);
for ($x = 0; $x < $W; $x++) {
    for ($y = 0; $y < $H; $y += 1) {
        $t = ($x / $W + $y / $H) / 2;
        $c = [];
        for ($i = 0; $i < 3; $i++) {
            $c[] = (int) round(PINK[$i] + (BLUE[$i] - PINK[$i]) * $t);
        }
        imagesetpixel($og, $x, $y, imagecolorallocate($og, ...$c));
    }
}
$tile = 300;
$tx = 110;
$ty = intdiv($H - $tile, 2);
$whiteC = imagecolorallocate($og, ...$white);
$r = 48;
imagefilledrectangle($og, $tx + $r, $ty, $tx + $tile - $r, $ty + $tile, $whiteC);
imagefilledrectangle($og, $tx, $ty + $r, $tx + $tile, $ty + $tile - $r, $whiteC);
foreach ([[$tx + $r, $ty + $r], [$tx + $tile - $r, $ty + $r], [$tx + $r, $ty + $tile - $r], [$tx + $tile - $r, $ty + $tile - $r]] as $corner) {
    imagefilledellipse($og, $corner[0], $corner[1], 2 * $r, 2 * $r, $whiteC);
}
place($og, $logo, 220, $tx + intdiv($tile, 2), $ty + intdiv($tile, 2));
$font = null;
foreach (['/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', 'C:/Windows/Fonts/segoeuib.ttf', 'C:/Windows/Fonts/arialbd.ttf', '/Library/Fonts/Arial Bold.ttf'] as $f) {
    if (is_file($f)) {
        $font = $f;
        break;
    }
}
if ($font && function_exists('imagettftext')) {
    imagettftext($og, 110, 0, 480, 300, $whiteC, $font, 'Stoots');
    imagettftext($og, 30, 0, 486, 370, $whiteC, $font, 'A fast, light, safety-focused');
    imagettftext($og, 30, 0, 486, 420, $whiteC, $font, 'fediverse server.');
} else {
    echo "No TrueType font found: og.png has the logo but no words.\n";
}
$write('public/static/img/og.png', png($og));

// The web app manifest: a real file, so the web server serves it as it is (as application/manifest+json).
$manifest = [
    'name' => 'Stoots',
    'short_name' => 'Stoots',
    'description' => 'A fast, light, safety-focused fediverse server.',
    'start_url' => '/',
    'display' => 'standalone',
    'background_color' => '#ffffff',
    'theme_color' => '#e22c5b',
    'icons' => [
        ['src' => '/static/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => '/static/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ['src' => '/static/img/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
];
$write('public/site.webmanifest', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
