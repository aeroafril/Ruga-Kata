<?php
// halama wajib login
function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect('login.php');
    }
}

// halaman khusus tamu
function require_guest(): void
{
    if (current_user()) {
        redirect('index.php');
    }
}

// halaman khusus admin
function require_admin(): void
{
    $user = current_user();
    if (!$user || $user['role'] !== 'admin') {
        abort(404);
    }
}
