<?php

declare(strict_types=1);

/**
 * Base controller with shared view rendering.
 */
abstract class BaseController
{
    /**
     * Render a view with an optional layout.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        ob_start();
        view($view, $data);
        $content = ob_get_clean();

        if ($layout !== null) {
            view($layout, array_merge($data, ['content' => $content]));
            return;
        }

        echo $content;
    }

    /**
     * Return a JSON response and terminate.
     *
     * @param array<string, mixed> $data
     */
    protected function json(array $data, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
