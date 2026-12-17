<?php
declare(strict_types=1);

namespace Faro\Support;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'public'): void
    {
        $templateFile = BASE_PATH . '/views/' . $template . '.php';
        if (!is_file($templateFile)) {
            throw new \RuntimeException("View not found: {$template}");
        }

        $render = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            require $__file;
            return (string) ob_get_clean();
        };

        $content = $render($templateFile, $data);
        $data['content'] = $content;
        $data['flashes'] = take_flashes();

        $layoutFile = BASE_PATH . '/views/layouts/' . $layout . '.php';
        echo $render($layoutFile, $data);
    }
}
