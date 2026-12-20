<?php
class Work
{
    public const TYPES    = ['gambar' => 'Gambar', 'puisi' => 'Puisi', 'cerpen' => 'Cerpen'];
    public const PER_PAGE = 24;
    public const SUMBER   = ['semua' => 'Semua', 'saya' => 'Karya saya', 'disukai' => 'Disukai'];

    private const SELECT = "SELECT w.*, u.username, u.name AS author_name, u.avatar_url AS author_avatar,
            u.banned_at AS author_banned,
            (SELECT COUNT(*) FROM reactions r WHERE r.work_id = w.id AND r.type = 'like') AS like_count
        FROM works w JOIN users u ON u.id = w.user_id";

    private static function where(array $filters, array &$params, bool $publik): string
    {
        $sql = ' WHERE 1 = 1';
        if ($publik) {
            $sql .= ' AND u.banned_at IS NULL';
        }
        if (!empty($filters['type'])) {
            $sql .= ' AND w.type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['theme'])) {
            $sql .= ' AND EXISTS (SELECT 1 FROM work_themes wt JOIN themes t ON t.id = wt.theme_id
                                  WHERE wt.work_id = w.id AND t.slug = ?)';
            $params[] = $filters['theme'];
        }
        if (isset($filters['q']) && $filters['q'] !== '') {
            // % dan _ dari user dianggap huruf biasa, bukan wildcard
            $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
            $sql .= ' AND (w.title LIKE ? OR w.caption LIKE ? OR u.username LIKE ?
                           OR EXISTS (SELECT 1 FROM work_themes wt JOIN themes t ON t.id = wt.theme_id
                                      WHERE wt.work_id = w.id AND t.name LIKE ?))';
            array_push($params, $like, $like, $like, $like);
        }
        return $sql;
    }

    // Tampilan publik

    /** Daftar karya terbaru dulu. */
    public static function search(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $sql    = self::SELECT . self::where($filters, $params, true) . ' ORDER BY w.created_at DESC, w.id DESC LIMIT ? OFFSET ?';
        array_push($params, $limit, $offset);
        return ambil_semua($sql, $params);
    }

    public static function count(array $filters): int
    {
        $params = [];
        $sql    = 'SELECT COUNT(*) FROM works w JOIN users u ON u.id = w.user_id' . self::where($filters, $params, true);
        return (int) ambil_nilai($sql, $params);
    }

    /** Satu karya. Null kalau tidak ada, atau penulisnya di-ban (kecuali $termasukTersembunyi = true, untuk admin). */
    public static function find(int $id, bool $termasukTersembunyi = false): ?array
    {
        $sql = self::SELECT . ' WHERE w.id = ?' . ($termasukTersembunyi ? '' : ' AND u.banned_at IS NULL');
        return ambil_satu($sql, [$id]);
    }

    public static function themes(int $workId): array
    {
        return ambil_semua(
            'SELECT t.id, t.name, t.slug FROM themes t JOIN work_themes wt ON wt.theme_id = t.id WHERE wt.work_id = ? ORDER BY t.name',
            [$workId]
        );
    }

    /* ---------- Papan: karya sendiri + karya yang di-like ---------- */

    private static function boardFrom(int $uid, string $type, string $source, array &$params): string
    {
        $sql = " FROM works w JOIN users u ON u.id = w.user_id
                 LEFT JOIN reactions r ON r.work_id = w.id AND r.user_id = ? AND r.type = 'like'
                 WHERE u.banned_at IS NULL AND w.type = ?";
        $params = [$uid, $type];
        if ($source === 'saya') {
            $sql .= ' AND w.user_id = ?';
            $params[] = $uid;
        } elseif ($source === 'disukai') {
            $sql .= ' AND r.id IS NOT NULL';
        } else {
            $sql .= ' AND (w.user_id = ? OR r.id IS NOT NULL)';
            $params[] = $uid;
        }
        return $sql;
    }

    /** Isi Papan, urut waktu masuk papan (waktu upload untuk karya sendiri, waktu like untuk karya orang). */
    public static function onBoard(int $uid, string $type, string $source, int $limit, int $offset): array
    {
        $params = [];
        $from   = self::boardFrom($uid, $type, $source, $params);
        $sql    = "SELECT w.*, u.username, u.name AS author_name, u.avatar_url AS author_avatar,
                          (SELECT COUNT(*) FROM reactions x WHERE x.work_id = w.id AND x.type = 'like') AS like_count,
                          COALESCE(r.created_at, w.created_at) AS added_at" . $from
                . ' ORDER BY added_at DESC, w.id DESC LIMIT ? OFFSET ?';
        array_push($params, $limit, $offset);
        return ambil_semua($sql, $params);
    }

    public static function countOnBoard(int $uid, string $type, string $source): int
    {
        $params = [];
        $from   = self::boardFrom($uid, $type, $source, $params);
        return (int) ambil_nilai('SELECT COUNT(*)' . $from, $params);
    }

    /* ---------- Tulis ---------- */

    /** Simpan karya + temanya sekaligus (kalau gagal di tengah, semuanya dibatalkan). Mengembalikan id karya. */
    public static function create(int $userId, string $type, string $title, ?string $caption, ?string $fileUrl, ?string $content, array $themeIds): int
    {
        $db = koneksi();
        $db->begin_transaction();
        try {
            tulis(
                'INSERT INTO works (user_id, type, title, caption, file_url, content_text) VALUES (?, ?, ?, ?, ?, ?)',
                [$userId, $type, $title, $caption, $fileUrl, $content]
            );
            $id = id_terakhir();
            foreach ($themeIds as $themeId) {
                tulis('INSERT INTO work_themes (work_id, theme_id) VALUES (?, ?)', [$id, (int) $themeId]);
            }
            $db->commit();
            return $id;
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    public static function updateCaption(int $id, ?string $caption): void
    {
        tulis('UPDATE works SET caption = ? WHERE id = ?', [$caption, $id]);
    }

    /** Hapus karya. Komentar, reaksi, dan tema yang menempel ikut terhapus (ON DELETE CASCADE). */
    public static function delete(int $id): void
    {
        tulis('DELETE FROM works WHERE id = ?', [$id]);
    }

    /** Path semua gambar milik satu user (untuk dihapus filenya saat akun dihapus). */
    public static function filesByUser(int $userId): array
    {
        return array_column(ambil_semua("SELECT file_url FROM works WHERE user_id = ? AND file_url IS NOT NULL", [$userId]), 'file_url');
    }

    /* ---------- Panel admin (termasuk karya user ter-ban) ---------- */

    public static function adminSearch(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $sql    = self::SELECT . self::where($filters, $params, false) . ' ORDER BY w.created_at DESC, w.id DESC LIMIT ? OFFSET ?';
        array_push($params, $limit, $offset);
        return ambil_semua($sql, $params);
    }

    public static function adminCount(array $filters): int
    {
        $params = [];
        $sql    = 'SELECT COUNT(*) FROM works w JOIN users u ON u.id = w.user_id' . self::where($filters, $params, false);
        return (int) ambil_nilai($sql, $params);
    }

    /** Jumlah karya per jenis, dipakai di dashboard admin. */
    public static function countByType(): array
    {
        $hasil = array_fill_keys(array_keys(self::TYPES), 0);
        foreach (ambil_semua('SELECT type, COUNT(*) AS n FROM works GROUP BY type') as $baris) {
            $hasil[$baris['type']] = (int) $baris['n'];
        }
        return $hasil;
    }
}