<?php
// Shared Code 39 barcode encoder/renderer (pure PHP + GD, no external libraries).

function code39Patterns(): array
{
    return [
        '0' => '000110100', '1' => '100100001', '2' => '001100001', '3' => '101100000',
        '4' => '000110001', '5' => '100110000', '6' => '001110000', '7' => '000100101',
        '8' => '100100100', '9' => '001100100',
        'A' => '100001001', 'B' => '001001001', 'C' => '101001000', 'D' => '000011001',
        'E' => '100011000', 'F' => '001011000', 'G' => '000001101', 'H' => '100001100',
        'I' => '001001100', 'J' => '000011100', 'K' => '100000011', 'L' => '001000011',
        'M' => '101000010', 'N' => '000010011', 'O' => '100010010', 'P' => '001010010',
        'Q' => '000000111', 'R' => '100000110', 'S' => '001000110', 'T' => '000010110',
        'U' => '110000001', 'V' => '011000001', 'W' => '111000000', 'X' => '010010001',
        'Y' => '110010000', 'Z' => '011010000',
        '-' => '010000101', '.' => '110000100', ' ' => '011000100', '$' => '010101000',
        '/' => '010100010', '+' => '010001010', '%' => '000101010', '*' => '010010100',
    ];
}

function sanitizeCode39Text(string $text): string
{
    $text = strtoupper($text);
    return preg_replace('/[^0-9A-Z\-\. \$\/\+%]/', '', $text);
}

// Draws the barcode into a GD image resource and returns it, or null if the text has no valid characters.
function buildCode39Image(string $text, float $scale = 1.0, int $barHeight = 0, bool $withLabel = true)
{
    $patterns = code39Patterns();
    $text = sanitizeCode39Text($text);
    if ($text === '') {
        return null;
    }

    $scale = max(0.25, min(3.0, $scale));
    $fullText = '*' . $text . '*';

    $narrow = max(1, (int) round(2 * $scale));
    $wide = $narrow * 3;
    $barHeight = $barHeight > 0 ? max(16, min(200, $barHeight)) : (int) round(100 * $scale);
    $quietZone = $narrow * 10;
    $intercharGap = $narrow;

    $barsWidth = $quietZone;
    foreach (str_split($fullText) as $char) {
        foreach (str_split($patterns[$char]) as $bit) {
            $barsWidth += ($bit === '1') ? $wide : $narrow;
        }
        $barsWidth += $intercharGap;
    }
    $barsWidth += $quietZone;

    $font = 3;
    $labelHeight = 0;
    if ($withLabel) {
        if ($scale < 0.7) {
            $font = 1;
        } elseif ($scale < 1.1) {
            $font = 2;
        } elseif ($scale < 1.5) {
            $font = 3;
        } else {
            $font = 5;
        }
        $labelHeight = imagefontheight($font) + 6;
    }
    $textWidth = $withLabel ? imagefontwidth($font) * strlen($text) : 0;
    $totalWidth = max($barsWidth, $textWidth + $quietZone * 2);
    $imgHeight = $barHeight + $labelHeight;

    $im = imagecreatetruecolor($totalWidth, $imgHeight);
    $white = imagecolorallocate($im, 255, 255, 255);
    $black = imagecolorallocate($im, 0, 0, 0);
    imagefilledrectangle($im, 0, 0, $totalWidth, $imgHeight, $white);

    $x = (int) (($totalWidth - $barsWidth) / 2) + $quietZone;
    foreach (str_split($fullText) as $char) {
        $isBar = true;
        foreach (str_split($patterns[$char]) as $bit) {
            $w = ($bit === '1') ? $wide : $narrow;
            if ($isBar) {
                imagefilledrectangle($im, $x, 0, $x + $w - 1, $barHeight - 1, $black);
            }
            $x += $w;
            $isBar = !$isBar;
        }
        $x += $intercharGap;
    }

    if ($withLabel) {
        $textX = (int) (($totalWidth - $textWidth) / 2);
        imagestring($im, $font, max(0, $textX), $barHeight + 3, $text, $black);
    }

    return $im;
}

