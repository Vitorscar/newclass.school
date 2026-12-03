<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';   // código da aplicação fica FORA do DocumentRoot

use App\Core\Response;
use App\Controllers\{AuthController, ActivityController, IdController};

$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/', '/');
$key  = $_SERVER['REQUEST_METHOD'] . ' ' . $path;

$routes = [
    'GET /api/csrf'         => [AuthController::class, 'csrf'],
    'POST /api/auth/login'  => [AuthController::class, 'login'],
    'POST /api/auth/logout' => [AuthController::class, 'logout'],
    'GET /api/auth/me'      => [AuthController::class, 'me'],
    'GET /api/activities'   => [ActivityController::class, 'list'],
    'POST /api/activities'  => [ActivityController::class, 'create'],
    'POST /api/id/token'    => [IdController::class, 'token'],
    'POST /api/entry/scan'  => [IdController::class, 'scan'],
];

if (!isset($routes[$key])) Response::json(['error' => 'Não encontrado.'], 404);
[$class, $method] = $routes[$key];
$class::$method();
