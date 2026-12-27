<?php

declare(strict_types=1);

use Dotenv\Dotenv;

if (!defined('SGES_ROOT')) {
    define('SGES_ROOT', dirname(__DIR__, 2));
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
