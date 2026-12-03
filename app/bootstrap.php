<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));

spl_autoload_register(function (string $c): void {
    $f = __DIR__ . '/' . str_replace(['App\\', '\\'], ['', '/'], $c) . '.php';
    if (is_file($f)) require $f;
});

use App\Core\{Env, Security, Response};

Env::load(ROOT . '/.env');
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-error.log');

set_exception_handler(function (Throwable $e): void {
    error_log((string)$e);                       // detalhe só no log, nunca na resposta
    Response::json(['error' => 'Erro interno.'], 500);
});

Security::headers();
Security::startSession();
