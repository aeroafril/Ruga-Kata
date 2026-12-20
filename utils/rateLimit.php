<?php
// Pembatas percobaan (cegah tebak password). Catatannya disimpan di folder storage/.

/**
 * Catat satu percobaan. Mengembalikan 0 kalau masih boleh,
 * atau jumlah detik yang harus ditunggu kalau sudah kebanyakan.
 */
function rate_limit(string $key, int $max, int $windowSeconds): int
{
    $dir = ROOT . '/storage/ratelimit';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $fh = fopen($dir . '/' . md5($key) . '.json', 'c+');
    flock($fh, LOCK_EX);

    $times = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
    $now   = time();
    $times = array_values(array_filter($times, fn ($t) => $t > $now - $windowSeconds));

    $wait = 0;
    if (count($times) >= $max) {
        $wait = $times[0] + $windowSeconds - $now;
    } else {
        $times[] = $now;
    }

    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($times));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    return max(0, $wait);
}
