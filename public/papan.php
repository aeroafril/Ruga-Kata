<?php
require __DIR__ . '/../config/bootstrap.php';
require ROOT . '/utils/pagination.php';

$jenis = get_str('jenis');
if (!isset(Work::TYPES[$jenis])) {
    $jenis = 'gambar';
}
$sumber = get_str('sumber');
if (!isset(Work::SUMBER[$sumber])) {
    $sumber = 'semua';
}

$user = current_user();
$works = [];
$total = 0;
$page = 1;
if ($user) {
    $uid = (int) $user['id'];
    $total = Work::countOnBoard($uid, $jenis, $sumber);
    $pages = max(1, (int) ceil($total / Work::PER_PAGE));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $works = Work::onBoard($uid, $jenis, $sumber, Work::PER_PAGE, ($page - 1) * Work::PER_PAGE);
}

$chips = [];
foreach (Work::TYPES as $key => $label) {
    $chips[] = ['label' => $label, 'href' => 'papan.php?' . http_build_query(['jenis' => $key, 'sumber' => $sumber]), 'active' => $key === $jenis];
}

$title = 'Papan Anda';
$menu = 'papan';
$css = ['kartu.css'];
include ROOT . '/includes/header.php';
?>
<h1>Papan Anda</h1>
<?php if ($user): ?>
    <div class="sub-chips" aria-label="Sumber karya">
        <?php foreach (Work::SUMBER as $key => $label): ?>
            <a href="<?= e(url('papan.php?' . http_build_query(['jenis' => $jenis, 'sumber' => $key]))) ?>"
               class="chip <?= $sumber === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach ?>
    </div>

    <?php if ($works): ?>
        <div class="masonry">
            <?php foreach ($works as $work): ?>
                <?php include ROOT . '/includes/work_card.php'; ?>
            <?php endforeach ?>
        </div>
        <?= pagination_html($total, Work::PER_PAGE, $page, 'papan.php', ['jenis' => $jenis, 'sumber' => $sumber]) ?>
    <?php else: ?>
        <div class="empty">
            <p><b>Belum ada <?= e(mb_strtolower(Work::TYPES[$jenis])) ?> di papan Anda.</b></p>
            <p>Karya yang Anda unggah dan Anda sukai akan muncul di sini.</p>
            <p><a href="<?= e(url('tambah.php')) ?>" class="btn btn-small">Tambah karya</a></p>
        </div>
    <?php endif ?>
<?php else: ?>
    <div class="empty">
        <p><b>Papan Anda masih kosong.</b></p>
        <p>Masuk untuk mengumpulkan karya yang Anda unggah dan sukai di sini.</p>
        <p>
            <a href="<?= e(url('login.php?perlu=papan')) ?>" class="btn">Masuk</a>
            <a href="<?= e(url('register.php')) ?>" class="link-btn">Daftar akun</a>
        </p>
    </div>
<?php endif ?>
<?php include ROOT . '/includes/footer.php'; ?>
