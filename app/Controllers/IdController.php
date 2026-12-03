<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth, Db, Response, Security};

/** NEWCLASS ID: QR com token curto (45 s), assinado (HMAC) e de uso único. */
final class IdController {
    public static function token(): void {
        Security::checkCsrf();
        $u = Auth::require(['student']);
        $jti = bin2hex(random_bytes(16)); $exp = time() + 45;
        Db::run('INSERT INTO entry_tokens (jti, identity_id, institution_id, expires_at) VALUES (?,?,?,FROM_UNIXTIME(?))',
                [$jti, $u['id'], $u['inst'], $exp]);
        $payload = Security::b64(json_encode(['j' => $jti, 'e' => $exp]));
        Response::json(['token' => $payload . '.' . Security::sign($payload), 'expires_in' => 45]);
    }

    /** Leitura na portaria: só perfil "inst" da MESMA instituição do token. */
    public static function scan(): void {
        Security::checkCsrf();
        $u = Auth::require(['inst']);
        $tok = (string)(Response::body()['token'] ?? '');
        [$p, $sig] = array_pad(explode('.', $tok, 2), 2, '');
        if ($p === '' || !hash_equals(Security::sign($p), $sig)) Response::json(['result' => 'Inválido'], 422);
        $d = json_decode(Security::unb64($p), true);
        if (!is_array($d) || ($d['e'] ?? 0) < time()) Response::json(['result' => 'Expirado'], 422);
        // marcação atômica: só o primeiro uso passa
        $n = Db::run('UPDATE entry_tokens SET used_at = NOW() WHERE jti = ? AND institution_id = ? AND used_at IS NULL', [$d['j'], $u['inst']]);
        if ($n !== 1) Response::json(['result' => 'Reutilizado ou de outra instituição'], 422);
        $who = Db::one('SELECT i.display_name FROM entry_tokens t JOIN identities i ON i.id = t.identity_id WHERE t.jti = ?', [$d['j']]);
        Auth::audit('entry_ok', $u['inst'], $u['id'], ['jti' => $d['j']]);
        Response::json(['result' => 'Válido', 'student' => $who['display_name'] ?? '']);
    }
}
