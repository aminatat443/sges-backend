<?php

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);
set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        '[SGES API] %s: %s in %s:%d',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }

    echo json_encode([
        'success' => false,
        'message' => 'Une erreur interne est survenue. Veuillez reessayer plus tard.',
        'data' => null,
        'errors' => null,
    ], JSON_UNESCAPED_UNICODE);
});

require dirname(__DIR__) . '/config/bootstrap.php';

if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

$requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#^/frontend(?:/|$)#i', $requestedPath) === 1) {
    require __DIR__ . '/legacy-portal.php';

    exit;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $relative = preg_replace_callback('#^([^/]+)/#', static fn(array $match): string =>
        strtolower($match[1]) . '/', $relative);
    $file = dirname(__DIR__) . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
}, true, true);

require_once dirname(__DIR__) . '/app/services/Router.php';
require_once dirname(__DIR__) . '/app/services/JsonResponse.php';
require_once dirname(__DIR__) . '/app/services/Database.php';
require_once dirname(__DIR__) . '/app/services/JwtService.php';
require_once dirname(__DIR__) . '/app/middlewares/CorsMiddleware.php';
require_once dirname(__DIR__) . '/app/middlewares/CsrfMiddleware.php';
require_once dirname(__DIR__) . '/app/middlewares/JwtAuthMiddleware.php';
require_once dirname(__DIR__) . '/app/controllers/AuthController.php';
require_once dirname(__DIR__) . '/app/controllers/ResourceController.php';

use App\Middlewares\CorsMiddleware;
use App\Middlewares\CsrfMiddleware;
use App\Services\Router;

CorsMiddleware::handle();
if (!CsrfMiddleware::handleMutatingRequest()) {
    exit;
}
$router = new Router();
require dirname(__DIR__) . '/routes/api.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$scriptDirectory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($scriptDirectory !== '' && ($uri === $scriptDirectory || str_starts_with($uri, $scriptDirectory . '/'))) {
    $uri = substr($uri, strlen($scriptDirectory)) ?: '/';
}
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);
