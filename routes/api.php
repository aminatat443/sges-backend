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
    $router->add('GET', "/api/v1/{$resource}", static function () use ($resource): void {
        (new ResourceController())->index($resource);
    });
    $router->add('GET', "/api/v1/{$resource}/{id}", static function (string $id) use ($resource): void {
        (new ResourceController())->show($resource, $id);
    });
    $router->add('POST', "/api/v1/{$resource}", static function () use ($resource): void {
        (new ResourceController())->create($resource);
    });
    $router->add('PATCH', "/api/v1/{$resource}/{id}", static function (string $id) use ($resource): void {
        (new ResourceController())->update($resource, $id);
    });
    $router->add('PUT', "/api/v1/{$resource}/{id}", static function (string $id) use ($resource): void {
        (new ResourceController())->update($resource, $id);
    });
    $router->add('DELETE', "/api/v1/{$resource}/{id}", static function (string $id) use ($resource): void {
        (new ResourceController())->delete($resource, $id);
    });
}
