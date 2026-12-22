<?php
declare(strict_types=1);

namespace App\Core;

final class ErrorRenderer
{
    public static function render(HttpException $e, Request $request): Response
    {
        $status = $e->statusCode;

        if ($request->wantsJson()) {
            return Response::json([
                'error'   => true,
                'message' => $e->getMessage() ?: self::defaultMessage($status),
                'errors'  => $e->context['errors'] ?? [],
            ], $status);
        }

        try {
            $body = View::render(self::templateFor($status), [
                'status'  => $status,
                'message' => $e->getMessage() ?: self::defaultMessage($status),
                'pageTitle' => self::titleFor($status),
            ], 'public');
        } catch (\Throwable) {
            $body = '<h1>' . $status . '</h1><p>' . e(self::defaultMessage($status)) . '</p>';
        }
        return Response::html($body, $status);
    }

    public static function log(\Throwable $e): void
    {
        $dir = APP_ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            date('c'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        @file_put_contents($dir . '/error.log', $line, FILE_APPEND | LOCK_EX);
    }

    private static function templateFor(int $status): string
    {
        return match ($status) {
            403 => 'errors/403',
            404 => 'errors/404',
            419 => 'errors/419',
            422 => 'errors/422',
            default => 'errors/500',
        };
    }

    private static function titleFor(int $status): string
    {
        return match ($status) {
            403 => 'Access denied',
            404 => 'Page not found',
            419 => 'Page expired',
            422 => 'Check your entries',
            default => 'Something went wrong',
        };
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            403 => 'You are not allowed to view this page.',
            404 => 'The page you requested does not exist.',
            419 => 'Your session expired. Please reload and try again.',
            422 => 'Some entries need correction.',
            default => 'The server could not complete your request.',
        };
    }
}
