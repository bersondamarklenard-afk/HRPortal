<?php

declare(strict_types=1);

/**
 * Simple HTTP router with middleware support.
 */
class Router
{
    /** @var list<array{method: string, pattern: string, handler: callable|array, middleware: list<string>}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler, array $middleware = []): self
    {
        return $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, callable|array $handler, array $middleware = []): self
    {
        return $this->add('POST', $pattern, $handler, $middleware);
    }

    private function add(string $method, string $pattern, callable|array $handler, array $middleware): self
    {
        $this->routes[] = [
            'method'     => $method,
            'pattern'    => trim($pattern, '/'),
            'handler'    => $handler,
            'middleware' => $middleware,
        ];

        return $this;
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = trim(parse_url($uri, PHP_URL_PATH) ?? '', '/');
        $uri = $this->stripBasePath($uri);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->match($route['pattern'], $uri);

            if ($params === null) {
                continue;
            }

            foreach ($route['middleware'] as $middleware) {
                $this->runMiddleware($middleware);
            }

            $this->runHandler($route['handler'], $params);
            return;
        }

        http_response_code(404);
        view('errors/404', [
            'message'   => 'The page you requested could not be found.',
            'pageTitle' => 'Page Not Found',
        ]);
    }

    /**
     * @return array<string, string>|null
     */
    private function match(string $pattern, string $uri): ?array
    {
        if ($pattern === '' && $uri === '') {
            return [];
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (!preg_match($regex, $uri, $matches)) {
            return null;
        }

        $params = [];

        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }

        return $params;
    }

    private function stripBasePath(string $uri): string
{
    global $appConfig;

    $baseUrl = rtrim($appConfig['url'] ?? '', '/');

    $basePath = trim(parse_url($baseUrl, PHP_URL_PATH) ?? '', '/');

    if ($basePath !== '' && str_starts_with($uri, $basePath)) {
        $uri = substr($uri, strlen($basePath));
    }

    return trim($uri, '/');
}

    private function runMiddleware(string $middleware): void
    {
        match ($middleware) {
            'auth'     => AuthMiddleware::handle(),
            'guest'    => GuestMiddleware::handle(),
            'hr'       => RoleMiddleware::requireHr(),
            'employee' => RoleMiddleware::requireEmployee(),
            default    => throw new RuntimeException("Unknown middleware: {$middleware}"),
        };
    }

    /**
     * @param array<string, string> $params
     */
    private function runHandler(callable|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            $controller->{$method}(...array_values($params));
            return;
        }

        $handler(...array_values($params));
    }
}
