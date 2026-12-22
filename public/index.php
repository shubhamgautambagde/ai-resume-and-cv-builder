<?php
declare(strict_types=1);

/**
 * Front controller. Every non-static request on the public document root
 * passes through this file (see public/.htaccess). On the PHP built-in
 * development server, existing static files are served by returning false.
 */

define('APP_ROOT', dirname(__DIR__));

// Serve existing static assets directly (built-in server only; Apache uses
// public/.htaccess). Prevent path traversal before touching the filesystem.
$requestPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$normalized = preg_replace('#/+#', '/', $requestPath);
if ($normalized !== '/' && !str_contains($normalized, '..')) {
    $staticFile = __DIR__ . $normalized;
    if (is_file($staticFile)) {
        return false;
    }
}

require APP_ROOT . '/app/Core/Bootstrap.php';

(new \App\Core\Bootstrap())->run();
