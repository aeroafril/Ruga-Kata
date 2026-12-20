<?php
require __DIR__ . '/../config/bootstrap.php';

require_login();
[$errors, $old] = ambil_form_state();

$title = 'Ganti password';
$menu  = 'akun';
$css   = ['form.css'];
include ROOT . '/includes/header.php';
?>
<p class="back"><a class="back-link" href="<?= e(url('akun.php')) ?>"><?= icon('back') ?>Kembali ke Akun</a></p>
<h1>Ganti password</h1>

<form class="form-card" method="post" action="<?= e(url('aksi.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="ganti_password">

    <div class="form-row">
        <label class="form-label" for="password_lama">Password lama</label>
        <input class="form-control" type="password" name="password_lama" id="password_lama" autocomplete="current-password">
        <?php if (!empty($errors['password_lama'])): ?><span class="err-msg"><?= e($errors['password_lama']) ?></span><?php endif ?>
    </div>

    <div class="form-row">
        <label class="form-label" for="password_baru">Password baru</label>
        <input class="form-control" type="password" name="password_baru" id="password_baru" maxlength="72" autocomplete="new-password">
        <span class="form-hint">Minimal 8 karakter.</span>
        <?php if (!empty($errors['password_baru'])): ?><span class="err-msg"><?= e($errors['password_baru']) ?></span><?php endif ?>
    </div>

    <div class="form-row">
        <label class="form-label" for="konfirmasi">Ulangi password baru</label>
        <input class="form-control" type="password" name="konfirmasi" id="konfirmasi" maxlength="72" autocomplete="new-password">
        <?php if (!empty($errors['konfirmasi'])): ?><span class="err-msg"><?= e($errors['konfirmasi']) ?></span><?php endif ?>
    </div>

    <button type="submit" class="btn">Simpan password</button>
</form>
<?php include ROOT . '/includes/footer.php'; ?>
