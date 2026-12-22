<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $valid = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     */
    public static function make(array $data, array $rules): self
    {
        $v = new self();
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            foreach (explode('|', $ruleString) as $rule) {
                $parts = explode(':', $rule, 2);
                $name = $parts[0];
                $arg = $parts[1] ?? null;
                $v->check($field, $value, $name, $arg, $data);
            }
            if (!isset($v->errors[$field]) && array_key_exists($field, $data)) {
                $v->valid[$field] = $data[$field];
            }
        }
        return $v;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function check(string $field, mixed $value, string $rule, ?string $arg, array $data): void
    {
        $isEmpty = $value === null || $value === '' || (is_array($value) && count($value) === 0);

        switch ($rule) {
            case 'required':
                if ($isEmpty) {
                    $this->errors[$field] = 'This field is required.';
                }
                break;
            case 'email':
                if (! $isEmpty && !filter_var((string)$value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field] = 'Enter a valid email address.';
                }
                break;
            case 'min':
                if (! $isEmpty && mb_strlen((string)$value) < (int)$arg) {
                    $this->errors[$field] = "Must be at least {$arg} characters.";
                }
                break;
            case 'max':
                if (! $isEmpty && mb_strlen((string)$value) > (int)$arg) {
                    $this->errors[$field] = "Must be at most {$arg} characters.";
                }
                break;
            case 'numeric':
                if (! $isEmpty && !is_numeric($value)) {
                    $this->errors[$field] = 'Must be a number.';
                }
                break;
            case 'in':
                $allowed = $arg !== null ? explode(',', $arg) : [];
                if (! $isEmpty && !in_array((string)$value, $allowed, true)) {
                    $this->errors[$field] = 'Invalid selection.';
                }
                break;
            case 'date':
                if (! $isEmpty) {
                    $d = \DateTime::createFromFormat('Y-m-d', (string)$value);
                    if (!$d || $d->format('Y-m-d') !== (string)$value) {
                        $this->errors[$field] = 'Use the YYYY-MM-DD date format.';
                    }
                }
                break;
            case 'boolean':
                if (! $isEmpty && !in_array($value, [true, false, '1', '0', 1, 0, 'on', 'off'], true)) {
                    $this->errors[$field] = 'Invalid toggle value.';
                }
                break;
            case 'url':
                if (! $isEmpty && !filter_var((string)$value, FILTER_VALIDATE_URL)) {
                    $this->errors[$field] = 'Enter a valid URL (https://…).';
                }
                break;
            case 'strong':
                if (! $isEmpty) {
                    $pw = (string)$value;
                    if (mb_strlen($pw) < (int)($arg ?: 10)
                        || !preg_match('/[A-Z]/', $pw)
                        || !preg_match('/[a-z]/', $pw)
                        || !preg_match('/[0-9]/', $pw)) {
                        $this->errors[$field] = 'Use at least ' . (int)($arg ?: 10) . ' characters with upper, lower case and a digit.';
                    }
                }
                break;
            case 'same':
                if (($data[$arg] ?? null) !== $value) {
                    $this->errors[$field] = 'The confirmation does not match.';
                }
                break;
        }
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string, mixed> */
    public function validated(): array
    {
        return $this->valid;
    }
}
