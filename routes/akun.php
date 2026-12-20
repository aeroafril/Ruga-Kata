<?php
// Pengaturan akun: edit identitas, foto profil, ganti password, hapus akun.

require_once ROOT . '/utils/rateLimit.php';

function aksi_edit_identitas(): void
{
    $user = current_user();
    $id = (int) $user['id'];

    $name = trim(post_str('name'));
    $username = trim(post_str('username'));
    $email = mb_strtolower(trim(post_str('email')));
    $phone = trim(post_str('phone'));
    $address = rapikan_teks(post_str('address'));
    $gender = post_str('gender');
    $birthPlace = trim(post_str('birth_place'));
    $tgl = post_str('tgl');
    $bln = post_str('bln');
    $thn = post_str('thn');
    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Nama wajib diisi.';
    } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $errors['name'] = 'Nama harus 3 sampai 100 karakter.';
    }

    if ($username === '') {
        $errors['username'] = 'Username wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{3,30}$/', $username)) {
        $errors['username'] = 'Username 3 sampai 30 karakter: huruf, angka, strip (-), dan garis bawah (_).';
    } elseif (User::usernameTaken($username, $id)) {
        $errors['username'] = 'Username sudah dipakai.';
    }

    if ($email === '') {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors['email'] = 'Format email tidak valid.';
    } elseif (User::emailTaken($email, $id)) {
        $errors['email'] = 'Email sudah terdaftar.';
    }

    if ($phone !== '' && !preg_match('/^[0-9]{9,15}$/', $phone)) {
        $errors['phone'] = 'No. HP harus berupa angka dengan panjang 9 sampai 15 digit.';
    }
    if (mb_strlen($address) > 500) {
        $errors['address'] = 'Alamat maksimal 500 karakter.';
    }
    if ($gender !== '' && !in_array($gender, ['Laki-laki', 'Perempuan'], true)) {
        $errors['gender'] = 'Pilihan jenis kelamin tidak valid.';
    }
    if (mb_strlen($birthPlace) > 100) {
        $errors['birth_place'] = 'Tempat lahir maksimal 100 karakter.';
    }

    // Tanggal lahir: boleh dikosongkan semua, tapi kalau diisi harus lengkap dan benar
    $tanggalLahir = null;
    if ($tgl !== '' || $bln !== '' || $thn !== '') {
        if ($tgl === '' || $bln === '' || $thn === '') {
            $errors['birth_date'] = 'Tanggal, bulan, dan tahun lahir harus dipilih lengkap.';
        } elseif (!ctype_digit($tgl) || !ctype_digit($bln) || !ctype_digit($thn)
            || !checkdate((int) $bln, (int) $tgl, (int) $thn)) {
            $errors['birth_date'] = 'Kombinasi tanggal, bulan, dan tahun lahir tidak valid.';
        } else {
            $tanggalLahir = sprintf('%04d-%02d-%02d', (int) $thn, (int) $bln, (int) $tgl);
            if ((int) $thn < 1900 || $tanggalLahir > date('Y-m-d')) {
                $errors['birth_date'] = 'Tanggal lahir tidak masuk akal.';
            }
        }
    }

    if ($errors) {
        kembali_dengan_error('akun.php', $errors);
    }

    try {
        User::updateIdentitas($id, [
            'name' => $name, 'username' => $username, 'email' => $email,
            'phone' => $phone === '' ? null : $phone,
            'address' => $address === '' ? null : $address,
            'gender' => $gender === '' ? null : $gender,
            'birth_place' => $birthPlace === '' ? null : $birthPlace,
            'birth_date' => $tanggalLahir,
        ]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            kembali_dengan_error('akun.php', ['username' => 'Username atau email sudah dipakai.']);
        }
        throw $e;
    }

    flash('success', 'Identitas berhasil diperbarui.');
    redirect('akun.php');
}

