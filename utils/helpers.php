<?php
// Fungsi bantu kecil yang dipakai di banyak tempat.

/** Aman menampilkan teks ke HTML (cegah XSS). Pakai di SEMUA output dari user. */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

/** Bikin URL ke file di folder public. Contoh: url('login.php') */
function url(string $path = ''): string
{
    return rtrim((string) config('APP_BASE', ''), '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [404 => 'Halaman tidak ditemukan', 419 => 'Sesi form kedaluwarsa', 403 => 'Akses ditolak'];
    echo '<!DOCTYPE html><meta charset="utf-8"><title>' . $code . '</title>'
        . '<h1>' . e($titles[$code] ?? 'Terjadi kesalahan') . '</h1>'
        . '<p>' . e($message) . '</p><p><a href="' . e(url('index.php')) . '">Kembali ke Home</a></p>';
    exit;
}

/* ---------- Pesan sekali tampil (flash) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][$type][] = $message;
}

function flash_pull(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- Error form + isian lama (pola prosesBiodata.php / formBiodata.php) ---------- */

/** Dipanggil di atas halaman form: ambil error dan isian lama, lalu hapus dari session. */
function ambil_form_state(): array
{
    $errors = $_SESSION['error'] ?? [];
    $old    = $_SESSION['post'] ?? [];
    unset($_SESSION['error'], $_SESSION['post']);
    return [$errors, $old];
}

/** Dipanggil di file proses kalau validasi gagal: simpan error + isian, lalu kembali ke form. */
function kembali_dengan_error(string $halaman, array $errors): never
{
    $post = $_POST;
    // password dan captcha tidak pernah disimpan ke session
    unset($post['password'], $post['password_lama'], $post['password_baru'], $post['konfirmasi'], $post['pin']);
    $_SESSION['error'] = $errors;
    $_SESSION['post']  = $post;
    redirect($halaman);
}

/** Ambil isian form sebagai teks (kalau bukan teks, mis. dikirim sebagai array, dianggap kosong). */
function post_str(string $kunci): string
{
    $nilai = $_POST[$kunci] ?? '';
    return is_string($nilai) ? $nilai : '';
}

/** Ambil parameter URL (?kunci=...) sebagai teks. */
function get_str(string $kunci): string
{
    $nilai = $_GET[$kunci] ?? '';
    return is_string($nilai) ? $nilai : '';
}

/* ---------- CSRF: wajib di semua form POST ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        abort(419, 'Halaman form sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Tampilan ---------- */

/** URL file media. Karya di cloud sudah berupa URL lengkap; file lokal relatif terhadap public/. */
function media_url(string $path): string
{
    return preg_match('#^https?://#i', $path) ? $path : url($path);
}

/** Foto profil; kalau belum upload dipakai public/img/profil.png. */
function avatar_src(?string $path): string
{
    return $path ? media_url($path) : url('img/profil.png');
}

/** Tanggal singkat bahasa Indonesia, mis. 13 Des 2026. */
function tanggal_id(string $timestamp): string
{
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($timestamp);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

/** Daftar nama bulan (untuk dropdown tanggal lahir). */
function daftar_bulan(): array
{
    return ['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
}

/** "Anime Jepang" -> "anime-jepang". Kosong kalau tidak ada huruf/angka. */
function slugify(string $teks): string
{
    $slug = preg_replace('/[^a-z0-9]+/', '-', mb_strtolower(trim($teks)));
    return trim((string) $slug, '-');
}

/** Rapikan teks dari textarea: samakan baris baru (Windows -> \n) dan buang spasi di ujung. */
function rapikan_teks(string $teks): string
{
    return trim(str_replace(["\r\n", "\r"], "\n", $teks));
}

/* ---------- Asal halaman: dari mana karya dibuka ---------- */

/**
 * Halaman asal yang boleh dibawa lewat ?dari=. Hanya Home, Jelajahi, dan Papan (beserta filternya),
 * supaya parameter ini tidak bisa dipakai untuk mengalihkan ke situs lain.
 */
function dari_valid(string $dari): string
{
    return preg_match('#^(index|jelajahi|papan)\.php(\?[A-Za-z0-9_%=&.+\-]*)?$#', $dari) ? $dari : '';
}

/** Halaman yang sedang dibuka (nama file + filter + nomor halaman), untuk dibawa ke karya.php. */
function dari_saat_ini(): string
{
    $file = basename((string) parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH));
    parse_str((string) ($_SERVER['QUERY_STRING'] ?? ''), $query);
    unset($query['dari']);
    return dari_valid($file . ($query ? '?' . http_build_query($query) : ''));
}

/** Menu sidebar yang harus menyala untuk karya yang dibuka dari halaman $dari. */
function menu_dari(string $dari): string
{
    if (str_starts_with($dari, 'jelajahi.php')) {
        return 'jelajahi';
    }
    if (str_starts_with($dari, 'papan.php')) {
        return 'papan';
    }
    return 'home';
}

/** Path ke halaman yang membawa ?dari=, mis. karya.php?id=5&dari=papan.php%3Fsumber%3Dsaya#reaksi */
function path_dengan_dari(string $halaman, array $query, string $dari = '', string $anchor = ''): string
{
    $dari = dari_valid($dari);
    if ($dari !== '') {
        $query['dari'] = $dari;
    }
    return $halaman . '?' . http_build_query($query) . ($anchor !== '' ? '#' . $anchor : '');
}

function karya_path(int $id, string $dari = '', string $anchor = ''): string
{
    return path_dengan_dari('karya.php', ['id' => $id], $dari, $anchor);
}

/* ---------- Ikon ---------- */

/** Ikon dari gambar di public/img. Kunci = nama di kode, nilai = nama file tanpa .png */
function icon(string $name): string
{
    static $files = [
        'home'     => 'home',
        'compass'  => 'jelajahi',
        'plus'     => 'tambah',
        'grid'     => 'papan',
        'user'     => 'akun',
        'shield'   => 'admin',
        'search'   => 'pencarian',
        'heart'    => 'suka_nonaktif',
        'heart_on' => 'suka_aktif_merah',
        'back'     => 'back',
        'edit'     => 'edit',
        'trash'    => 'hapus',
        'share'    => 'share',
        'download' => 'unduh',
        'comment'  => 'komentar',
    ];
    if (!isset($files[$name])) {
        return '';
    }
    return '<img class="icon" src="' . e(url('img/' . $files[$name] . '.png')) . '" alt="" width="24" height="24" aria-hidden="true">';
}
