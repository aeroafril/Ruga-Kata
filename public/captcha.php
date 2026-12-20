<?php
require __DIR__ . '/../config/bootstrap.php';
require ROOT . '/utils/captcha.php';

header('Content-Type: image/png');
header('Cache-Control: no-store, max-age=0');
echo captcha_png();
