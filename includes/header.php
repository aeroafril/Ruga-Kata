<?php
$user = current_user();
$menu = $menu ?? '';
$cssFiles = array_merge(['style.css', 'header.css', 'footer.css'], $css ?? []);
$jsFiles  = array_merge(['konfirmasi.js'], $js ?? []);

$items = [
    'home' => ['index.php', 'Home', 'home'],
    'jelajahi' => ['jelajahi.php', 'Jelajahi', 'compass'],
    'tambah' => ['tambah.php', 'Tambah', 'plus'],
    'papan' => ['papan.php', 'Papan', 'grid'],
    'akun' => ['akun.php', 'Akun', 'user'],
];
if ($user && $user['role'] === 'admin') {
    $items['admin'] = ['admin/dashboard.php', 'Admin', 'shield'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? e($title) . ' | ' : '' ?>Ruga Kata</title>
    <?php foreach ($cssFiles as $file): ?>
        <link rel="stylesheet" href="<?= e(url($file)) ?>">
    <?php endforeach ?>
    <?php foreach ($jsFiles as $file): ?>
        <script src="<?= e(url($file)) ?>" defer></script>
    <?php endforeach ?>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a href="<?= e(url('index.php')) ?>" class="logo" aria-label="Ruga Kata, ke Home">
            <img src="<?= e(url('img/logoRugaKata.png')) ?>" alt="Logo Ruga Kata">
        </a>
        <nav aria-label="Menu utama">
            <ul>
                <?php foreach ($items as $key => [$href, $label, $icon]): ?>
                    <li>
                        <a href="<?= e(url($href)) ?>" class="side-link <?= $menu === $key ? 'active' : '' ?>"
                           <?= $menu === $key ? 'aria-current="page"' : '' ?>>
                            <?= icon($icon) ?><span><?= e($label) ?></span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>
    </aside>

    <div class="main-col">
        <header class="topbar">
            <?php if (isset($search)): ?>
                <form class="search" role="search" action="<?= e(url('jelajahi.php')) ?>" method="get">
                    <?= icon('search') ?>
                    <input type="search" name="q" value="<?= e($search['value'] ?? '') ?>" maxlength="100"
                           placeholder="Cari karya, tema, atau penulis" aria-label="Cari karya, tema, atau penulis">
                </form>
            <?php else: ?>
                <div class="topbar-space"></div>
            <?php endif ?>

            <div class="nav-auth">
                <?php if ($user): ?>
                    <a href="<?= e(url('akun.php')) ?>" class="nav-profile" title="Akun saya">
                        <img class="avatar-sm" src="<?= e(avatar_src($user['avatar_url'])) ?>" alt="">
                        <span class="nav-user"><?= e($user['name']) ?></span>
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('register.php')) ?>" class="nav-link">Daftar</a>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-small">Masuk</a>
                <?php endif ?>
            </div>
        </header>

        <main class="content">
            <?php if (isset($chips)): ?>
                <nav class="chips" aria-label="Filter jenis karya" style="margin-bottom: 20px;">
                    <?php foreach ($chips as $chip): ?>
                        <a href="<?= e(url($chip['href'])) ?>" class="chip <?= !empty($chip['active']) ? 'active' : '' ?>"
                           <?= !empty($chip['active']) ? 'aria-current="true"' : '' ?>><?= e($chip['label']) ?></a>
                    <?php endforeach ?>
                </nav>
            <?php endif ?>

            <?php foreach (flash_pull() as $type => $messages): ?>
                <?php foreach ($messages as $message): ?>
                    <div class="alert alert-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($message) ?></div>
                <?php endforeach ?>
            <?php endforeach ?>