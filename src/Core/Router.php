<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /**
     * @var array<int, array<string, string|callable>>
     */
    private array $routes = [];

    public function __construct(private readonly View $view)
    {
    }

    public function addRoute(string $method, string $pattern, callable $handler): void
    {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $this->normalize($pattern),
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $path = $this->normalize($path);
        $method = strtoupper($method);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->match($route['pattern'], $path);

            if ($params === null) {
                continue;
            }

            ($route['handler'])(...array_values($params));

            return;
        }

        $this->notFound();
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->view->render('error/404', ['pageTitle' => '404 — Page Not Found']);
    }

    /**
     * @return array<string, string>|null Extracted params, or null when the path does not match.
     */
    private function match(string $pattern, string $path): ?array
    {
        $patternSegments = $this->segments($pattern);
        $pathSegments = $this->segments($path);

        if (count($patternSegments) !== count($pathSegments)) {
            return null;
        }

        $params = [];

        foreach ($patternSegments as $index => $segment) {
            $value = $pathSegments[$index];

            if (str_starts_with($segment, '{') && str_ends_with($segment, '}')) {
                $params[trim($segment, '{}')] = $value;

                continue;
            }

            if ($segment !== $value) {
                return null;
            }
        }

        return $params;
    }

    /**
     * @return string[]
     */
    private function segments(string $path): array
    {
        $trimmed = trim($path, '/');

        return $trimmed === '' ? [] : explode('/', $trimmed);
    }

    private function normalize(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