function eanDigitPatterns(): array
{
    return [
        'L' => [
            '0' => '0001101', '1' => '0011001', '2' => '0010011', '3' => '0111101', '4' => '0100011',
            '5' => '0110001', '6' => '0101111', '7' => '0111011', '8' => '0110111', '9' => '0001011',
        ],
        'G' => [
            '0' => '0100111', '1' => '0110011', '2' => '0011011', '3' => '0100001', '4' => '0011101',
            '5' => '0111001', '6' => '0000101', '7' => '0010001', '8' => '0001001', '9' => '0010111',
        ],
        'R' => [
            '0' => '1110010', '1' => '1100110', '2' => '1101100', '3' => '1000010', '4' => '1011100',
            '5' => '1001110', '6' => '1010000', '7' => '1000100', '8' => '1001000', '9' => '1110100',
        ],
    ];
}

function eanFirstDigitParity(string $digit): string
{
    $map = [
        '0' => 'LLLLLL', '1' => 'LLGLGG', '2' => 'LLGGLG', '3' => 'LLGGGL', '4' => 'LGLLGG',
        '5' => 'LGGLLG', '6' => 'LGGGLL', '7' => 'LGLGLG', '8' => 'LGLGGL', '9' => 'LGGLGL',
    ];
    return $map[$digit] ?? 'LLLLLL';
}

function buildEan13Image(string $code, float $scale = 1.0)
{
    $digits = preg_replace('/\D/', '', $code);
    if (strlen($digits) === 12) {
        $digits = '0' . $digits;
    }
    if (strlen($digits) !== 13) {
        return null;
    }
    $scale = max(0.25, min(3.0, $scale));
    $patterns = eanDigitPatterns();
    $parity = eanFirstDigitParity($digits[0]);
    $module = max(1, (int) round(2 * $scale));
    $barHeight = (int) round(90 * $scale);
    $guardExtra = (int) round(8 * $scale);
    $quiet = $module * 9;
    $modules = 3 + (6 * 7) + 5 + (6 * 7) + 3;
    $width = $quiet * 2 + $modules * $module;
    $labelHeight = (int) round(18 * $scale);
    $im = imagecreatetruecolor($width, $barHeight + $guardExtra + $labelHeight);
    $white = imagecolorallocate($im, 255, 255, 255);
    $black = imagecolorallocate($im, 0, 0, 0);
    imagefilledrectangle($im, 0, 0, $width, $barHeight + $guardExtra + $labelHeight, $white);

    $bits = '101';
    for ($i = 0; $i < 6; $i++) {
        $set = $parity[$i];
        $bits .= $patterns[$set][$digits[$i + 1]];
    }
    $bits .= '01010';
    for ($i = 7; $i < 13; $i++) {
        $bits .= $patterns['R'][$digits[$i]];
    }
    $bits .= '101';

    $x = $quiet;
    $guardAt = [0, 1, 2, 45, 46, 47, 48, 49, 92, 93, 94];
    foreach (str_split($bits) as $i => $bit) {
        $h = in_array($i, $guardAt, true) ? $barHeight + $guardExtra : $barHeight;
        if ($bit === '1') {
            imagefilledrectangle($im, $x, 0, $x + $module - 1, $h - 1, $black);
        }
        $x += $module;
    }
    $font = $scale < 0.7 ? 1 : ($scale < 1.1 ? 2 : 3);
    $label = $digits;
    $textX = (int) (($width - imagefontwidth($font) * strlen($label)) / 2);
    imagestring($im, $font, max(0, $textX), $barHeight + $guardExtra, $label, $black);
    return $im;
}

function renderBarcode(string $text, float $scale = 1.0, int $barHeight = 0, bool $withLabel = true): void
{
    $digits = preg_replace('/\D/', '', $text);
    $im = (strlen($digits) === 12 || strlen($digits) === 13) && strlen($digits) === strlen(trim($text))
        ? buildEan13Image($digits, $scale)
        : buildCode39Image($text, $scale, $barHeight, $withLabel);
    if ($im === null) {
        http_response_code(400);
        header('Content-Type: text/plain');
        echo 'No valid text supplied for barcode.';
        return;
    }
    header('Content-Type: image/png');
    imagepng($im);
    imagedestroy($im);
}

// Sends the barcode straight to the HTTP response as a PNG image.
function renderCode39Barcode(string $text, float $scale = 1.0): void
{
    $im = buildCode39Image($text, $scale);
    if ($im === null) {
        http_response_code(400);
        header('Content-Type: text/plain');
        echo 'No valid text supplied for barcode.';
        return;
    }
    header('Content-Type: image/png');
    imagepng($im);
    imagedestroy($im);
}
