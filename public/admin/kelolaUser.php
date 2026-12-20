<?php
require __DIR__ . '/../../config/bootstrap.php';
require ROOT . '/utils/pagination.php';

require_admin();

const PER_HALAMAN_ADMIN = 20;

$q     = mb_substr(trim(get_str('q')), 0, 100);
$total = User::adminCount($q);
$pages = max(1, (int) ceil($total / PER_HALAMAN_ADMIN));
$page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$users = User::adminSearch($q, PER_HALAMAN_ADMIN, ($page - 1) * PER_HALAMAN_ADMIN);
$saya  = (int) current_user()['id'];

$title = 'Kelola user';
$menu  = 'admin';
$css   = ['admin.css', 'form.css'];
include ROOT . '/includes/header.php';
?>
<p class="back"><a class="back-link" href="<?= e(url('admin/dashboard.php')) ?>"><?= icon('back') ?>Dashboard</a></p>
<h1>Kelola user</h1>

<form class="filter-bar" method="get" action="<?= e(url('admin/kelolaUser.php')) ?>">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari nama, username, atau email" aria-label="Cari user">
    <button type="submit" class="btn btn-small">Cari</button>
</form>
<p class="muted"><?= $total ?> user</p>

<?php if ($users): ?>
    <div class="tabel-wrap">
    <table class="tabel">
        <thead><tr><th>User</th><th>Role</th><th>Karya</th><th>Daftar</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><b><?= e($u['name']) ?></b><br><span class="muted">@<?= e($u['username']) ?> &middot; <?= e($u['email']) ?></span></td>
                <td><?= e($u['role']) ?></td>
                <td><?= (int) $u['work_count'] ?></td>
                <td><?= e(tanggal_id($u['created_at'])) ?></td>
                <td>
                    <?php if ($u['banned_at'] !== null): ?>
                        <span class="badge badge-ban">Ter-ban</span><br>
                        <span class="muted"><?= e((string) $u['ban_reason']) ?></span>
                    <?php else: ?>
                        <span class="badge badge-ok">Aktif</span>
                    <?php endif ?>
                </td>
                <td>
                    <?php if ($u['role'] === 'admin' || (int) $u['id'] === $saya): ?>
                        <span class="muted">&mdash;</span>
                    <?php elseif ($u['banned_at'] !== null): ?>
                        <form method="post" action="<?= e(url('aksi.php')) ?>" data-konfirmasi="Aktifkan kembali @<?= e($u['username']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="unban">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>">
                            <input type="hidden" name="page" value="<?= $page ?>">
                            <button type="submit" class="btn btn-small">Unban</button>
                        </form>
                    <?php else: ?>
                        <form class="ban-form" method="post" action="<?= e(url('aksi.php')) ?>" data-konfirmasi="Ban @<?= e($u['username']) ?>? Karyanya akan disembunyikan.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="ban">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>">
                            <input type="hidden" name="page" value="<?= $page ?>">
                            <input class="form-control" type="text" name="alasan" maxlength="500" placeholder="Alasan ban (wajib)" aria-label="Alasan ban untuk @<?= e($u['username']) ?>">
                            <button type="submit" class="btn btn-small btn-danger">Ban</button>
                        </form>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    </div>
    <?= pagination_html($total, PER_HALAMAN_ADMIN, $page, 'admin/kelolaUser.php', array_filter(['q' => $q])) ?>
<?php else: ?>
    <div class="empty"><p><b>Tidak ada user yang cocok.</b></p></div>
<?php endif ?>
<?php include ROOT . '/includes/footer.php'; ?>