function aksi_ganti_foto(): void
{
    $user   = current_user();
    $berkas = $_FILES['foto'] ?? null;

    if ($pesan = periksa_gambar($berkas)) {
        kembali_dengan_error('akun.php#foto', ['foto' => $pesan]);
    }
    $path = pindahkan_gambar($berkas, 'avatar');
    if ($path === null) {
        kembali_dengan_error('akun.php#foto', ['foto' => 'Gagal menyimpan foto, silakan coba lagi.']);
    }

    hapus_file_upload($user['avatar_url']); // buang foto lama
    User::setAvatar((int) $user['id'], $path);
    flash('success', 'Foto profil diperbarui.');
    redirect('akun.php');
}

function aksi_hapus_foto(): void
{
    $user = current_user();
    hapus_file_upload($user['avatar_url']);
    User::setAvatar((int) $user['id'], null);
    flash('success', 'Foto profil dihapus.');
    redirect('akun.php');
}

function aksi_ganti_password(): void
{
    $user = current_user();

    $tunggu = rate_limit('pw_' . (int) $user['id'], 5, 60);
    if ($tunggu > 0) {
        kembali_dengan_error('gantiPassword.php', ['password_lama' => "Terlalu banyak percobaan. Coba lagi dalam $tunggu detik."]);
    }

    $lama       = post_str('password_lama');
    $baru       = post_str('password_baru');
    $konfirmasi = post_str('konfirmasi');
    $errors     = [];

    if ($lama === '') {
        $errors['password_lama'] = 'Password lama wajib diisi.';
    } elseif (!password_verify($lama, $user['password_hash'])) {
        $errors['password_lama'] = 'Password lama salah.';
    }

    if ($baru === '') {
        $errors['password_baru'] = 'Password baru wajib diisi.';
    } elseif (mb_strlen($baru) < 8) {
        $errors['password_baru'] = 'Password baru minimal 8 karakter.';
    } elseif (strlen($baru) > 72) {
        $errors['password_baru'] = 'Password baru maksimal 72 karakter.';
    } elseif ($baru === $lama) {
        $errors['password_baru'] = 'Password baru tidak boleh sama dengan password lama.';
    }

    if ($konfirmasi !== $baru) {
        $errors['konfirmasi'] = 'Konfirmasi password tidak sama.';
    }

    if ($errors) {
        kembali_dengan_error('gantiPassword.php', $errors);
    }

    User::updatePassword((int) $user['id'], password_hash($baru, PASSWORD_DEFAULT));
    session_regenerate_id(true);
    flash('success', 'Password berhasil diganti.');
    redirect('akun.php');
}

function aksi_hapus_akun(): void
{
    $user = current_user();

    if ($user['role'] === 'admin') {
        flash('error', 'Akun admin tidak bisa dihapus lewat halaman ini.');
        redirect('akun.php');
    }
    $tunggu = rate_limit('hapus_' . (int) $user['id'], 5, 60);
    if ($tunggu > 0) {
        kembali_dengan_error('akun.php#hapus', ['hapus' => "Terlalu banyak percobaan. Coba lagi dalam $tunggu detik."]);
    }
    if (!password_verify(post_str('password'), $user['password_hash'])) {
        kembali_dengan_error('akun.php#hapus', ['hapus' => 'Password salah.']);
    }
    if (post_str('paham') !== '1') {
        kembali_dengan_error('akun.php#hapus', ['hapus' => 'Centang kotak persetujuan dulu.']);
    }

    // Catat file-nya dulu, karena setelah akun dihapus datanya hilang
    $file = Work::filesByUser((int) $user['id']);
    $file[] = $user['avatar_url'];

    User::delete((int) $user['id']);
    foreach ($file as $path) {
        hapus_file_upload($path);
    }

    $_SESSION = [];
    session_regenerate_id(true);
    flash('success', 'Akun Anda sudah dihapus. Terima kasih sudah bergabung.');
    redirect('index.php');
}