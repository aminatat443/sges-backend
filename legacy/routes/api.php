<?php

declare(strict_types=1);

use App\Controllers\Api\AuthController;

/** @var App\Services\Router $router */
$router->post('/api/v1/auth/login', [AuthController::class, 'login']);
$router->post('/api/v1/auth/logout', [AuthController::class, 'logout']);
$router->get('/api/v1/auth/profile', [AuthController::class, 'profile']);
