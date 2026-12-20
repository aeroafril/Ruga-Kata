<?php
require __DIR__ . '/../config/bootstrap.php';

require_guest();
[$errors, $old] = ambil_form_state();

$title = 'Daftar';
$css = ['form.css'];
$js = ['register.js'];
include ROOT . '/includes/header.php';
?>
<h1>Daftar</h1>

<form class="form-card" method="post" action="<?= e(url('aksi.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="register">

    <div class="form-row">
        <label class="form-label" for="name">Nama</label>
        <input class="form-control" type="text" name="name" id="name" maxlength="100" autocomplete="name" value="<?= e($old['name'] ?? '') ?>">
        <?php if (!empty($errors['name'])): ?><span class="err-msg"><?= e($errors['name']) ?></span><?php endif ?>
    </div>

    <div class="form-row">
        <label class="form-label" for="username">Username</label>
        <input class="form-control" type="text" name="username" id="username" maxlength="30" autocomplete="username" value="<?= e($old['username'] ?? '') ?>">
        <?php if (!empty($errors['username'])): ?><span class="err-msg"><?= e($errors['username']) ?></span><?php endif ?>
    </div>

    <div class="form-row">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" name="email" id="email" maxlength="150" autocomplete="email" value="<?= e($old['email'] ?? '') ?>">
        <?php if (!empty($errors['email'])): ?><span class="err-msg"><?= e($errors['email']) ?></span><?php endif ?>
    </div>

    <div class="form-row">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" name="password" id="password" maxlength="72" autocomplete="new-password">
        <span class="form-hint">Minimal 8 karakter.</span>
        <?php if (!empty($errors['password'])): ?><span class="err-msg"><?= e($errors['password']) ?></span><?php endif ?>
    </div>

    <div class="form-row">
        <label class="form-label" for="pin">Kode captcha</label>
        <div class="captcha-card">
            <div class="captcha-preview">
                <img id="captchaImg" src="<?= e(url('captcha.php')) ?>?t=<?= time() ?>" data-src="<?= e(url('captcha.php')) ?>" alt="Gambar kode captcha" width="160" height="50">
                <button type="button" class="link-btn" id="captchaRefresh">Ganti gambar</button>
            </div>
            <span class="form-hint">Ketik karakter yang terlihat pada gambar.</span>
            <input class="form-control" type="text" name="pin" id="pin" maxlength="5" autocomplete="off" autocapitalize="characters">
            <?php if (!empty($errors['pin'])): ?><span class="err-msg"><?= e($errors['pin']) ?></span><?php endif ?>
        </div>
    </div>

    <button type="submit" class="btn">Daftar</button>
    <p class="form-foot">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
</form>
<?php include ROOT . '/includes/footer.php'; ?>
