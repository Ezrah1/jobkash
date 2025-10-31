<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Validation Exception
 * 
 * Represents a validation error with field-specific errors.
 */
class ValidationException extends \Exception
{
    private array $errors;

    public function __construct(string $message = 'Validation failed', array $errors = [], \Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->errors = $errors;
    }

    /**
     * Get validation errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
