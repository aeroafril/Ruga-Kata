<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function koneksi(): mysqli
{
    static $koneksi = null;
    if ($koneksi === null) {
        $koneksi = new mysqli(
            config('DB_HOST', '127.0.0.1'),
            config('DB_USER', 'root'),
            config('DB_PASS', ''),
            config('DB_NAME', 'wesastra'),
            (int) config('DB_PORT', '3306')
        );
        $koneksi->set_charset('utf8mb4');
        $koneksi->query("SET time_zone = '+07:00'");
    }
    return $koneksi;
}

function siapkan(string $sql, array $params = []): mysqli_stmt
{
    $stmt = koneksi()->prepare($sql);
    if ($params) {
        $tipe = '';
        foreach ($params as $nilai) {
            $tipe .= is_int($nilai) ? 'i' : (is_float($nilai) ? 'd' : 's');
        }
        $stmt->bind_param($tipe, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function ambil_semua(string $sql, array $params = []): array
{
    $stmt  = siapkan($sql, $params);
    $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $baris;
}

function ambil_satu(string $sql, array $params = []): ?array
{
    $baris = ambil_semua($sql, $params);
    return $baris[0] ?? null;
}

function ambil_nilai(string $sql, array $params = [])
{
    $baris = ambil_satu($sql, $params);
    return $baris ? reset($baris) : null;
}

function tulis(string $sql, array $params = []): int
{
    $stmt = siapkan($sql, $params);
    $n    = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

function id_terakhir(): int
{
    return (int) koneksi()->insert_id;
}
