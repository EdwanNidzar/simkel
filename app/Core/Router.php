<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\App;
use RuntimeException;

class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: callable|array, middlewares: array}> */
    private array $routes = [];

    /** @var callable|null */
    private $notFoundHandler = null;

    /**
     * Daftarkan route HTTP GET.
     */
    public function get(string $path, callable|array $handler, array $middlewares = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middlewares);
    }

    /**
     * Daftarkan route HTTP POST.
     */
    public function post(string $path, callable|array $handler, array $middlewares = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middlewares);
    }

    /**
     * Daftarkan route untuk HTTP method tertentu (mendukung parameter dinamis {param}).
     */
    public function addRoute(string $method, string $path, callable|array $handler, array $middlewares = []): self
    {
        $normalizedPath = $this->normalizeRoutePattern($path);
        $regex = $this->compilePattern($normalizedPath);

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalizedPath,
            'regex' => $regex,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];

        return $this;
    }

    /**
     * Daftarkan handler khusus saat route tidak ditemukan (404).
     */
    public function setNotFoundHandler(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    /**
     * Mencocokkan method dan URI terhadap daftar route terdaftar.
     *
     * @return array{handler: callable|array, middlewares: array, params: array<string, string>, pattern: string}|null
     */
    public function match(string $method, string $uri): ?array
    {
        $httpMethod = strtoupper($method);
        if ($httpMethod === 'HEAD') {
            $httpMethod = 'GET';
        }

        $path = $this->normalizePath($uri);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $httpMethod) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = rawurldecode($value);
                    }
                }

                return [
                    'handler' => $route['handler'],
                    'middlewares' => $route['middlewares'],
                    'params' => $params,
                    'pattern' => $route['pattern'],
                ];
            }
        }

        return null;
    }

    /**
     * Menjalankan proses routing untuk request saat ini.
     */
    public function dispatch(?string $method = null, ?string $uri = null): void
    {
        $requestMethod = $method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $requestUri = $uri ?? ($_SERVER['REQUEST_URI'] ?? '/');

        $matched = $this->match($requestMethod, $requestUri);

        if ($matched === null) {
            $this->handleNotFound($requestUri);
            return;
        }

        foreach ($matched['middlewares'] as $middleware) {
            if (!is_callable($middleware)) {
                throw new RuntimeException('Middleware route harus bersifat callable.');
            }

            $result = $middleware($matched['params']);
            if ($result === false) {
                return;
            }
        }

        $this->invokeHandler($matched['handler'], $matched['params']);
    }

    /**
     * Normalisasi URI request (hapus query string, basePath, dan /index.php).
     */
    public function normalizePath(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $basePath = App::basePath();
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $afterBase = substr($path, strlen($basePath));
            if ($afterBase === '' || str_starts_with($afterBase, '/')) {
                $path = $afterBase !== '' ? $afterBase : '/';
            }
        }

        if ($path === '/index.php') {
            $path = '/';
        } elseif (str_starts_with($path, '/index.php/')) {
            $path = substr($path, strlen('/index.php'));
        }

        $trimmed = trim($path, '/');

        return $trimmed === '' ? '/' : '/' . $trimmed;
    }

    private function normalizeRoutePattern(string $pattern): string
    {
        $trimmed = trim($pattern, '/');

        return $trimmed === '' ? '/' : '/' . $trimmed;
    }

    private function compilePattern(string $pattern): string
    {
        if ($pattern === '/') {
            return '#^/$#';
        }

        $segments = explode('/', ltrim($pattern, '/'));
        $regexParts = [];

        foreach ($segments as $segment) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $m) === 1) {
                $regexParts[] = '(?P<' . $m[1] . '>[^/]+)';
            } else {
                $regexParts[] = preg_quote($segment, '#');
            }
        }

        return '#^/' . implode('/', $regexParts) . '$#';
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<string, string> $params
     */
    private function invokeHandler(callable|array $handler, array $params): void
    {
        $args = array_values($params);

        if (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
            [$controllerClass, $action] = $handler;

            if (!class_exists($controllerClass)) {
                throw new RuntimeException("Controller {$controllerClass} tidak ditemukan.");
            }

            $controller = new $controllerClass();
            if (!method_exists($controller, $action)) {
                throw new RuntimeException("Method {$action} tidak ditemukan pada {$controllerClass}.");
            }

            $controller->$action(...$args);
            return;
        }

        if (is_callable($handler)) {
            $handler(...$args);
            return;
        }

        throw new RuntimeException('Handler route tidak valid.');
    }

    private function handleNotFound(string $requestUri): void
    {
        if (!headers_sent()) {
            http_response_code(404);
        }

        if ($this->notFoundHandler !== null) {
            ($this->notFoundHandler)($requestUri);
            return;
        }

        $errorView = dirname(__DIR__) . '/Views/errors/404.php';
        if (is_file($errorView)) {
            $pageTitle = '404 - Halaman Tidak Ditemukan';
            $requestedPath = $this->normalizePath($requestUri);
            $authUser = AuthMiddleware::user();
            require $errorView;
            return;
        }

        echo '404 - Halaman Tidak Ditemukan';
    }
}
