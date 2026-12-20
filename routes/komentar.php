<?php
function periksa_komentar(string $isi): ?string
{
    if ($isi === '') {
        return 'Komentar tidak boleh kosong.';
    }
    if (mb_strlen($isi) > 1000) {
        return 'Komentar maksimal 1000 karakter.';
    }
    return null;
}

function aksi_komentar_tambah(): void
{
    $workId = (int) post_str('work_id');
    if (Work::find($workId) === null) {
        abort(404, 'Karya tidak ditemukan.');
    }

    $isi = rapikan_teks(post_str('isi'));
    if ($pesan = periksa_komentar($isi)) {
        kembali_dengan_error(karya_path($workId, post_str('dari'), 'komentar'), ['komentar' => $pesan]);
    }

    Comment::create((int) current_user()['id'], $workId, $isi);
    redirect(karya_path($workId, post_str('dari'), 'komentar'));
}

function aksi_komentar_edit(): void
{
    $komentar = Comment::find((int) post_str('comment_id'));
    if ($komentar === null) {
        abort(404, 'Komentar tidak ditemukan.');
    }
    if ((int) $komentar['user_id'] !== (int) current_user()['id']) {
        abort(403, 'Anda hanya bisa mengedit komentar sendiri.');
    }

    $isi = rapikan_teks(post_str('isi'));
    if ($pesan = periksa_komentar($isi)) {
        kembali_dengan_error(path_dengan_dari('editKomentar.php', ['id' => (int) $komentar['id']], post_str('dari')), ['isi' => $pesan]);
    }

    Comment::updateBody((int) $komentar['id'], $isi);
    flash('success', 'Komentar berhasil diperbarui.');
    redirect(karya_path((int) $komentar['work_id'], post_str('dari'), 'komentar'));
}

function aksi_komentar_hapus(): void
{
    $user     = current_user();
    $komentar = Comment::find((int) post_str('comment_id'));
    if ($komentar === null) {
        abort(404, 'Komentar tidak ditemukan.');
    }
    if ((int) $komentar['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
        abort(403, 'Anda tidak boleh menghapus komentar ini.');
    }

    Comment::delete((int) $komentar['id']);
    flash('success', 'Komentar dihapus.');
    redirect(karya_path((int) $komentar['work_id'], post_str('dari'), 'komentar'));
}
