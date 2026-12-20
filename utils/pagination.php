<?php
// Tautan halaman 1 2 3 ... yang membawa filter (parameter lain di URL).

function pagination_html(int $total, int $perPage, int $page, string $path, array $query = []): string
{
    $pages = (int) ceil($total / $perPage);
    if ($pages <= 1) {
        return '';
    }

    $link = function (int $p, string $label, string $class = '') use ($path, $query): string {
        $href = url($path) . '?' . http_build_query(array_merge($query, ['page' => $p]));
        return '<li class="' . $class . '"><a href="' . e($href) . '">' . $label . '</a></li>';
    };

    $items = [];
    if ($page > 1) {
        $items[] = $link($page - 1, 'Sebelumnya');
    }
    $last = 0;
    for ($p = 1; $p <= $pages; $p++) {
        if ($p === 1 || $p === $pages || abs($p - $page) <= 2) {
            if ($last && $p - $last > 1) {
                $items[] = '<li class="gap" aria-hidden="true">…</li>';
            }
            $items[] = $p === $page
                ? '<li class="active"><a href="' . e(url($path) . '?' . http_build_query(array_merge($query, ['page' => $p]))) . '" aria-current="page">' . $p . '</a></li>'
                : $link($p, (string) $p);
            $last = $p;
        }
    }
    if ($page < $pages) {
        $items[] = $link($page + 1, 'Berikutnya');
    }

    return '<nav class="pagination" aria-label="Halaman"><ul>' . implode('', $items) . '</ul></nav>';
}
