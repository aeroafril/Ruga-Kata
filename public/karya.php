<?php
require __DIR__ . '/../config/bootstrap.php';

$id = filter_var(get_str('id'), FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    abort(404, 'Karya tidak ditemukan.');
}

$user    = current_user();
$isAdmin = $user && ($user['role'] ?? '') === 'admin';

// Admin boleh melihat karya milik user yang di-ban
$work = Work::find($id, $isAdmin);
if ($work === null) {
    abort(404, 'Karya tidak ditemukan.');
}

$dari = dari_valid(get_str('dari'));
$balik = $dari !== '' ? $dari : 'index.php';

$workId = (int) $work['id'];
$isImage = $work['type'] === 'gambar' && !empty($work['file_url']);
$tags = Work::themes($workId);
$comments = Comment::forWork($workId);
$likeCount = (int) $work['like_count'];
$liked = $user ? Reaction::hasLiked((int) $user['id'], $workId) : false;
$isOwner = $user && (int) $work['user_id'] === (int) $user['id'];
$canDelete = $isOwner || $isAdmin;
$shareUrl = url(karya_path($workId));
$authorName = $work['author_name'] ?: $work['username'];

[$errors, $old] = ambil_form_state();

$title = (string) $work['title'];
$menu = menu_dari($dari);
$css = ['form.css', 'karya.css'];
include ROOT . '/includes/header.php';
?>

