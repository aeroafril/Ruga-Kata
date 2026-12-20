<?php
// Query tabel themes.

class Theme
{
    /** Tema yang punya karya (yang terlihat publik), lengkap dengan jumlah karya dan sampul. */
    public static function withCounts(): array
    {
        return ambil_semua(
            "SELECT t.id, t.name, t.slug,
                (SELECT COUNT(*) FROM work_themes wt JOIN works w ON w.id = wt.work_id JOIN users u ON u.id = w.user_id
                  WHERE wt.theme_id = t.id AND u.banned_at IS NULL) AS work_count,
                (SELECT w.file_url FROM work_themes wt JOIN works w ON w.id = wt.work_id JOIN users u ON u.id = w.user_id
                  WHERE wt.theme_id = t.id AND w.type = 'gambar' AND u.banned_at IS NULL
                  ORDER BY w.created_at DESC, w.id DESC LIMIT 1) AS cover_url
             FROM themes t
             ORDER BY work_count DESC, t.name"
        );
    }

    /** Semua tema (untuk pilihan di form tambah karya). */
    public static function all(): array
    {
        return ambil_semua('SELECT id, name, slug FROM themes ORDER BY name');
    }

    /** Semua tema + jumlah karya (termasuk karya tersembunyi), untuk panel admin. */
    public static function adminList(): array
    {
        return ambil_semua(
            'SELECT t.id, t.name, t.slug, (SELECT COUNT(*) FROM work_themes wt WHERE wt.theme_id = t.id) AS work_count
             FROM themes t ORDER BY t.name'
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return ambil_satu('SELECT * FROM themes WHERE slug = ?', [$slug]);
    }

    public static function find(int $id): ?array
    {
        return ambil_satu('SELECT * FROM themes WHERE id = ?', [$id]);
    }

    /** Benar kalau SEMUA id ada di tabel themes. */
    public static function semuaAda(array $ids): bool
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return true;
        }
        $tanda = implode(',', array_fill(0, count($ids), '?'));
        return (int) ambil_nilai("SELECT COUNT(*) FROM themes WHERE id IN ($tanda)", $ids) === count($ids);
    }

    /** $kecuali = id tema yang sedang diubah namanya. */
    public static function dipakai(string $name, string $slug, int $kecuali = 0): bool
    {
        return (bool) ambil_nilai('SELECT 1 FROM themes WHERE (name = ? OR slug = ?) AND id <> ?', [$name, $slug, $kecuali]);
    }

    public static function create(string $name, string $slug): int
    {
        tulis('INSERT INTO themes (name, slug) VALUES (?, ?)', [$name, $slug]);
        return id_terakhir();
    }

    public static function rename(int $id, string $name, string $slug): void
    {
        tulis('UPDATE themes SET name = ?, slug = ? WHERE id = ?', [$name, $slug, $id]);
    }

    /** Hapus tema. Cuma melepas tema dari karya, karyanya tetap ada. */
    public static function delete(int $id): void
    {
        tulis('DELETE FROM themes WHERE id = ?', [$id]);
    }
}