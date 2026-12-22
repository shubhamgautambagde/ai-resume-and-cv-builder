<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query,
        public array $body,
        public array $headers,
        public ?array $json = null,
    ) {
    }

    public static function capture(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = rawurldecode($path);
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // Method override for browser forms (?_method=POST based tunnel) — only POST.
        if ($method === 'POST' && isset($_POST['_method']) && is_string($_POST['_method'])) {
            $upper = strtoupper($_POST['_method']);
            if (in_array($upper, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $upper;
            }
        }

        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $name = strtoupper(str_replace('_', '-', substr($k, 5)));
                $headers[$name] = (string)$v;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['CONTENT-TYPE'] = (string)$_SERVER['CONTENT_TYPE'];
        }

        $raw = file_get_contents('php://input');
        $json = null;
        $contentType = $headers['CONTENT-TYPE'] ?? '';
        if ($raw !== false && $raw !== '' && stripos($contentType, 'application/json') !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $json = $decoded;
            }
        }

        $body = $json ?? $_POST;

        return new self($method, $path, $_GET, $body, $headers, $json);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function isJson(): bool
    {
        return $this->json !== null
            || stripos($this->headers['ACCEPT'] ?? '', 'application/json') !== false
            || stripos($this->headers['CONTENT-TYPE'] ?? '', 'application/json') !== false;
    }

    public function wantsJson(): bool
    {
        return $this->isJson();
    }

    public function ip(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public function userAgent(): string
    {
        return substr((string)($this->headers['USER-AGENT'] ?? ''), 0, 255);
    }
}
