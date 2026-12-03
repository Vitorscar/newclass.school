<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Auth, Db, Response, Security};

/** Exemplo do padrão: autenticar -> autorizar por perfil -> filtrar por instituição da SESSÃO -> validar entrada. */
final class ActivityController {
    public static function list(): void {
        $u = Auth::require(['student', 'teacher', 'inst', 'family']);
        $rows = Db::all('SELECT id, title, description, points, due_at FROM activities
                         WHERE institution_id = ? ORDER BY due_at LIMIT 200', [$u['inst']]);
        Response::json(['items' => $rows]);
    }

    public static function create(): void {
        Security::checkCsrf();
        $u = Auth::require(['teacher']);
        $b = Response::body();
        $title = trim((string)($b['title'] ?? '')); $desc = trim((string)($b['description'] ?? ''));
        $pts = (int)($b['points'] ?? 10); $due = (string)($b['due'] ?? '');
        $d = \DateTime::createFromFormat('Y-m-d', $due);
        if ($title === '' || mb_strlen($title) > 160 || mb_strlen($desc) > 5000 || $pts < 1 || $pts > 100 || !$d || $d->format('Y-m-d') !== $due) {
            Response::json(['error' => 'Dados inválidos.'], 422);
        }
        Db::run('INSERT INTO activities (institution_id, title, description, points, due_at, created_by) VALUES (?,?,?,?,?,?)',
                [$u['inst'], $title, $desc, $pts, $due, $u['id']]);   // institution_id nunca vem do cliente
        Auth::audit('activity_create', $u['inst'], $u['id']);
        Response::json(['ok' => true], 201);
    }
}
