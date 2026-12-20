<?php
// Upload gambar: dicek isinya (bukan cuma ekstensi), diberi nama acak, disimpan di public/uploads/.

const BATAS_GAMBAR = 2 * 1024 * 1024; // 2 MB

/**
 * Periksa gambar dari $_FILES TANPA menyimpannya.
 * Mengembalikan pesan error, atau null kalau gambarnya layak.
 */
function periksa_gambar(?array $berkas): ?string
{
    $kode = $berkas['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($kode === UPLOAD_ERR_NO_FILE) {
        return 'Pilih file gambar terlebih dahulu.';
    }
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
        return 'Ukuran gambar maksimal 2 MB.';
    }
    if ($kode !== UPLOAD_ERR_OK || !is_uploaded_file($berkas['tmp_name'])) {
        return 'Upload gagal, silakan coba lagi.';
    }
    if ($berkas['size'] > BATAS_GAMBAR) {
        return 'Ukuran gambar maksimal 2 MB.';
    }

    // Cek isi file yang sebenarnya, bukan nama/ekstensi dari user
    $info = @getimagesize($berkas['tmp_name']);
    if ($info === false) {
        return 'File bukan gambar yang valid.';
    }
    if (!isset([IMAGETYPE_JPEG => 1, IMAGETYPE_PNG => 1, IMAGETYPE_WEBP => 1][$info[2]])) {
        return 'Format gambar harus JPG, PNG, atau WEBP.';
    }
    if ($info[0] > 6000 || $info[1] > 6000) {
        return 'Dimensi gambar maksimal 6000 x 6000 piksel.';
    }
    return null;
}

/**
 * Simpan gambar yang SUDAH lolos periksa_gambar() ke public/uploads/$folder.
 * Mengembalikan path relatif (mis. uploads/karya/abc.png), atau null kalau gagal.
 */
function pindahkan_gambar(array $berkas, string $folder): ?string
{
    $info     = getimagesize($berkas['tmp_name']);
    $ekstensi = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null;
    if ($ekstensi === null) {
        return null;
    }

    $dir = ROOT . '/public/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $ekstensi; // ekstensi dari isi file, nama acak
    if (!move_uploaded_file($berkas['tmp_name'], $dir . '/' . $nama)) {
        return null;
    }
    return 'uploads/' . $folder . '/' . $nama;
}

/** Hapus file hasil upload. Hanya menyentuh isi folder uploads/. */
function hapus_file_upload(?string $path): void
{
    if (!$path || !str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
        return;
    }
    $lengkap = ROOT . '/public/' . $path;
    if (is_file($lengkap)) {
        @unlink($lengkap);
    }
}
