<?php
declare(strict_types=1);
namespace App\Core;

final class Security {
    public static function headers(): void {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
    }

    public static function startSession(): void {
        $secure = Env::get('APP_ENV') !== 'local';
        session_name(Env::get('SESSION_NAME', 'nc_sid'));
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure,
                                   'httponly' => true, 'samesite' => 'Strict']);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_save_path(ROOT . '/storage/sessions');
        session_start();
        $idle = (int)Env::get('SESSION_IDLE_SECONDS', '1800');
        if (isset($_SESSION['last']) && time() - $_SESSION['last'] > $idle) {
            session_unset(); session_destroy(); session_start();
        }
        $_SESSION['last'] = time();
    }

    public static function ip(): string {              // confie só em REMOTE_ADDR (proxy: configure mod_remoteip)
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return inet_pton($ip) !== false ? $ip : '0.0.0.0';
    }
    public static function ipBin(): string { return inet_pton(self::ip()); }

    /** Índice cego: permite buscar pelo identificador sem guardá-lo em texto puro. */
    public static function blindIndex(string $ident): string {
        $norm = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $ident));
        return hash_hmac('sha256', $norm, self::key());
    }
    public static function sign(string $data): string { return hash_hmac('sha256', $data, self::key()); }
    private static function key(): string {
        $k = Env::get('APP_KEY');
        if (!$k || strlen($k) < 32) throw new \RuntimeException('APP_KEY ausente.');
        return hex2bin($k) ?: $k;
    }

    public static function csrfToken(): string {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
    /** Chamado em toda rota que altera estado. */
    public static function checkCsrf(): void {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $ok = isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) $ok = false;
        if (!$ok) Response::json(['error' => 'Requisição inválida.'], 403);
    }

    public static function b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
    public static function unb64(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/')); }
}
