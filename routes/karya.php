<?php
function aksi_tambah_karya(): void
{
    $user = current_user();
    $jenis = post_str('jenis');
    $judul = trim(post_str('judul'));
    $caption = rapikan_teks(post_str('caption'));
    $isi = rapikan_teks(post_str('isi'));
    $errors = [];

    if (!isset(Work::TYPES[$jenis])) {
        $errors['jenis'] = 'Pilih jenis karya.';
    }

    if ($judul === '') {
        $errors['judul'] = 'Judul wajib diisi.';
    } elseif (mb_strlen($judul) < 3) {
        $errors['judul'] = 'Judul minimal 3 karakter.';
    } elseif (mb_strlen($judul) > 150) {
        $errors['judul'] = 'Judul maksimal 150 karakter.';
    }

    if (mb_strlen($caption) > 1000) {
        $errors['caption'] = 'Caption maksimal 1000 karakter.';
    }

    // Tema: boleh kosong, maksimal 5, semuanya harus tema yang ada
    $temaIds = [];
    $kiriman = $_POST['tema'] ?? [];
    if (is_array($kiriman)) {
        foreach ($kiriman as $nilai) {
            if (is_string($nilai) && ctype_digit($nilai)) {
                $temaIds[(int) $nilai] = (int) $nilai;
            }
        }
    }
    $temaIds = array_values($temaIds);
    if (count($temaIds) > 5) {
        $errors['tema'] = 'Pilih maksimal 5 tema.';
    } elseif (!Theme::semuaAda($temaIds)) {
        $errors['tema'] = 'Ada tema yang tidak valid.';
    }

    // Isi karya
    $berkas = null;
    if ($jenis === 'gambar') {
        $berkas = $_FILES['gambar'] ?? null;
        if ($pesan = periksa_gambar($berkas)) {
            $errors['gambar'] = $pesan;
        }
    } elseif ($jenis === 'puisi') {
        $n = mb_strlen($isi);
        if ($n < 10) {
            $errors['isi'] = 'Isi puisi minimal 10 karakter.';
        } elseif ($n > 5000) {
            $errors['isi'] = 'Isi puisi maksimal 5.000 karakter.';
        }
    } elseif ($jenis === 'cerpen') {
        $n = mb_strlen($isi);
        if ($n < 50) {
            $errors['isi'] = 'Isi cerpen minimal 50 karakter.';
        } elseif ($n > 20000) {
            $errors['isi'] = 'Isi cerpen maksimal 20.000 karakter.';
        }
    }

    if ($errors) {
        kembali_dengan_error('tambah.php', $errors);
    }

    // Semua lolos: baru file disimpan
    $fileUrl = null;
    if ($jenis === 'gambar') {
        $fileUrl = pindahkan_gambar($berkas, 'karya');
        if ($fileUrl === null) {
            kembali_dengan_error('tambah.php', ['gambar' => 'Gagal menyimpan gambar, silakan coba lagi.']);
        }
    }

    try {
        $id = Work::create((int) $user['id'], $jenis, $judul, $caption === '' ? null : $caption, $fileUrl,
            $jenis === 'gambar' ? null : $isi, $temaIds);
    } catch (Throwable $e) {
        hapus_file_upload($fileUrl); // jangan tinggalkan file yatim kalau database gagal
        throw $e;
    }

    flash('success', 'Karya berhasil diunggah.');
    // Karya baru ada di papan pemiliknya, jadi tombol kembali mengarah ke sana
    redirect(karya_path($id, 'papan.php?' . http_build_query(['sumber' => 'saya', 'jenis' => $jenis])));
}

function aksi_edit_caption(): void
{
    $id   = (int) post_str('work_id');
    $work = Work::find($id);
    if ($work === null) {
        abort(404, 'Karya tidak ditemukan.');
    }
    if ((int) $work['user_id'] !== (int) current_user()['id']) {
        abort(403, 'Anda hanya bisa mengedit karya milik sendiri.');
    }

    $caption = rapikan_teks(post_str('caption'));
    if (mb_strlen($caption) > 1000) {
        kembali_dengan_error(path_dengan_dari('editKarya.php', ['id' => $id], post_str('dari')), ['caption' => 'Caption maksimal 1000 karakter.']);
    }

    Work::updateCaption($id, $caption === '' ? null : $caption);
    flash('success', 'Caption berhasil diperbarui.');
    redirect(karya_path($id, post_str('dari')));
}

/** Hapus karya: oleh pemiliknya, atau oleh admin (pelanggaran aturan komunitas). */
function aksi_hapus_karya(): void
{
    $user = current_user();
    $id   = (int) post_str('work_id');
    $work = Work::find($id, true);
    if ($work === null) {
        flash('error', 'Karya tidak ditemukan.');
        redirect($user['role'] === 'admin' ? 'admin/kelolaKarya.php' : 'papan.php');
    }

    $pemilik = (int) $work['user_id'] === (int) $user['id'];
    if (!$pemilik && $user['role'] !== 'admin') {
        abort(403, 'Anda tidak boleh menghapus karya ini.');
    }

    Work::delete($id);
    hapus_file_upload($work['file_url']);

    flash('success', 'Karya "' . $work['title'] . '" sudah dihapus.');
    // Kembali ke halaman tempat karya dibuka; kalau tidak diketahui, ke papan (pemilik) atau panel admin
    $asal = dari_valid(post_str('dari'));
    redirect($asal !== '' ? $asal : ($pemilik ? 'papan.php?sumber=saya&jenis=' . $work['type'] : 'admin/kelolaKarya.php'));
}