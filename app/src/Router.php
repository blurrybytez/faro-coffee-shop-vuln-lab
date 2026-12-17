<?php
declare(strict_types=1);

namespace Faro;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, handler:array}> */
    private array $routes = [];

    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, array $handler): void
    {
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m): string {
            return '(?P<' . $m[1] . '>[^/]+)';
        }, $pattern);
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = rawurldecode($value);
                    }
                }
                [$class, $action] = $route['handler'];
                $controller = new $class();
                $controller->{$action}($params);
                return;
            }
        }

        http_response_code(404);
        view('errors/error', [
            'title' => 'Page not found',
            'heading' => "We couldn't find this page",
            'message' => 'The link may be broken or the page may no longer exist.',
            'linkHref' => '/',
            'linkText' => 'Back to home',
        ]);
    }
}
