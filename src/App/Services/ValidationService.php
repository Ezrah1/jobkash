<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;

/**
 * Validation Service
 * 
 * Handles input validation with various rules and custom validators.
 */
class ValidationService
{
    private array $rules = [];
    private array $messages = [];
    private array $errors = [];

    /**
     * Validate data against rules
     */
    public function validate(array $data, array $rules): array
    {
        $this->rules = $rules;
        $this->errors = [];

        foreach ($rules as $field => $rule) {
            $this->validateField($field, $data[$field] ?? null, $rule);
        }

        if (!empty($this->errors)) {
            throw new ValidationException('Validation failed', $this->errors);
        }

        return $data;
    }

    /**
     * Validate a single field
     */
    private function validateField(string $field, $value, string $rules): void
    {
        $ruleList = explode('|', $rules);

        foreach ($ruleList as $rule) {
            $this->applyRule($field, $value, $rule);
        }
    }

    /**
     * Apply a validation rule
     */
    private function applyRule(string $field, $value, string $rule): void
    {
        $parts = explode(':', $rule);
        $ruleName = $parts[0];
        $parameters = isset($parts[1]) ? explode(',', $parts[1]) : [];

        switch ($ruleName) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->addError($field, 'The ' . $field . ' field is required.');
                }
                break;

            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, 'The ' . $field . ' field must be a valid email address.');
                }
                break;

            case 'min':
                $min = (int) $parameters[0];
                if (!empty($value) && strlen($value) < $min) {
                    $this->addError($field, "The {$field} field must be at least {$min} characters.");
                }
                break;

            case 'max':
                $max = (int) $parameters[0];
                if (!empty($value) && strlen($value) > $max) {
                    $this->addError($field, "The {$field} field must not exceed {$max} characters.");
                }
                break;

            case 'string':
                if (!empty($value) && !is_string($value)) {
                    $this->addError($field, 'The ' . $field . ' field must be a string.');
                }
                break;

            case 'integer':
                if (!empty($value) && !is_numeric($value)) {
                    $this->addError($field, 'The ' . $field . ' field must be an integer.');
                }
                break;

            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    $this->addError($field, 'The ' . $field . ' field must be numeric.');
                }
                break;

            case 'boolean':
                if (!empty($value) && !is_bool($value) && !in_array($value, ['0', '1', 'true', 'false'])) {
                    $this->addError($field, 'The ' . $field . ' field must be a boolean.');
                }
                break;

            case 'in':
                if (!empty($value) && !in_array($value, $parameters)) {
                    $this->addError($field, 'The selected ' . $field . ' is invalid.');
                }
                break;

            case 'not_in':
                if (!empty($value) && in_array($value, $parameters)) {
                    $this->addError($field, 'The selected ' . $field . ' is invalid.');
                }
                break;

            case 'regex':
                $pattern = $parameters[0];
                if (!empty($value) && !preg_match($pattern, $value)) {
                    $this->addError($field, 'The ' . $field . ' field format is invalid.');
                }
                break;

            case 'url':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, 'The ' . $field . ' field must be a valid URL.');
                }
                break;

            case 'date':
                if (!empty($value) && !strtotime($value)) {
                    $this->addError($field, 'The ' . $field . ' field must be a valid date.');
                }
                break;

            case 'after':
                $afterDate = $parameters[0];
                if (!empty($value) && strtotime($value) <= strtotime($afterDate)) {
                    $this->addError($field, 'The ' . $field . ' field must be a date after ' . $afterDate . '.');
                }
                break;

            case 'before':
                $beforeDate = $parameters[0];
                if (!empty($value) && strtotime($value) >= strtotime($beforeDate)) {
                    $this->addError($field, 'The ' . $field . ' field must be a date before ' . $beforeDate . '.');
                }
                break;

            case 'confirmed':
                $confirmField = $field . '_confirmation';
                if (!empty($value) && $value !== ($_POST[$confirmField] ?? null)) {
                    $this->addError($field, 'The ' . $field . ' confirmation does not match.');
                }
                break;

            case 'different':
                $differentField = $parameters[0];
                if (!empty($value) && $value === ($_POST[$differentField] ?? null)) {
                    $this->addError($field, 'The ' . $field . ' and ' . $differentField . ' must be different.');
                }
                break;

            case 'same':
                $sameField = $parameters[0];
                if (!empty($value) && $value !== ($_POST[$sameField] ?? null)) {
                    $this->addError($field, 'The ' . $field . ' and ' . $sameField . ' must match.');
                }
                break;

            case 'unique':
                // This would require database validation
                // For now, we'll skip this rule
                break;

            case 'exists':
                // This would require database validation
                // For now, we'll skip this rule
                break;
        }
    }

    /**
     * Add validation error
     */
    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    /**
     * Get validation errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Check if validation has errors
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Get first error for a field
     */
    public function getFirstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Get all errors for a field
     */
    public function getFieldErrors(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    /**
     * Clear validation errors
     */
    public function clearErrors(): void
    {
        $this->errors = [];
    }
}
