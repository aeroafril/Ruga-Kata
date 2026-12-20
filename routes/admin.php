<?php
function kembali_admin(string $halaman): never
{
    $query = [];
    if (post_str('q') !== '') {
        $query['q'] = mb_substr(post_str('q'), 0, 100);
    }
    if (ctype_digit(post_str('page')) && (int) post_str('page') > 1) {
        $query['page'] = (int) post_str('page');
    }
    redirect('admin/' . $halaman . ($query ? '?' . http_build_query($query) : ''));
}

function aksi_ban(): void
{
    $admin  = current_user();
    $target = User::find((int) post_str('user_id'));
    $alasan = rapikan_teks(post_str('alasan'));

    if ($target === null) {
        flash('error', 'User tidak ditemukan.');
        kembali_admin('kelolaUser.php');
    }
    if ($target['role'] === 'admin' || (int) $target['id'] === (int) $admin['id']) {
        flash('error', 'Akun admin tidak bisa di-ban.');
        kembali_admin('kelolaUser.php');
    }
    if (mb_strlen($alasan) < 3 || mb_strlen($alasan) > 500) {
        flash('error', 'Alasan ban wajib diisi (3 sampai 500 karakter), karena akan ditampilkan ke user.');
        kembali_admin('kelolaUser.php');
    }

    User::ban((int) $target['id'], $alasan);
    flash('success', 'Akun @' . $target['username'] . ' di-ban. Karyanya disembunyikan sampai di-unban.');
    kembali_admin('kelolaUser.php');
}

function aksi_unban(): void
{
    $target = User::find((int) post_str('user_id'));
    if ($target === null) {
        flash('error', 'User tidak ditemukan.');
        kembali_admin('kelolaUser.php');
    }

    User::unban((int) $target['id']);
    flash('success', 'Akun @' . $target['username'] . ' aktif kembali. Karyanya tampil lagi.');
    kembali_admin('kelolaUser.php');
}

/** Validasi nama tema; mengembalikan [nama, slug, error]. */
function periksa_tema(int $kecuali): array
{
    $nama = trim(post_str('nama'));
    $slug = slugify($nama);

    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
        return [$nama, $slug, 'Nama tema harus 2 sampai 50 karakter.'];
    }
    if ($slug === '') {
        return [$nama, $slug, 'Nama tema harus mengandung huruf atau angka.'];
    }
    if (Theme::dipakai($nama, $slug, $kecuali)) {
        return [$nama, $slug, 'Tema dengan nama itu sudah ada.'];
    }
    return [$nama, $slug, null];
}

function aksi_tema_tambah(): void
{
    [$nama, $slug, $error] = periksa_tema(0);
    if ($error) {
        kembali_dengan_error('admin/kelolaTema.php', ['tambah' => $error]);
    }
    Theme::create($nama, $slug);
    flash('success', 'Tema "' . $nama . '" ditambahkan.');
    redirect('admin/kelolaTema.php');
}

function aksi_tema_ubah(): void
{
    $tema = Theme::find((int) post_str('tema_id'));
    if ($tema === null) {
        flash('error', 'Tema tidak ditemukan.');
        redirect('admin/kelolaTema.php');
    }
    [$nama, $slug, $error] = periksa_tema((int) $tema['id']);
    if ($error) {
        flash('error', $error);
        redirect('admin/kelolaTema.php');
    }
    Theme::rename((int) $tema['id'], $nama, $slug);
    flash('success', 'Nama tema diubah menjadi "' . $nama . '".');
    redirect('admin/kelolaTema.php');
}

function aksi_tema_hapus(): void
{
    $tema = Theme::find((int) post_str('tema_id'));
    if ($tema === null) {
        flash('error', 'Tema tidak ditemukan.');
        redirect('admin/kelolaTema.php');
    }
    Theme::delete((int) $tema['id']);
    flash('success', 'Tema "' . $tema['name'] . '" dihapus. Karya yang memakainya tetap ada.');
    redirect('admin/kelolaTema.php');
}