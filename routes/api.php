<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ResourceController;

$router->add('POST', '/api/v1/auth/login', [AuthController::class, 'login']);
$router->add('GET', '/api/v1/auth/csrf', [AuthController::class, 'csrf']);
$router->add('POST', '/api/v1/auth/refresh', [AuthController::class, 'refresh']);
$router->add('POST', '/api/v1/auth/logout', [AuthController::class, 'logout']);
$router->add('GET', '/api/v1/auth/profile', [AuthController::class, 'profile']);

foreach ([
    'etablissements',
    'utilisateurs',
    'patients',
] as $resource) {
    $router->add('GET', "/api/v1/{$resource}", [ResourceController::class, 'index']);
    $router->add('GET', "/api/v1/{$resource}/{id}", [ResourceController::class, 'show']);
    $router->add('POST', "/api/v1/{$resource}", [ResourceController::class, 'create']);
    $router->add('PATCH', "/api/v1/{$resource}/{id}", [ResourceController::class, 'update']);
    $router->add('PUT', "/api/v1/{$resource}/{id}", [ResourceController::class, 'update']);
    $router->add('DELETE', "/api/v1/{$resource}/{id}", [ResourceController::class, 'delete']);
}
