<?php
// Query tabel comments. Komentar user yang di-ban ikut tersembunyi.

class Comment
{
    public static function forWork(int $workId): array
    {
        return ambil_semua(
            'SELECT c.id, c.user_id, c.body, c.created_at, c.updated_at, u.username, u.avatar_url
             FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.work_id = ? AND u.banned_at IS NULL
             ORDER BY c.created_at ASC, c.id ASC',
            [$workId]
        );
    }

    public static function find(int $id): ?array
    {
        return ambil_satu('SELECT * FROM comments WHERE id = ?', [$id]);
    }

    public static function create(int $userId, int $workId, string $body): int
    {
        tulis('INSERT INTO comments (user_id, work_id, body) VALUES (?, ?, ?)', [$userId, $workId, $body]);
        return id_terakhir();
    }

    public static function updateBody(int $id, string $body): void
    {
        tulis('UPDATE comments SET body = ? WHERE id = ?', [$body, $id]);
    }

    public static function delete(int $id): void
    {
        tulis('DELETE FROM comments WHERE id = ?', [$id]);
    }

    public static function countAll(): int
    {
        return (int) ambil_nilai('SELECT COUNT(*) FROM comments');
    }
}