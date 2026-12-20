<?php
require __DIR__ . '/../config/bootstrap.php';

require_login();
$id       = filter_var(get_str('id'), FILTER_VALIDATE_INT);
$komentar = ($id !== false && $id > 0) ? Comment::find($id) : null;
if ($komentar === null) {
    abort(404, 'Komentar tidak ditemukan.');
}
if ((int) $komentar['user_id'] !== (int) current_user()['id']) {
    abort(403, 'Anda hanya bisa mengedit komentar sendiri.');
}
$dari = dari_valid(get_str('dari'));
[$errors, $old] = ambil_form_state();

$title = 'Edit komentar';
$menu  = menu_dari($dari);
$css   = ['form.css'];
include ROOT . '/includes/header.php';
?>
<p class="back"><a class="back-link" href="<?= e(url(karya_path((int) $komentar['work_id'], $dari, 'komentar-' . (int) $komentar['id']))) ?>"><?= icon('back') ?>Kembali</a></p>
<h1>Edit komentar</h1>

<form class="form-card form-wide" method="post" action="<?= e(url('aksi.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="komentar_edit">
    <input type="hidden" name="comment_id" value="<?= (int) $komentar['id'] ?>">
    <input type="hidden" name="dari" value="<?= e($dari) ?>">

    <div class="form-row">
        <label class="form-label" for="isi">Komentar</label>
        <textarea class="form-control" name="isi" id="isi" rows="4" maxlength="1000"><?= e($old['isi'] ?? (string) $komentar['body']) ?></textarea>
        <?php if (!empty($errors['isi'])): ?><span class="err-msg"><?= e($errors['isi']) ?></span><?php endif ?>
    </div>

    <button type="submit" class="btn">Simpan komentar</button>
</form>
<?php include ROOT . '/includes/footer.php'; ?>
