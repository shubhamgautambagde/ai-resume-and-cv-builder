<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{0:string,1:string,2:array{class-string,string},3:array<string,mixed>}> */
    private array $routes;

    /** @param array<int, mixed> $routes */
    public function __construct(array $routes)
    {
        $this->routes = $routes;
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            [$method, $pattern, $handler, $opts] = $route + [null, null, null, []];
            if ($method !== $request->method) {
                continue;
            }

            $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?<$1>[^/]+)', $pattern);
            if (!is_string($regex) || !preg_match('#^' . $regex . '$#', $request->path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            $this->applyMiddleware($opts, $request);

            [$class, $action] = $handler;
            $controller = new $class();
            return $controller->$action($request, $params);
        }

        throw new NotFoundException();
    }

    /** @param array<string, mixed> $opts */
    private function applyMiddleware(array $opts, Request $request): void
    {
        if (!empty($opts['auth']) && Auth::guest()) {
            if ($request->wantsJson()) {
                throw new HttpException(401, 'Authentication required');
            }
            Flash::set('warning', 'Please sign in to continue.');
            throw new RedirectException(url('/login'));
        }

        if (!empty($opts['guest']) && Auth::check()) {
            throw new RedirectException(url('/dashboard'));
        }

        if (!empty($opts['perm']) && !Auth::can((string)$opts['perm'])) {
            throw new ForbiddenException();
        }
    }
}
