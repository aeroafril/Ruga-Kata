<?php
require __DIR__ . '/../../config/bootstrap.php';

require_admin();
[$errors, $old] = ambil_form_state();
$temaList = Theme::adminList();

$title = 'Kelola tema';
$menu  = 'admin';
$css   = ['admin.css', 'form.css'];
include ROOT . '/includes/header.php';
?>
<p class="back"><a class="back-link" href="<?= e(url('admin/dashboard.php')) ?>"><?= icon('back') ?>Dashboard</a></p>
<h1>Kelola tema</h1>

<form class="filter-bar" method="post" action="<?= e(url('aksi.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tema_tambah">
    <input class="form-control" type="text" name="nama" maxlength="50" value="<?= e($old['nama'] ?? '') ?>" placeholder="Nama tema baru" aria-label="Nama tema baru">
    <button type="submit" class="btn btn-small">Tambah tema</button>
</form>
<?php if (!empty($errors['tambah'])): ?><p class="err-msg"><?= e($errors['tambah']) ?></p><?php endif ?>

<div class="tabel-wrap">
<table class="tabel">
    <thead><tr><th>Nama</th><th>Slug</th><th>Karya</th><th>Ubah nama</th><th>Hapus</th></tr></thead>
    <tbody>
    <?php foreach ($temaList as $t): ?>
        <tr>
            <td><?= e($t['name']) ?></td>
            <td class="muted"><?= e($t['slug']) ?></td>
            <td><?= (int) $t['work_count'] ?></td>
            <td>
                <form class="ban-form" method="post" action="<?= e(url('aksi.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="tema_ubah">
                    <input type="hidden" name="tema_id" value="<?= (int) $t['id'] ?>">
                    <input class="form-control" type="text" name="nama" maxlength="50" value="<?= e($t['name']) ?>" aria-label="Nama baru untuk <?= e($t['name']) ?>">
                    <button type="submit" class="btn btn-small btn-outline">Simpan</button>
                </form>
            </td>
            <td>
                <form method="post" action="<?= e(url('aksi.php')) ?>" data-konfirmasi="Hapus tema &quot;<?= e($t['name']) ?>&quot;? Karya yang memakainya tetap ada, hanya temanya terlepas.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="tema_hapus">
                    <input type="hidden" name="tema_id" value="<?= (int) $t['id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
</div>
<?php include ROOT . '/includes/footer.php'; ?>