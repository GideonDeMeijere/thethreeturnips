<?php
declare(strict_types=1);

namespace Kennel\Http;

final class Router
{
    /** @var array<int, array{string, string, callable}> */
    private array $routes = [];

    /** @param callable():Response $notFound */
    public function __construct(private $notFound)
    {
    }

    public function get(string $pattern, callable $h): void
    {
        $this->routes[] = ['GET', $this->compile($pattern), $h];
    }

    public function post(string $pattern, callable $h): void
    {
        $this->routes[] = ['POST', $this->compile($pattern), $h];
    }

    public function dispatch(string $method, string $path): Response
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        foreach ($this->routes as [$m, $regex, $h]) {
            if ($m === $method && preg_match($regex, $path, $match)) {
                $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
                return $h($params);
            }
        }
        return ($this->notFound)();
    }

    private function compile(string $pattern): string
    {
        $regex = preg_replace_callback('/\{([a-z]+)\}/', fn($m) => '(?P<' . $m[1] . '>' . ($m[1] === 'file' ? '[a-z0-9-]+\.jpg' : '[a-z0-9-]+') . ')', $pattern);
        return '#^' . $regex . '$#';
    }
}
