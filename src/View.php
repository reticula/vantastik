<?php

final class View
{
    private static string $viewsPath = __DIR__ . '/../views/';

    /**
     * Rend une vue enveloppée dans le layout principal (sauf si layout=false).
     */
    public static function render(string $view, array $data = []): void
    {
        $layout = $data['layout'] ?? true;

        extract($data, EXTR_SKIP);

        ob_start();
        require self::$viewsPath . $view . '.php';
        $content = ob_get_clean();

        if ($layout === false) {
            echo rewrite_base_path($content);
            return;
        }

        $layoutFile = is_string($layout) ? $layout : 'layout';
        ob_start();
        require self::$viewsPath . $layoutFile . '.php';
        echo rewrite_base_path(ob_get_clean());
    }

    public static function partial(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require self::$viewsPath . $view . '.php';
    }
}
