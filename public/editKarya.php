<?php
// Edit karya: hanya caption yang bisa diubah (seperti Instagram). Mau ganti isi? Hapus lalu unggah ulang.
require __DIR__ . '/../config/bootstrap.php';

require_login();
$id   = filter_var(get_str('id'), FILTER_VALIDATE_INT);
$work = ($id !== false && $id > 0) ? Work::find($id) : null;
if ($work === null) {
    abort(404, 'Karya tidak ditemukan.');
}
if ((int) $work['user_id'] !== (int) current_user()['id']) {
    abort(403, 'Anda hanya bisa mengedit karya milik sendiri.');
}
$dari = dari_valid(get_str('dari'));
[$errors, $old] = ambil_form_state();

$title = 'Edit caption';
$menu  = menu_dari($dari);
$css   = ['form.css'];
include ROOT . '/includes/header.php';
?>
<p class="back"><a class="back-link" href="<?= e(url(karya_path((int) $work['id'], $dari))) ?>"><?= icon('back') ?>Kembali ke karya</a></p>
<h1>Edit caption</h1>
<p class="muted">Karya: <b><?= e($work['title']) ?></b>. Hanya caption yang bisa diubah. Untuk mengganti isi karya, hapus lalu unggah ulang.</p>

<form class="form-card form-wide" method="post" action="<?= e(url('aksi.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="edit_caption">
    <input type="hidden" name="work_id" value="<?= (int) $work['id'] ?>">
    <input type="hidden" name="dari" value="<?= e($dari) ?>">

    <div class="form-row">
        <label class="form-label" for="caption">Caption</label>
        <textarea class="form-control" name="caption" id="caption" rows="5" maxlength="1000"><?= e($old['caption'] ?? (string) $work['caption']) ?></textarea>
        <?php if (!empty($errors['caption'])): ?><span class="err-msg"><?= e($errors['caption']) ?></span><?php endif ?>
    </div>

    <button type="submit" class="btn">Simpan caption</button>
</form>
<?php include ROOT . '/includes/footer.php'; ?>
