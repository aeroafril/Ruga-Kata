<?php
$isImage = $work['type'] === 'gambar';
$karyaUrl = url(karya_path((int) $work['id'], dari_saat_ini()));
?>
<article class="card card-<?= e($work['type']) ?>">
    <a class="card-link" href="<?= e($karyaUrl) ?>">
        <?php if ($isImage): ?>
            <img src="<?= e(media_url($work['file_url'])) ?>" alt="<?= e($work['title']) ?>" loading="lazy">
        <?php else: ?>
            <div class="card-text">
                <span class="card-kind"><?= e(Work::TYPES[$work['type']]) ?></span>
                <p class="card-excerpt"><?= e(mb_strimwidth((string) $work['content_text'], 0, 220, '…')) ?></p>
            </div>
        <?php endif ?>
        <h3 class="card-title"><?= e($work['title']) ?></h3>
    </a>
    <div class="card-meta">
        <span>oleh <?= e($work['username']) ?></span>
        <span class="likes" aria-label="<?= (int) $work['like_count'] ?> suka"><?= icon('heart') ?><?= (int) $work['like_count'] ?></span>
    </div>
</article>
