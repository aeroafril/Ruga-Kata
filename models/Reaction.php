<?php
// Suka (like). Satu user hanya punya satu reaksi per karya (UNIQUE di database).

class Reaction
{
    public static function hasLiked(int $userId, int $workId): bool
    {
        return ambil_nilai("SELECT 1 FROM reactions WHERE user_id = ? AND work_id = ? AND type = 'like'", [$userId, $workId]) !== null;
    }

    public static function like(int $userId, int $workId): void
    {
        tulis(
            "INSERT INTO reactions (user_id, work_id, type) VALUES (?, ?, 'like')
             ON DUPLICATE KEY UPDATE type = 'like', created_at = NOW()",
            [$userId, $workId]
        );
    }

    public static function remove(int $userId, int $workId): void
    {
        tulis('DELETE FROM reactions WHERE user_id = ? AND work_id = ?', [$userId, $workId]);
    }
}