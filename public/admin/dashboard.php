<?php
require __DIR__ . '/../../config/bootstrap.php';

require_admin();

$perJenis = Work::countByType();
$terbaru  = Work::adminSearch([], 5, 0);

$title = 'Dashboard admin';
$menu  = 'admin';
$css   = ['admin.css', 'kartu.css'];
include ROOT . '/includes/header.php';
?>
<h1>Dashboard admin</h1>

<ul class="stat-grid">
    <li><span class="stat-num"><?= User::countAll() ?></span><span class="stat-label">Pengguna</span></li>
    <li><span class="stat-num"><?= User::countBanned() ?></span><span class="stat-label">Sedang di-ban</span></li>
    <?php foreach (Work::TYPES as $key => $label): ?>
        <li><span class="stat-num"><?= (int) $perJenis[$key] ?></span><span class="stat-label"><?= e($label) ?></span></li>
    <?php endforeach ?>
    <li><span class="stat-num"><?= Comment::countAll() ?></span><span class="stat-label">Komentar</span></li>
</ul>

<nav class="admin-links" aria-label="Menu admin">
    <a class="btn" href="<?= e(url('admin/kelolaKarya.php')) ?>">Kelola karya</a>
    <a class="btn" href="<?= e(url('admin/kelolaUser.php')) ?>">Kelola user</a>
    <a class="btn" href="<?= e(url('admin/kelolaTema.php')) ?>">Kelola tema</a>
</nav>

<h2>Karya terbaru</h2>
<?php if ($terbaru): ?>
    <table class="tabel">
        <thead><tr><th>Judul</th><th>Jenis</th><th>Penulis</th><th>Tanggal</th></tr></thead>
        <tbody>
        <?php foreach ($terbaru as $w): ?>
            <tr>
                <td><a href="<?= e(url('karya.php?id=' . (int) $w['id'])) ?>"><?= e($w['title']) ?></a></td>
                <td><?= e(Work::TYPES[$w['type']]) ?></td>
                <td>@<?= e($w['username']) ?><?= $w['author_banned'] !== null ? ' <span class="badge badge-ban">ter-ban</span>' : '' ?></td>
                <td><?= e(tanggal_id($w['created_at'])) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="muted">Belum ada karya.</p>
<?php endif ?>
<?php include ROOT . '/includes/footer.php'; ?>