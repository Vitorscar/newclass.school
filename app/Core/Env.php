<?php
declare(strict_types=1);
namespace App\Core;

final class Env {
    private static array $v = [];
    public static function load(string $file): void {
        if (!is_file($file)) return;
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
            if ($l[0] === '#' || !str_contains($l, '=')) continue;
            [$k, $val] = explode('=', $l, 2);
            self::$v[trim($k)] = trim(preg_replace('/\s+#.*$/', '', $val), " \"'");
        }
    }
    public static function get(string $k, ?string $d = null): ?string { return self::$v[$k] ?? $d; }
}
