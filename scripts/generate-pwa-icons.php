<?php

/**
 * Genera los iconos PWA con la marca por defecto.
 * Uso: php scripts/generate-pwa-icons.php
 */
$primary = [184, 58, 45]; // #B83A2D
$background = [247, 243, 236];

foreach ([192, 512] as $size) {
    $image = imagecreatetruecolor($size, $size);
    $bg = imagecolorallocate($image, $background[0], $background[1], $background[2]);
    $brand = imagecolorallocate($image, $primary[0], $primary[1], $primary[2]);
    $white = imagecolorallocate($image, 255, 255, 255);

    imagefilledrectangle($image, 0, 0, $size, $size, $bg);
    $margin = (int) ($size * 0.08);
    imagefilledrectangle($image, $margin, $margin, $size - $margin, $size - $margin, $brand);

    $font = 5;
    $text = 'LR';
    $fontWidth = imagefontwidth($font);
    $fontHeight = imagefontheight($font);
    $textWidth = strlen($text) * $fontWidth;
    imagestring(
        $image,
        $font,
        (int) (($size - $textWidth) / 2),
        (int) (($size - $fontHeight) / 2),
        $text,
        $white,
    );

    $path = __DIR__.'/../public/icons/icon-'.$size.'.png';
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }

    imagepng($image, $path);
    imagedestroy($image);

    echo "Generado: {$path}".PHP_EOL;
}
