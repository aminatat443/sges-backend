<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class View
{
    private const VIEWS_PATH = __DIR__ . '/../views/';

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $content = self::renderFile(self::resolve($view), $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        echo self::renderFile(self::resolve($layout), array_merge($data, ['content' => $content]));
    }

    private static function resolve(string $view): string
    {
        $file = self::VIEWS_PATH . $view . '.php';

        if (!is_file($file)) {
            throw new RuntimeException(sprintf('Vue introuvable : %s', $view));
        }

        return $file;
    }

    private static function renderFile(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
