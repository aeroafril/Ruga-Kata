<?php
// Suka karya. Menekan tombol suka dua kali = membatalkan (unlike).

function aksi_reaksi(): void
{
    $workId = (int) post_str('work_id');
    if (Work::find($workId) === null) {
        abort(404, 'Karya tidak ditemukan.');
    }

    $uid = (int) current_user()['id'];
    if (Reaction::hasLiked($uid, $workId)) {
        Reaction::remove($uid, $workId);
    } else {
        Reaction::like($uid, $workId);
    }

    redirect(karya_path($workId, post_str('dari'), 'reaksi'));
}
