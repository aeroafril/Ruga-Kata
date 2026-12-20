<?php
require __DIR__ . '/../../config/bootstrap.php';
require ROOT . '/utils/pagination.php';

require_admin();

const PER_HALAMAN_ADMIN = 20;

$q     = mb_substr(trim(get_str('q')), 0, 100);
$jenis = get_str('jenis');
$filters = ['q' => $q];
if (isset(Work::TYPES[$jenis])) {
    $filters['type'] = $jenis;
} else {
    $jenis = '';
}

$total = Work::adminCount($filters);
$pages = max(1, (int) ceil($total / PER_HALAMAN_ADMIN));
$page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$karya = Work::adminSearch($filters, PER_HALAMAN_ADMIN, ($page - 1) * PER_HALAMAN_ADMIN);

$title = 'Kelola karya';
$menu  = 'admin';
$css   = ['admin.css', 'form.css'];
include ROOT . '/includes/header.php';
?>
<p class="back"><a class="back-link" href="<?= e(url('admin/dashboard.php')) ?>"><?= icon('back') ?>Dashboard</a></p>
<h1>Kelola karya</h1>

<form class="filter-bar" method="get" action="<?= e(url('admin/kelolaKarya.php')) ?>">
    <input class="form-control" type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari judul, caption, atau penulis" aria-label="Cari karya">
    <select class="form-select" name="jenis" aria-label="Jenis">
        <option value="">Semua jenis</option>
        <?php foreach (Work::TYPES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $jenis === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach ?>
    </select>
    <button type="submit" class="btn btn-small">Cari</button>
</form>
<p class="muted"><?= $total ?> karya</p>

<?php if ($karya): ?>
    <div class="tabel-wrap">
    <table class="tabel">
        <thead><tr><th>Judul</th><th>Jenis</th><th>Penulis</th><th>Tanggal</th><th>Suka</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($karya as $w): ?>
            <tr>
                <td><a href="<?= e(url('karya.php?id=' . (int) $w['id'])) ?>"><?= e($w['title']) ?></a></td>
                <td><?= e(Work::TYPES[$w['type']]) ?></td>
                <td>@<?= e($w['username']) ?><?= $w['author_banned'] !== null ? ' <span class="badge badge-ban">ter-ban</span>' : '' ?></td>
                <td><?= e(tanggal_id($w['created_at'])) ?></td>
                <td><?= (int) $w['like_count'] ?></td>
                <td>
                    <form method="post" action="<?= e(url('aksi.php')) ?>" data-konfirmasi="Hapus karya &quot;<?= e($w['title']) ?>&quot; karena melanggar aturan? Tidak bisa dibatalkan.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus_karya">
                        <input type="hidden" name="work_id" value="<?= (int) $w['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    </div>
    <?= pagination_html($total, PER_HALAMAN_ADMIN, $page, 'admin/kelolaKarya.php', array_filter(['q' => $q, 'jenis' => $jenis])) ?>
<?php else: ?>
    <div class="empty"><p><b>Tidak ada karya yang cocok.</b></p></div>
<?php endif ?>
<?php include ROOT . '/includes/footer.php'; ?>