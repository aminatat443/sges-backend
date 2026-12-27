<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

return [
    'jwt_secret' => $_ENV['JWT_SECRET'] ?? '',
    'jwt_ttl' => (int) ($_ENV['JWT_TTL'] ?? 1800),
    'jwt_refresh_ttl' => (int) ($_ENV['JWT_REFRESH_TTL'] ?? 1209600),
    'encryption_key' => $_ENV['APP_ENCRYPTION_KEY'] ?? '',
];
