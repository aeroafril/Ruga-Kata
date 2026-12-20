<?php
// Satu pintu untuk SEMUA form yang mengubah data (POST). Isi tiap aksi ada di folder routes/.
// Yang dilakukan di sini, berurutan: pastikan POST, cek token CSRF, cek siapa yang boleh, jalankan aksinya.
require __DIR__ . '/../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// Kalau file yang diupload melebihi post_max_size, PHP mengosongkan seluruh $_POST
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $asal = basename((string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH));
    flash('error', 'Data yang dikirim terlalu besar. Ukuran gambar maksimal 2 MB.');
    redirect(in_array($asal, ['tambah.php', 'akun.php'], true) ? $asal : 'index.php');
}

verify_csrf();

// nama aksi => [file di routes/, nama fungsi, siapa yang boleh: tamu | user | admin]
$daftarAksi = [
    'register'        => ['auth',     'aksi_register',        'tamu'],
    'login'           => ['auth',     'aksi_login',           'tamu'],
    'logout'          => ['auth',     'aksi_logout',          'user'],

    'tambah_karya'    => ['karya',    'aksi_tambah_karya',    'user'],
    'edit_caption'    => ['karya',    'aksi_edit_caption',    'user'],
    'hapus_karya'     => ['karya',    'aksi_hapus_karya',     'user'],   // pemilik atau admin

    'reaksi'          => ['reaksi',   'aksi_reaksi',          'user'],

    'komentar_tambah' => ['komentar', 'aksi_komentar_tambah', 'user'],
    'komentar_edit'   => ['komentar', 'aksi_komentar_edit',   'user'],
    'komentar_hapus'  => ['komentar', 'aksi_komentar_hapus',  'user'],   // pemilik atau admin

    'edit_identitas'  => ['akun',     'aksi_edit_identitas',  'user'],
    'ganti_foto'      => ['akun',     'aksi_ganti_foto',      'user'],
    'hapus_foto'      => ['akun',     'aksi_hapus_foto',      'user'],
    'ganti_password'  => ['akun',     'aksi_ganti_password',  'user'],
    'hapus_akun'      => ['akun',     'aksi_hapus_akun',      'user'],

    'ban'             => ['admin',    'aksi_ban',             'admin'],
    'unban'           => ['admin',    'aksi_unban',           'admin'],
    'tema_tambah'     => ['admin',    'aksi_tema_tambah',     'admin'],
    'tema_ubah'       => ['admin',    'aksi_tema_ubah',       'admin'],
    'tema_hapus'      => ['admin',    'aksi_tema_hapus',      'admin'],
];

$aksi = post_str('aksi');
if (!isset($daftarAksi[$aksi])) {
    abort(404);
}
[$file, $fungsi, $penjaga] = $daftarAksi[$aksi];

if ($penjaga === 'tamu') {
    require_guest();
} elseif ($penjaga === 'user') {
    require_login();
} else {
    require_admin();
}

require ROOT . '/routes/' . $file . '.php';
$fungsi();

redirect('index.php'); // cadangan, seharusnya tiap aksi sudah redirect sendiri
