<?php

declare(strict_types=1);

namespace App\Services;

final class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable|array $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function patch(string $path, callable|array $handler): void
    {
        $this->add('PATCH', $path, $handler);
    }

    public function delete(string $path, callable|array $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    private function add(string $method, string $path, callable|array $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $this->toRegex($path),
            'handler' => $handler,
        ];
    }

    private function toRegex(string $path): string
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $path);

        return '#^' . $pattern . '$#';
    }

    public function dispatch(string $method, string $uri): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches) === 1) {
                $params = array_filter($matches, static fn ($key) => is_string($key), ARRAY_FILTER_USE_KEY);
                $params = array_map(
                    static fn ($value) => ctype_digit($value) ? (int) $value : $value,
                    $params
                );
                $this->invoke($route['handler'], $params);

                return;
            }
        }

        http_response_code(404);
        View::render('errors/404');
    }

    private function invoke(callable|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$controllerClass, $action] = $handler;
            (new $controllerClass())->$action(...$params);

            return;
        }

        $handler(...$params);
    }
}
