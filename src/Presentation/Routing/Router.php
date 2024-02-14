<?php

declare(strict_types=1);

namespace App\Presentation\Routing;

/**
 * Simple request router.
 *
 * Maps HTTP method + URI pattern to controller actions.
 */
final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    /**
     * Register a GET route.
     */
    public function get(string $pattern, callable $handler): void
    {
        $this->routes['GET'][$pattern] = $handler;
    }

    /**
     * Register a POST route.
     */
    public function post(string $pattern, callable $handler): void
    {
        $this->routes['POST'][$pattern] = $handler;
    }

    /**
     * Register a DELETE route.
     */
    public function delete(string $pattern, callable $handler): void
    {
        $this->routes['DELETE'][$pattern] = $handler;
    }

    /**
     * Dispatch the current request to the matching handler.
     */
    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);

        // Strip query string
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path)) {
            $this->sendNotFound();
            return;
        }

        // Normalize path
        $path = rtrim($path, '/') ?: '/';

        if (!isset($this->routes[$method])) {
            $this->sendNotFound();
            return;
        }

        foreach ($this->routes[$method] as $pattern => $handler) {
            // Convert route pattern to regex (/api/schools/{id} -> /api/schools/(\d+))
            $regex = preg_replace('/\{[a-zA-Z_]+\}/', '(\d+)', $pattern);
            $regex = '#^' . $regex . '$#';

            if (preg_match($regex, $path, $matches)) {
                array_shift($matches); // Remove full match
                $params = array_map('intval', $matches);
                $handler(...$params);
                return;
            }
        }

        $this->sendNotFound();
    }

    private function sendNotFound(): void
    {
        http_response_code(404);
        echo json_encode([
            'error' => [
                'code' => 'NOT_FOUND',
                'message' => 'The requested endpoint does not exist.',
            ],
        ]);
    }
}
