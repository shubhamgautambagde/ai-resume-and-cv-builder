<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $data['_template'] = $template;
        extract($data, EXTR_SKIP);

        $viewFile = APP_ROOT . '/app/Views/' . $template . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: $template");
        }

        ob_start();
        include $viewFile;
        $content = (string)ob_get_clean();

        $layout ??= 'public';
        $layoutFile = APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            return $content;
        }

        ob_start();
        include $layoutFile;
        return (string)ob_get_clean();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function make(string $template, array $data = [], ?string $layout = null): Response
    {
        return Response::html(self::render($template, $data, $layout));
    }
}
