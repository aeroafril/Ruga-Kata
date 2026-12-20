<?php
class User
{
    public static function find(int $id): ?array
    {
        return ambil_satu('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /** Cari lewat username ATAU email. */
    public static function findByLogin(string $identifier): ?array
    {
        $identifier = trim($identifier);
        return ambil_satu('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1', [$identifier, $identifier]);
    }

    /** $kecuali = id user yang sedang mengedit dirinya (supaya tidak bentrok dengan datanya sendiri). */
    public static function usernameTaken(string $username, int $kecuali = 0): bool
    {
        return (bool) ambil_nilai('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $kecuali]);
    }

    public static function emailTaken(string $email, int $kecuali = 0): bool
    {
        return (bool) ambil_nilai('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $kecuali]);
    }

    /** Buat user baru, mengembalikan id-nya. Melempar mysqli_sql_exception (kode 1062) kalau username/email kembar. */
    public static function create(string $name, string $username, string $email, string $passwordHash, string $role = 'user'): int
    {
        tulis(
            'INSERT INTO users (name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)',
            [$name, $username, $email, $passwordHash, $role]
        );
        return id_terakhir();
    }

    public static function updateIdentitas(int $id, array $d): void
    {
        tulis(
            'UPDATE users SET name = ?, username = ?, email = ?, phone = ?, address = ?, gender = ?, birth_place = ?, birth_date = ? WHERE id = ?',
            [$d['name'], $d['username'], $d['email'], $d['phone'], $d['address'], $d['gender'], $d['birth_place'], $d['birth_date'], $id]
        );
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        tulis('UPDATE users SET password_hash = ? WHERE id = ?', [$passwordHash, $id]);
    }

    public static function setAvatar(int $id, ?string $path): void
    {
        tulis('UPDATE users SET avatar_url = ? WHERE id = ?', [$path, $id]);
    }

    public static function ban(int $id, string $alasan): void
    {
        tulis('UPDATE users SET banned_at = NOW(), ban_reason = ? WHERE id = ?', [$alasan, $id]);
    }

    public static function unban(int $id): void
    {
        tulis('UPDATE users SET banned_at = NULL, ban_reason = NULL WHERE id = ?', [$id]);
    }

    /** Hapus akun. Karya, komentar, dan reaksinya ikut terhapus (ON DELETE CASCADE). */
    public static function delete(int $id): void
    {
        tulis('DELETE FROM users WHERE id = ?', [$id]);
    }

    /* ---------- Panel admin ---------- */

    /** $a = awalan tabel (mis. "u."), supaya sama-sama dipakai query daftar dan query hitung. */
    private static function adminWhere(string $q, array &$params, string $a = ''): string
    {
        if ($q === '') {
            return '';
        }
        $like = '%' . addcslashes($q, '\\%_') . '%';
        array_push($params, $like, $like, $like);
        return " WHERE ({$a}username LIKE ? OR {$a}name LIKE ? OR {$a}email LIKE ?)";
    }

    public static function adminSearch(string $q, int $limit, int $offset): array
    {
        $params = [];
        $sql    = 'SELECT u.*, (SELECT COUNT(*) FROM works w WHERE w.user_id = u.id) AS work_count FROM users u'
                . self::adminWhere($q, $params, 'u.')
                . ' ORDER BY u.created_at DESC, u.id DESC LIMIT ? OFFSET ?';
        array_push($params, $limit, $offset);
        return ambil_semua($sql, $params);
    }

    public static function adminCount(string $q): int
    {
        $params = [];
        $sql    = 'SELECT COUNT(*) FROM users' . self::adminWhere($q, $params);
        return (int) ambil_nilai($sql, $params);
    }

    public static function countAll(): int
    {
        return (int) ambil_nilai('SELECT COUNT(*) FROM users');
    }

    public static function countBanned(): int
    {
        return (int) ambil_nilai('SELECT COUNT(*) FROM users WHERE banned_at IS NOT NULL');
    }
}