<?php
declare(strict_types=1);

namespace App\Core;

class HttpException extends \RuntimeException
{
    /** @var array<string, mixed> */
    public array $context;

    /** @param array<string, mixed> $context */
    public function __construct(int $statusCode, string $message = '', array $context = [])
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->context = $context;
    }

    public int $statusCode;
}

class NotFoundException extends HttpException
{
    public function __construct(string $message = 'Page not found')
    {
        parent::__construct(404, $message);
    }
}

class ForbiddenException extends HttpException
{
    public function __construct(string $message = 'You are not allowed to perform this action')
    {
        parent::__construct(403, $message);
    }
}

class ValidationException extends HttpException
{
    /** @var array<string, string> */
    public array $errors;

    /** @param array<string, string> $errors */
    public function __construct(array $errors, string $message = 'Validation failed')
    {
        parent::__construct(422, $message);
        $this->errors = $errors;
    }
}

class RedirectException extends HttpException
{
    public function __construct(public string $url, int $status = 302)
    {
        parent::__construct($status);
        $this->url = $url;
    }
}

class CsrfException extends HttpException
{
    public function __construct()
    {
        parent::__construct(419, 'Security token expired. Please reload the page and try again.');
    }
}
