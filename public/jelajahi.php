<?php
// Jelajahi: kelompok tema (default), hasil pencarian (?q=), atau karya satu tema (?tema=).
// Satu-satunya halaman yang punya kolom cari; mencakup semua jenis karya dan tema.
require __DIR__ . '/../config/bootstrap.php';
require ROOT . '/utils/pagination.php';

$q    = (isset($_GET['q']) && is_string($_GET['q'])) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$slug = (isset($_GET['tema']) && is_string($_GET['tema'])) ? $_GET['tema'] : '';

$tema = null;
if ($q === '' && $slug !== '') {
    $tema = Theme::findBySlug($slug);
    if ($tema === null) {
        abort(404, 'Tema tidak ditemukan.');
    }
}

$mode = $q !== '' ? 'cari' : ($tema ? 'tema' : 'kelompok');

$works = [];
$total = 0;
$page  = 1;
if ($mode !== 'kelompok') {
    $filters = $mode === 'cari' ? ['q' => $q] : ['theme' => $tema['slug']];
    $total   = Work::count($filters);
    $pages   = max(1, (int) ceil($total / Work::PER_PAGE));
    $page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    $works   = Work::search($filters, Work::PER_PAGE, ($page - 1) * Work::PER_PAGE);
} else {
    $temaList = array_filter(Theme::withCounts(), fn ($t) => (int) $t['work_count'] > 0);
}

$title  = 'Jelajahi';
$menu   = 'jelajahi';
$search = ['value' => $q];
$css    = ['kartu.css', 'jelajahi.css'];
include ROOT . '/includes/header.php';
?>
<?php if ($mode === 'kelompok'): ?>
    <h1>Jelajahi tema</h1>
    <?php if ($temaList): ?>
        <ul class="theme-grid">
            <?php foreach ($temaList as $t): ?>
                <li>
                    <a class="theme-tile" href="<?= e(url('jelajahi.php?tema=' . urlencode($t['slug']))) ?>">
                        <?php if ($t['cover_url']): ?>
                            <img src="<?= e(media_url($t['cover_url'])) ?>" alt="" loading="lazy">
                        <?php endif ?>
                        <span class="theme-name"><?= e($t['name']) ?></span>
                        <span class="theme-count"><?= (int) $t['work_count'] ?> karya</span>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <div class="empty"><p><b>Belum ada tema yang berisi karya.</b></p></div>
    <?php endif ?>
<?php else: ?>
    <p class="back"><a class="back-link" href="<?= e(url('jelajahi.php')) ?>"><?= icon('back') ?>Semua tema</a></p>
    <h1><?= $mode === 'cari' ? 'Hasil untuk “' . e($q) . '”' : 'Tema: ' . e($tema['name']) ?></h1>
    <?php if ($works): ?>
        <p class="result-count"><?= $total ?> karya</p>
        <div class="masonry">
            <?php foreach ($works as $work): ?>
                <?php include ROOT . '/includes/work_card.php'; ?>
            <?php endforeach ?>
        </div>
        <?= pagination_html($total, Work::PER_PAGE, $page, 'jelajahi.php', $mode === 'cari' ? ['q' => $q] : ['tema' => $tema['slug']]) ?>
    <?php else: ?>
        <div class="empty">
            <p><b>Tidak ada karya yang cocok.</b></p>
            <p>Coba kata kunci lain, atau jelajahi lewat <a href="<?= e(url('jelajahi.php')) ?>">daftar tema</a>.</p>
        </div>
    <?php endif ?>
<?php endif ?>
<?php include ROOT . '/includes/footer.php'; ?>