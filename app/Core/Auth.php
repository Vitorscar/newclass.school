<?php
declare(strict_types=1);
namespace App\Core;

final class Auth {
    private const MAX_FAILS = 5;        // por janela
    private const WINDOW_MIN = 15;
    private static ?string $dummy = null;

    public static function login(string $code, string $ident, string $pass): ?array {
        $ip = Security::ipBin();
        $idx = Security::blindIndex($ident);
        self::throttle($ip, $idx);

        $inst = Db::one("SELECT id, name FROM institutions WHERE code = ? AND status = 'active'", [strtoupper(trim($code))]);
        $row  = Db::one("SELECT id, password_hash, display_name FROM identities WHERE ident_idx = ? AND status = 'active'", [$idx]);

        // verifica sempre uma senha, mesmo sem usuário, para igualar o tempo de resposta
        $hash = $row['password_hash'] ?? (self::$dummy ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_ARGON2ID));
        $passOk = password_verify($pass, $hash);

        $mem = ($inst && $row) ? Db::one(
            "SELECT role FROM memberships WHERE identity_id = ? AND institution_id = ? AND status = 'active'",
            [$row['id'], $inst['id']]) : null;

        if (!($inst && $row && $passOk && $mem)) {
            Db::run('INSERT INTO login_attempts (ip, ident_idx) VALUES (?, ?)', [$ip, $idx]);
            self::audit('login_fail', $inst['id'] ?? null, $row['id'] ?? null);
            return null;                                   // mesma resposta para qualquer causa
        }
        if (password_needs_rehash($row['password_hash'], PASSWORD_ARGON2ID)) {
            Db::run('UPDATE identities SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_ARGON2ID), $row['id']]);
        }
        session_regenerate_id(true);                       // evita session fixation
        $_SESSION['u'] = ['id' => (int)$row['id'], 'name' => $row['display_name'],
                          'inst' => (int)$inst['id'], 'inst_name' => $inst['name'], 'role' => $mem['role']];
        unset($_SESSION['csrf']);
        self::audit('login_ok', (int)$inst['id'], (int)$row['id']);
        return $_SESSION['u'];
    }

    private static function throttle(string $ip, string $idx): void {
        $r = Db::one("SELECT SUM(ip = ?) AS a, SUM(ident_idx = ?) AS b FROM login_attempts
                      WHERE created_at > NOW() - INTERVAL " . self::WINDOW_MIN . " MINUTE", [$ip, $idx]);
        if ((int)$r['a'] >= self::MAX_FAILS * 4 || (int)$r['b'] >= self::MAX_FAILS) {
            Response::json(['error' => 'Muitas tentativas. Aguarde alguns minutos.'], 429);
        }
    }

    public static function user(): ?array { return $_SESSION['u'] ?? null; }

    /** Exige sessão e um dos perfis. O tenant (instituição) vem SEMPRE da sessão. */
    public static function require(array $roles = []): array {
        $u = self::user();
        if (!$u) Response::json(['error' => 'Não autenticado.'], 401);
        if ($roles && !in_array($u['role'], $roles, true)) {
            self::audit('forbidden', $u['inst'], $u['id']);
            Response::json(['error' => 'Sem permissão.'], 403);
        }
        return $u;
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'],
                      'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
        }
        session_destroy();
    }

    public static function audit(string $action, ?int $inst, ?int $identity, array $meta = []): void {
        Db::run('INSERT INTO audit_log (institution_id, identity_id, action, ip, meta) VALUES (?, ?, ?, ?, ?)',
                [$inst, $identity, $action, Security::ipBin(), $meta ? json_encode($meta) : null]);
    }
}
