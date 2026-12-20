<?php
// Register, login, logout. Dipanggil dari public/aksi.php.
// Pola sama seperti prosesBiodata.php: kalau ada yang salah, simpan error + isian ke session lalu kembali ke form.

require_once ROOT . '/utils/captcha.php';
require_once ROOT . '/utils/rateLimit.php';

// Hash bohongan, supaya waktu respons sama baik user ada maupun tidak (cegah tebak akun).
const DUMMY_HASH = '$2y$10$7gYq9QuwtLw27J4A7eBe/.bVLsIVXnaPInyx7V.mhTsWK2sBRXgOm';

function aksi_register(): void
{
    $name     = trim(post_str('name'));
    $username = trim(post_str('username'));
    $email    = mb_strtolower(trim(post_str('email')));
    $password = post_str('password');
    $pin      = post_str('pin');

    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Nama wajib diisi.';
    } elseif (mb_strlen($name) < 3) {
        $errors['name'] = 'Nama minimal 3 karakter.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Nama maksimal 100 karakter.';
    }

    if ($username === '') {
        $errors['username'] = 'Username wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]+$/', $username)) {
        $errors['username'] = 'Username hanya boleh huruf, angka, strip (-), dan garis bawah (_).';
    } elseif (strlen($username) < 3) {
        $errors['username'] = 'Username minimal 3 karakter.';
    } elseif (strlen($username) > 30) {
        $errors['username'] = 'Username maksimal 30 karakter.';
    } elseif (User::usernameTaken($username)) {
        $errors['username'] = 'Username sudah dipakai.';
    }

    if ($email === '') {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email tidak valid.';
    } elseif (strlen($email) > 150) {
        $errors['email'] = 'Email maksimal 150 karakter.';
    } elseif (User::emailTaken($email)) {
        $errors['email'] = 'Email sudah terdaftar.';
    }

    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    } elseif (mb_strlen($password) < 8) {
        $errors['password'] = 'Password minimal 8 karakter.';
    } elseif (strlen($password) > 72) { // batas bcrypt: 72 byte
        $errors['password'] = 'Password maksimal 72 karakter.';
    }

    // Captcha dicek (dan dihapus) setiap kali, supaya selalu dapat gambar baru
    $captchaOk = captcha_check($pin);
    if (trim($pin) === '') {
        $errors['pin'] = 'Kode captcha wajib diisi.';
    } elseif (!$captchaOk) {
        $errors['pin'] = 'Kode captcha salah.';
    }

    if ($errors) {
        kembali_dengan_error('register.php', $errors);
    }

    try {
        User::create($name, $username, $email, password_hash($password, PASSWORD_DEFAULT));
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) { // dua orang daftar dengan username sama di detik yang sama
            kembali_dengan_error('register.php', ['username' => 'Username atau email sudah dipakai.']);
        }
        throw $e;
    }

    flash('success', 'Akun berhasil dibuat. Silakan masuk.');
    redirect('login.php');
}

function aksi_login(): void
{
    // Maksimal 5 percobaan per menit per IP
    $tunggu = rate_limit('login_' . ($_SERVER['REMOTE_ADDR'] ?? 'x'), 5, 60);
    if ($tunggu > 0) {
        kembali_dengan_error('login.php', ['identifier' => "Terlalu banyak percobaan. Coba lagi dalam $tunggu detik."]);
    }

    $identifier = trim(post_str('identifier'));
    $password   = post_str('password');

    $errors = [];
    if ($identifier === '') {
        $errors['identifier'] = 'Username atau email wajib diisi.';
    }
    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    }
    if ($errors) {
        kembali_dengan_error('login.php', $errors);
    }

    $user = User::findByLogin($identifier);
    $ok   = password_verify($password, $user['password_hash'] ?? DUMMY_HASH) && $user !== null;

    if (!$ok) {
        // Pesan sengaja sama untuk "user tidak ada" dan "password salah"
        kembali_dengan_error('login.php', ['identifier' => 'Username/email atau password salah.']);
    }

    // Status ban baru diberitahu SETELAH password benar, supaya orang tak bisa menebak akun ter-ban
    if ($user['banned_at'] !== null) {
        $alasan = trim((string) $user['ban_reason']) ?: 'melanggar aturan komunitas';
        kembali_dengan_error('login.php', ['identifier' => 'Akun Anda diblokir. Alasan: ' . $alasan]);
    }

    session_regenerate_id(true); // cegah session fixation
    unset($_SESSION['csrf']);
    $_SESSION['user_id']  = (int) $user['id'];
    $_SESSION['name']     = $user['name'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    flash('success', 'Selamat datang, ' . $user['name'] . '.');
    redirect('index.php');
}

function aksi_logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    flash('success', 'Anda sudah keluar.');
    redirect('login.php');
}