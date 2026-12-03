<?php
declare(strict_types=1);
namespace App\Core;

final class Response {
    public static function json(array $d, int $code = 200): never {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($d, JSON_UNESCAPED_UNICODE);
        exit;
    }
    public static function body(): array {
        $raw = file_get_contents('php://input', false, null, 0, 65536);   // limite 64 KB
        $j = json_decode($raw ?: '[]', true);
        return is_array($j) ? $j : [];
    }
}
