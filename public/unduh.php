<?php
require __DIR__ . '/../config/bootstrap.php';

$id = filter_var(get_str('id'), FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    abort(404, 'Karya tidak ditemukan.');
}

$user = current_user();
$work = Work::find($id, $user && ($user['role'] ?? '') === 'admin');

if ($work === null || $work['type'] !== 'gambar' || empty($work['file_url'])) {
    abort(404, 'Karya tidak ditemukan.');
}

$fileUrl = (string) $work['file_url'];

// Karya di cloud: sudah berupa URL lengkap
if (preg_match('#^https?://#i', $fileUrl)) {
    header('Location: ' . $fileUrl);
    exit;
}

// File lokal: harus berada di dalam public/uploads/karya
$baseDir = realpath(ROOT . '/public/uploads/karya');
$relPath = ltrim(preg_replace('#^(public/)?uploads/karya/#', '', str_replace('\\', '/', $fileUrl)), '/');
$fullPath = $baseDir ? realpath($baseDir . '/' . $relPath) : false;

if (!$baseDir || !$fullPath || strpos($fullPath, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($fullPath)) {
    abort(404, 'File tidak ditemukan.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = $finfo ? finfo_file($finfo, $fullPath) : 'application/octet-stream';
if ($finfo) {
    finfo_close($finfo);
}
if (strpos((string) $mime, 'image/') !== 0) {
    abort(404, 'File tidak ditemukan.');
}

$ext      = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'jpg';
$slug     = trim(preg_replace('/[^a-z0-9-]+/i', '-', strtolower((string) $work['title'])), '-') ?: 'karya';
$filename = $slug . '-' . $id . '.' . $ext;

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;