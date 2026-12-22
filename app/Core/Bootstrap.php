<?php
declare(strict_types=1);

namespace App\Core;

final class Bootstrap
{
    public static function registerAutoloader(): void
    {
        spl_autoload_register(function (string $class): void {
            if (strncmp($class, 'App\\', 4) !== 0) {
                return;
            }
            $relative = substr($class, 4);
            $file = APP_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require $file;
            }
        });
    }

    public static function boot(): void
    {
        self::registerAutoloader();
        require APP_ROOT . '/app/Core/helpers.php';
        // Multiple exception classes live in one file; load explicitly.
        require APP_ROOT . '/app/Core/Exceptions.php';

        date_default_timezone_set((string)Config::get('app.timezone', 'UTC'));
        error_reporting(E_ALL);
        $debug = (bool)Config::get('app.debug', false);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');

        Database::init((array)Config::get('db', []));
    }

    public function run(): void
    {
        self::boot();
        Session::start((array)Config::get('session', []));
        SecurityHeaders::send();

        $request = Request::capture();

        try {
            Csrf::verify($request);
            $router = new Router(require APP_ROOT . '/routes/web.php');
            $response = $router->dispatch($request);
        } catch (RedirectException $e) {
            $response = Response::redirect($e->url, $e->statusCode);
        } catch (HttpException $e) {
            $response = ErrorRenderer::render($e, $request);
        } catch (\Throwable $e) {
            ErrorRenderer::log($e);
            $response = ErrorRenderer::render(new HttpException(500, 'Unexpected server error.'), $request);
        }

        $response->send();
    }
}