<article class="pin-detail">
    <div class="pin-media">
        <a class="pin-back" href="<?= e(url($balik)) ?>" aria-label="Kembali"><?= icon('back') ?></a>
        <?php if ($isImage): ?>
            <img src="<?= e(media_url($work['file_url'])) ?>" alt="<?= e($work['title']) ?>">
        <?php else: ?>
            <div class="pin-text-fallback"><?= nl2br(e((string) $work['content_text'])) ?></div>
        <?php endif ?>
    </div>

    <div class="pin-side">
        <div class="pin-toolbar" id="reaksi">
            <div class="pin-actions-left">
                <?php if ($user): ?>
                    <form method="post" action="<?= e(url('aksi.php')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="reaksi">
                        <input type="hidden" name="work_id" value="<?= $workId ?>">
                        <input type="hidden" name="dari" value="<?= e($dari) ?>">
                        <button type="submit" class="pin-icon-btn <?= $liked ? 'is-active' : '' ?>"
                                aria-pressed="<?= $liked ? 'true' : 'false' ?>"
                                aria-label="<?= $liked ? 'Batalkan suka' : 'Suka' ?>, <?= $likeCount ?> suka">
                            <?= icon($liked ? 'heart_on' : 'heart') ?><?= $likeCount ?>
                        </button>
                    </form>
                <?php else: ?>
                    <a class="pin-icon-btn" href="<?= e(url('login.php?perlu=like')) ?>"
                       aria-label="Masuk untuk menyukai, <?= $likeCount ?> suka">
                        <?= icon('heart') ?><?= $likeCount ?>
                    </a>
                <?php endif ?>

                <button type="button" class="pin-icon-btn" id="btn-share"
                        data-share-url="<?= e($shareUrl) ?>"
                        data-share-title="<?= e($work['title']) ?>">
                    <?= icon('share') ?>Bagikan
                </button>

                <?php if ($isImage): ?>
                    <a class="pin-icon-btn" href="<?= e(url('unduh.php?id=' . $workId)) ?>"><?= icon('download') ?>Unduh</a>
                <?php endif ?>
            </div>

            <?php if ($isOwner || $canDelete): ?>
                <div class="pin-owner-actions">
                    <?php if ($isOwner): ?>
                        <a class="pin-icon-btn" href="<?= e(url(path_dengan_dari('editKarya.php', ['id' => $workId], $dari))) ?>"><?= icon('edit') ?>Edit</a>
                    <?php endif ?>
                    <?php if ($canDelete): ?>
                        <form method="post" action="<?= e(url('aksi.php')) ?>" data-konfirmasi="Hapus karya ini?" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus_karya">
                            <input type="hidden" name="work_id" value="<?= $workId ?>">
                            <input type="hidden" name="dari" value="<?= e($dari) ?>">
                            <button type="submit" class="pin-icon-btn danger-btn"><?= icon('trash') ?>Hapus</button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>

        <h1 class="pin-title"><?= e($work['title']) ?></h1>

        <div class="pin-author">
            <img class="avatar-sm" src="<?= e(avatar_src($work['author_avatar'] ?? null)) ?>" alt="">
            <span>
                oleh <strong><?= e($authorName) ?></strong>
                <?php if (!empty($work['created_at'])): ?>
                    &middot; <?= e(tanggal_id($work['created_at'])) ?>
                <?php endif ?>
            </span>
        </div>

        <?php if (!empty($work['caption'])): ?>
            <p class="pin-caption"><?= e($work['caption']) ?></p>
        <?php endif ?>

        <?php if (!empty($tags)): ?>
            <ul class="pin-tags">
                <?php foreach ($tags as $tag): ?>
                    <li><a href="<?= e(url('jelajahi.php?tema=' . urlencode($tag['slug']))) ?>">#<?= e($tag['name']) ?></a></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>

        <h2 class="pin-comments-title"><?= icon('comment') ?>Komentar (<?= count($comments) ?>)</h2>

        <div class="pin-comments" id="komentar">
            <?php if (empty($comments)): ?>
                <p class="muted pin-empty-comments">Belum ada komentar.</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                    <?php
                    $myComment = $user && (int) $comment['user_id'] === (int) $user['id'];
                    $canRemove = $myComment || $isAdmin;
                    ?>
                    <div class="pin-comment-item" id="komentar-<?= (int) $comment['id'] ?>">
                        <div class="pin-comment-head">
                            <strong><?= e($comment['username']) ?></strong>
                            <span><?= e(tanggal_id($comment['created_at'])) ?></span>
                        </div>
                        <p class="pin-body"><?= nl2br(e($comment['body'])) ?></p>
                        <?php if ($myComment || $canRemove): ?>
                            <div class="pin-comment-tools">
                                <?php if ($myComment): ?>
                                    <a href="<?= e(url(path_dengan_dari('editKomentar.php', ['id' => (int) $comment['id']], $dari))) ?>">Edit</a>
                                <?php endif ?>
                                <?php if ($canRemove): ?>
                                    <form method="post" action="<?= e(url('aksi.php')) ?>" data-konfirmasi="Hapus komentar?" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="komentar_hapus">
                                        <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                        <input type="hidden" name="dari" value="<?= e($dari) ?>">
                                        <button type="submit" class="link-btn">Hapus</button>
                                    </form>
                                <?php endif ?>
                            </div>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            <?php endif ?>
        </div>

        <?php if ($user): ?>
            <form class="pin-comment-form" method="post" action="<?= e(url('aksi.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="komentar_tambah">
                <input type="hidden" name="work_id" value="<?= $workId ?>">
                <input type="hidden" name="dari" value="<?= e($dari) ?>">
                <input type="text" name="isi" maxlength="1000" required
                       value="<?= e((string) ($old['isi'] ?? '')) ?>"
                       placeholder="Tambahkan komentar" aria-label="Komentar">
                <button type="submit" class="btn btn-small">Kirim</button>
            </form>
            <?php if (!empty($errors['komentar'])): ?>
                <span class="err-msg"><?= e($errors['komentar']) ?></span>
            <?php endif ?>
        <?php else: ?>
            <p class="pin-comment-login">
                <a href="<?= e(url('login.php?perlu=komentar')) ?>">Masuk</a> untuk menyukai atau menambahkan komentar.
            </p>
        <?php endif ?>
    </div>
</article>

<script>
document.getElementById('btn-share')?.addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    const url = new URL(btn.dataset.shareUrl || window.location.href, window.location.origin).href;
    const title = btn.dataset.shareTitle || document.title;

    if (navigator.share) {
        try {
            await navigator.share({ title, url });
            return;
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
        }
    }

    try {
        await navigator.clipboard.writeText(url);
        const label = btn.lastChild;
        const oldText = label.textContent;
        label.textContent = 'Tautan disalin';
        setTimeout(() => { label.textContent = oldText; }, 1800);
    } catch (_) {
        prompt('Salin tautan ini:', url);
    }
});
</script>

<?php include ROOT . '/includes/footer.php'; ?>