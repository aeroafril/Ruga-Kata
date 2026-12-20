<?php
function load_env(string $file): array
{
    if (!is_file($file)) {
        return [];
    }
    $out = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $out[$key] = $value;
    }
    return $out;
}

function config(string $key, ?string $default = null): ?string
{
    static $env = null;
    if ($env === null) {
        $env = load_env(ROOT . '/.env');
    }
    $fromSystem = getenv($key);
    if ($fromSystem !== false) {
        return $fromSystem;
    }
    return $env[$key] ?? $default;
}
