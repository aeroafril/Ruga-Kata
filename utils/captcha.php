<?php
function captcha_png(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code  = '';
    for ($i = 0; $i < 5; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha_code'] = $code;

    $small = imagecreatetruecolor(80, 25);
    imagefilledrectangle($small, 0, 0, 80, 25, imagecolorallocate($small, 238, 242, 255));
    for ($i = 0; $i < 5; $i++) {
        $line = imagecolorallocate($small, random_int(150, 210), random_int(150, 210), random_int(150, 210));
        imageline($small, random_int(0, 80), random_int(0, 25), random_int(0, 80), random_int(0, 25), $line);
    }
    for ($i = 0; $i < 5; $i++) {
        $ink = imagecolorallocate($small, random_int(10, 90), random_int(20, 90), random_int(90, 160));
        imagestring($small, 5, 6 + $i * 14, random_int(3, 8), $code[$i], $ink);
    }
    $big = imagecreatetruecolor(160, 50);
    imagecopyresampled($big, $small, 0, 0, 0, 0, 160, 50, 80, 25);

    ob_start();
    imagepng($big);
    return (string) ob_get_clean();
}
function captcha_check(string $input): bool
{
    $expected = $_SESSION['captcha_code'] ?? null;
    unset($_SESSION['captcha_code']);

    return is_string($expected) && $input !== '' && hash_equals($expected, strtoupper(trim($input)));
}
