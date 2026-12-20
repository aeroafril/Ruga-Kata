<?php
// Dipanggil otomatis di setiap request (lewat bootstrap.php).
// Kalau ada yang login: cek ulang ke database. User yang baru di-ban atau dihapus
// langsung dikeluarkan saat itu juga, tidak menunggu session habis.
// Kalau tamu: tidak apa-apa, current_user() isinya null.

function current_user(): ?array
{
    return $GLOBALS['current_user'] ?? null;
}

function auth_forget(): void
{
    unset($_SESSION['user_id'], $_SESSION['name'], $_SESSION['username'], $_SESSION['role']);
}

function optional_auth(): void
{
    $GLOBALS['current_user'] = null;

    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return;
    }

    $user = User::find((int) $id);

    if ($user === null) {
        auth_forget();
        flash('error', 'Sesi tidak valid. Silakan masuk lagi.');
        redirect('login.php');
    }

    if ($user['banned_at'] !== null) {
        $reason = trim((string) $user['ban_reason']) ?: 'melanggar aturan komunitas';
        auth_forget();
        flash('error', 'Akun Anda diblokir. Alasan: ' . $reason);
        redirect('login.php');
    }

    // referesh data di session (misalnya role berubah)
    $_SESSION['name']     = $user['name'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];
    $GLOBALS['current_user'] = $user;
}
