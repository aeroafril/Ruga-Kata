<?php
require __DIR__ . '/../config/bootstrap.php';
require ROOT . '/utils/pagination.php';

$jenis = $_GET['jenis'] ?? '';
if (!is_string($jenis) || !isset(Work::TYPES[$jenis])) {
    $jenis = 'gambar';
}

$filters = ['type' => $jenis];
$total   = Work::count($filters);
$pages   = max(1, (int) ceil($total / Work::PER_PAGE));
$page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$works   = Work::search($filters, Work::PER_PAGE, ($page - 1) * Work::PER_PAGE);

$chips = [];
foreach (Work::TYPES as $key => $label) {
    $chips[] = ['label' => $label, 'href' => 'index.php?jenis=' . $key, 'active' => $key === $jenis];
}

$title = 'Home';
$menu  = 'home';
$css   = ['kartu.css'];
include ROOT . '/includes/header.php';
?>
<?php if ($works): ?>
    <div class="masonry">
        <?php foreach ($works as $work): ?>
            <?php include ROOT . '/includes/work_card.php'; ?>
        <?php endforeach ?>
    </div>
    <?= pagination_html($total, Work::PER_PAGE, $page, 'index.php', ['jenis' => $jenis]) ?>
<?php else: ?>
    <div class="empty">
        <p><b>Belum ada <?= e(mb_strtolower(Work::TYPES[$jenis])) ?>.</b></p>
        <p>Karya yang diunggah anggota komunitas akan tampil di sini.</p>
    </div>
<?php endif ?>
<?php include ROOT . '/includes/footer.php'; ?>
