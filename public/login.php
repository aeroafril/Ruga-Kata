<?php
require __DIR__ . '/../config/bootstrap.php';

require_guest();
[$errors, $old] = ambil_form_state(); // error + isian dari aksi.php (pola formBiodata.php)

$perlu = [
    'like' => 'Masuk untuk menyukai karya.',
    'komentar' => 'Masuk untuk menulis komentar.',
    'tambah' => 'Masuk untuk menambah karya.',
    'papan' => 'Masuk untuk melihat papan Anda.',
];
$kunci = get_str('perlu');
if (isset($perlu[$kunci])) {
    flash('info', $perlu[$kunci]);
}

$title = 'Masuk';
$css  = ['form.css'];
include ROOT . '/includes/header.php';
?>
<h1>Masuk</h1>

<form class="form-card" method="post" action="<?= e(url('aksi.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="login">

    <div class="form-row">
        <label class="form-label" for="identifier">Username atau email</label>
        <input class="form-control" type="text" name="identifier" id="identifier" autocomplete="username" value="<?= e($old['identifier'] ?? '') ?>">
        <?php if (!empty($errors['identifier'])): ?><span class="err-msg"><?= e($errors['identifier']) ?></span><?php endif ?>
    </div>

    <div class="form-row">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" name="password" id="password" autocomplete="current-password">
        <?php if (!empty($errors['password'])): ?><span class="err-msg"><?= e($errors['password']) ?></span><?php endif ?>
    </div>

    <button type="submit" class="btn">Masuk</button>
    <p class="form-foot">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar</a></p>
</form>
<?php include ROOT . '/includes/footer.php'; ?>
