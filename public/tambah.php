<?php
require __DIR__ . '/../config/bootstrap.php';

$user = current_user();
[$errors, $old] = ambil_form_state();

$temaList = $user ? Theme::all() : [];
$jenisDipilih = (isset($old['jenis']) && isset(Work::TYPES[$old['jenis']])) ? $old['jenis'] : 'gambar';
$temaDipilih = array_map('intval', is_array($old['tema'] ?? null) ? $old['tema'] : []);

$title = 'Tambah karya';
$menu = 'tambah';
$css = ['kartu.css', 'form.css'];
$js = ['tambah.js'];
include ROOT . '/includes/header.php';
?>
<h1>Tambah karya</h1>
<?php if ($user): ?>
    <form class="form-card form-wide" method="post" action="<?= e(url('aksi.php')) ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah_karya">

        <fieldset class="form-row">
            <legend class="form-label">Jenis karya</legend>
            <div class="radio-group">
                <?php foreach (Work::TYPES as $key => $label): ?>
                    <label class="radio-option">
                        <input type="radio" name="jenis" value="<?= e($key) ?>" <?= $jenisDipilih === $key ? 'checked' : '' ?>> <?= e($label) ?>
                    </label>
                <?php endforeach ?>
            </div>
            <?php if (!empty($errors['jenis'])): ?><span class="err-msg"><?= e($errors['jenis']) ?></span><?php endif ?>
        </fieldset>

        <div class="form-row">
            <label class="form-label" for="judul">Judul</label>
            <input class="form-control" type="text" name="judul" id="judul" maxlength="150" value="<?= e($old['judul'] ?? '') ?>">
            <?php if (!empty($errors['judul'])): ?><span class="err-msg"><?= e($errors['judul']) ?></span><?php endif ?>
        </div>

        <div class="form-row" data-untuk="gambar">
            <label class="form-label" for="gambar">Gambar</label>
            <input class="form-control" type="file" name="gambar" id="gambar" accept="image/jpeg,image/png,image/webp">
            <span class="form-hint">JPG, PNG, atau WEBP. Maksimal 2 MB.</span>
            <?php if (!empty($errors['gambar'])): ?><span class="err-msg"><?= e($errors['gambar']) ?></span><?php endif ?>
        </div>

        <div class="form-row" data-untuk="puisi cerpen">
            <label class="form-label" for="isi">Isi karya</label>
            <textarea class="form-control" name="isi" id="isi" rows="12" maxlength="20000"><?= e($old['isi'] ?? '') ?></textarea>
            <span class="form-hint">Puisi 10 sampai 5.000 karakter. Cerpen 50 sampai 20.000 karakter. Baris baru dipertahankan.</span>
            <?php if (!empty($errors['isi'])): ?><span class="err-msg"><?= e($errors['isi']) ?></span><?php endif ?>
        </div>

        <div class="form-row">
            <label class="form-label" for="caption">Caption (opsional)</label>
            <textarea class="form-control" name="caption" id="caption" rows="3" maxlength="1000"><?= e($old['caption'] ?? '') ?></textarea>
            <?php if (!empty($errors['caption'])): ?><span class="err-msg"><?= e($errors['caption']) ?></span><?php endif ?>
        </div>

        <fieldset class="form-row">
            <legend class="form-label">Tema (opsional, maksimal 5)</legend>
            <div class="check-group">
                <?php foreach ($temaList as $t): ?>
                    <label class="check-option">
                        <input type="checkbox" name="tema[]" value="<?= (int) $t['id'] ?>" <?= in_array((int) $t['id'], $temaDipilih, true) ? 'checked' : '' ?>> <?= e($t['name']) ?>
                    </label>
                <?php endforeach ?>
            </div>
            <?php if (!empty($errors['tema'])): ?><span class="err-msg"><?= e($errors['tema']) ?></span><?php endif ?>
        </fieldset>

        <p class="form-hint">Setelah diunggah, isi karya tidak bisa diubah (hanya caption). Kalau salah, hapus lalu unggah ulang.</p>
        <button type="submit" class="btn">Unggah karya</button>
    </form>
<?php else: ?>
    <div class="empty">
        <p><b>Anda belum bisa menambah karya.</b></p>
        <p>Masuk atau buat akun untuk mengunggah gambar, puisi, atau cerpen.</p>
        <p>
            <a href="<?= e(url('login.php?perlu=tambah')) ?>" class="btn">Masuk</a>
            <a href="<?= e(url('register.php')) ?>" class="link-btn">Daftar akun</a>
        </p>
    </div>
<?php endif ?>
<?php include ROOT . '/includes/footer.php'; ?>
