<?php

namespace App\Core;

use Exception;

/**
 * Validation Exception
 * Thrown when input validation fails
 */
class ValidationException extends Exception
{
    private $errors;

    public function __construct(string $message = 'Validation failed', array $errors = [], int $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }

    /**
     * Get validation errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Check if has errors
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Get first error message
     */
    public function getFirstError(): string
    {
        if (empty($this->errors)) {
            return $this->getMessage();
        }

        $firstField = array_key_first($this->errors);
        $firstError = $this->errors[$firstField];

        if (is_array($firstError)) {
            return $firstError[0] ?? $this->getMessage();
        }

        return $firstError;
    }
}