<?php

declare(strict_types=1);

use App\Services\ErrorHandler;
use App\Services\Router;

ErrorHandler::register();

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#^(/frontend)/public(?=/|$)(.*)$#i', $requestPath, $ancienChemin) === 1) {
    $suffix = $ancienChemin[2] !== '' && strcasecmp($ancienChemin[2], '/index.php') !== 0
        ? $ancienChemin[2]
        : '/';
    $query = http_build_query($_GET);
    header('Location: ' . $ancienChemin[1] . $suffix . ($query !== '' ? '?' . $query : ''), true, 302);
    exit;
}

define('BASE_PATH', '/frontend');
$route = substr($requestPath, strlen(BASE_PATH)) ?: '/';
if ($route[0] !== '/') {
    $route = '/' . $route;
}

$router = new Router();
require SGES_ROOT . '/backend/legacy/routes/web.php';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $route);
