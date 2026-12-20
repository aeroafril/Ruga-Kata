<?php
require __DIR__ . '/../config/bootstrap.php';

require_login();
$user = current_user();
[$errors, $old] = ambil_form_state();

$nilai = fn (string $kunci, $bawaan) => array_key_exists($kunci, $old) ? (string) $old[$kunci] : (string) $bawaan;

$lahir = $user['birth_date'] ? explode('-', $user['birth_date']) : ['', '', ''];
$selTgl = $nilai('tgl', $lahir[2] === '' ? '' : (string) (int) $lahir[2]);
$selBln = $nilai('bln', $lahir[1]);
$selThn = $nilai('thn', $lahir[0]);
$selJK  = $nilai('gender', $user['gender'] ?? '');
$tahunSekarang = (int) date('Y');

$title = 'Akun';
$menu  = 'akun';
$css   = ['form.css', 'akun.css'];
include ROOT . '/includes/header.php';
?>
<h1>Akun</h1>

<section class="profile-head">
    <img class="avatar-lg" src="<?= e(avatar_src($user['avatar_url'])) ?>" alt="Foto profil">
    <div>
        <h2><?= e($user['name']) ?></h2>
        <p class="muted">@<?= e($user['username']) ?> &middot; bergabung <?= e(tanggal_id($user['created_at'])) ?><?= $user['role'] === 'admin' ? ' &middot; <b>Admin</b>' : '' ?></p>
        <p><a class="btn btn-small" href="<?= e(url('papan.php?sumber=saya')) ?>">Lihat karya saya</a></p>
    </div>
</section>

<section class="panel" id="foto">
    <h2>Foto profil</h2>
    <div class="foto-actions">
        <form class="form-card" id="form-foto" method="post" action="<?= e(url('aksi.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="ganti_foto">
            <div class="form-row">
                <label class="form-label" for="foto-file">Pilih foto baru</label>
                <input class="form-control" type="file" name="foto" id="foto-file" accept="image/jpeg,image/png,image/webp">
                <span class="form-hint">JPG, PNG, atau WEBP. Maksimal 2 MB.</span>
                <?php if (!empty($errors['foto'])): ?><span class="err-msg"><?= e($errors['foto']) ?></span><?php endif ?>
            </div>
        </form>

        <div class="foto-buttons">
            <button type="submit" form="form-foto" class="btn btn-small">Unggah foto</button>
            <?php if ($user['avatar_url']): ?>
                <form method="post" action="<?= e(url('aksi.php')) ?>" data-konfirmasi="Hapus foto profil?" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus_foto">
                    <button type="submit" class="btn btn-small btn-outline danger">Hapus foto profil</button>
                </form>
            <?php endif ?>
        </div>
    </div>
</section>

<section class="panel" id="identitas">
    <h2>Identitas</h2>
    <form class="form-card form-wide" method="post" action="<?= e(url('aksi.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="edit_identitas">

        <div class="form-row">
            <label class="form-label" for="name">Nama</label>
            <input class="form-control" type="text" name="name" id="name" maxlength="100" value="<?= e($nilai('name', $user['name'])) ?>">
            <?php if (!empty($errors['name'])): ?><span class="err-msg"><?= e($errors['name']) ?></span><?php endif ?>
        </div>

        <div class="form-row">
            <label class="form-label" for="username">Username</label>
            <input class="form-control" type="text" name="username" id="username" maxlength="30" value="<?= e($nilai('username', $user['username'])) ?>">
            <?php if (!empty($errors['username'])): ?><span class="err-msg"><?= e($errors['username']) ?></span><?php endif ?>
        </div>

        <div class="form-row">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" name="email" id="email" maxlength="150" value="<?= e($nilai('email', $user['email'])) ?>">
            <?php if (!empty($errors['email'])): ?><span class="err-msg"><?= e($errors['email']) ?></span><?php endif ?>
        </div>

        <div class="form-row">
            <label class="form-label" for="phone">No. HP</label>
            <input class="form-control" type="text" name="phone" id="phone" inputmode="numeric" maxlength="15" value="<?= e($nilai('phone', $user['phone'] ?? '')) ?>">
            <?php if (!empty($errors['phone'])): ?><span class="err-msg"><?= e($errors['phone']) ?></span><?php endif ?>
        </div>

        <div class="form-row">
            <label class="form-label" for="address">Alamat</label>
            <textarea class="form-control" name="address" id="address" rows="3" maxlength="500"><?= e($nilai('address', $user['address'] ?? '')) ?></textarea>
            <?php if (!empty($errors['address'])): ?><span class="err-msg"><?= e($errors['address']) ?></span><?php endif ?>
        </div>

        <fieldset class="form-row">
            <legend class="form-label">Jenis kelamin</legend>
            <div class="radio-group">
                <label class="radio-option"><input type="radio" name="gender" value="Laki-laki" <?= $selJK === 'Laki-laki' ? 'checked' : '' ?>> Laki-laki</label>
                <label class="radio-option"><input type="radio" name="gender" value="Perempuan" <?= $selJK === 'Perempuan' ? 'checked' : '' ?>> Perempuan</label>
            </div>
            <?php if (!empty($errors['gender'])): ?><span class="err-msg"><?= e($errors['gender']) ?></span><?php endif ?>
        </fieldset>

        <div class="form-row">
            <label class="form-label" for="birth_place">Tempat lahir</label>
            <input class="form-control" type="text" name="birth_place" id="birth_place" maxlength="100" value="<?= e($nilai('birth_place', $user['birth_place'] ?? '')) ?>">
            <?php if (!empty($errors['birth_place'])): ?><span class="err-msg"><?= e($errors['birth_place']) ?></span><?php endif ?>
        </div>

        <fieldset class="form-row">
            <legend class="form-label">Tanggal lahir</legend>
            <div class="dob-group">
                <select name="tgl" class="form-select" aria-label="Tanggal">
                    <option value="">-- Tanggal --</option>
                    <?php for ($t = 1; $t <= 31; $t++): ?>
                        <option value="<?= $t ?>" <?= $selTgl === (string) $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endfor ?>
                </select>
                <select name="bln" class="form-select" aria-label="Bulan">
                    <option value="">-- Bulan --</option>
                    <?php foreach (daftar_bulan() as $kode => $nama): ?>
                        <option value="<?= $kode ?>" <?= $selBln === $kode ? 'selected' : '' ?>><?= e($nama) ?></option>
                    <?php endforeach ?>
                </select>
                <select name="thn" class="form-select" aria-label="Tahun">
                    <option value="">-- Tahun --</option>
                    <?php for ($y = $tahunSekarang; $y >= 1900; $y--): ?>
                        <option value="<?= $y ?>" <?= $selThn === (string) $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor ?>
                </select>
            </div>
            <?php if (!empty($errors['birth_date'])): ?><span class="err-msg"><?= e($errors['birth_date']) ?></span><?php endif ?>
        </fieldset>

        <button type="submit" class="btn">Simpan identitas</button>
    </form>
</section>

<section class="panel" id="keamanan">
    <h2>Keamanan</h2>
    <p><a class="btn btn-small btn-outline danger" href="<?= e(url('gantiPassword.php')) ?>">Ganti password</a></p>
</section>

<section class="panel">
    <h2>Keluar</h2>
    <form method="post" action="<?= e(url('aksi.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="logout">
        <button type="submit" class="btn btn-small btn-outline danger">Keluar</button>
    </form>
</section>

<?php include ROOT . '/includes/footer.php'; ?>