<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth, Response, Security};

final class AuthController {
    public static function csrf(): void { Response::json(['csrf' => Security::csrfToken()]); }

    public static function login(): void {
        Security::checkCsrf();
        $b = Response::body();
        $code = (string)($b['code'] ?? ''); $ident = (string)($b['identifier'] ?? ''); $pass = (string)($b['password'] ?? '');
        if ($code === '' || $ident === '' || $pass === '' || strlen($code) > 40 || strlen($ident) > 40 || strlen($pass) > 200) {
            Response::json(['error' => 'Preencha todos os campos.'], 422);
        }
        $u = Auth::login($code, $ident, $pass);
        if (!$u) Response::json(['error' => 'Não foi possível entrar. Confira os dados informados e tente novamente.'], 401);
        // o front só recebe o necessário para escolher o ambiente; a autorização real fica no servidor
        Response::json(['role' => $u['role'], 'name' => $u['name'], 'institution' => $u['inst_name'], 'csrf' => Security::csrfToken()]);
    }

    public static function me(): void {
        $u = Auth::require();
        Response::json(['role' => $u['role'], 'name' => $u['name'], 'institution' => $u['inst_name']]);
    }

    public static function logout(): void { Security::checkCsrf(); Auth::logout(); Response::json(['ok' => true]); }
}
