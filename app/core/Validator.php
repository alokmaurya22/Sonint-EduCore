<?php

namespace App\Core;

/**
 * Basic validation class
 * Provides input validation with common rules
 */
class Validator
{
    private $data;
    private $rules;
    private $errors = [];
    private $validated = [];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->validate();
    }

    /**
     * Perform validation
     */
    private function validate(): void
    {
        foreach ($this->rules as $field => $rules) {
            $value = $this->data[$field] ?? null;
            $fieldRules = is_string($rules) ? explode('|', $rules) : $rules;
            
            foreach ($fieldRules as $rule) {
                $this->validateField($field, $value, $rule);
            }
            
            if (!isset($this->errors[$field])) {
                $this->validated[$field] = $value;
            }
        }
    }

    /**
     * Validate a single field
     */
    private function validateField(string $field, $value, string $rule): void
    {
        [$ruleName, $parameters] = $this->parseRule($rule);
        
        switch ($ruleName) {
            case 'required':
                if (empty($value)) {
                    $this->addError($field, "The {$field} field is required.");
                }
                break;
                
            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "The {$field} must be a valid email address.");
                }
                break;
                
            case 'min':
                $min = (int) $parameters[0];
                if ($value && strlen($value) < $min) {
                    $this->addError($field, "The {$field} must be at least {$min} characters.");
                }
                break;
                
            case 'max':
                $max = (int) $parameters[0];
                if ($value && strlen($value) > $max) {
                    $this->addError($field, "The {$field} may not be greater than {$max} characters.");
                }
                break;
                
            case 'numeric':
                if ($value && !is_numeric($value)) {
                    $this->addError($field, "The {$field} must be a number.");
                }
                break;
                
            case 'integer':
                if ($value && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, "The {$field} must be an integer.");
                }
                break;
                
            case 'in':
                if ($value && !in_array($value, $parameters)) {
                    $this->addError($field, "The selected {$field} is invalid.");
                }
                break;
                
            case 'string':
                if ($value && !is_string($value)) {
                    $this->addError($field, "The {$field} must be a string.");
                }
                break;
                
            case 'boolean':
                if ($value !== null && !is_bool($value) && !in_array($value, [0, 1, '0', '1', 'true', 'false'])) {
                    $this->addError($field, "The {$field} must be a boolean.");
                }
                break;
                
            case 'same':
                $otherField = $parameters[0];
                $otherValue = $this->data[$otherField] ?? null;
                if ($value !== $otherValue) {
                    $this->addError($field, "The {$field} and {$otherField} must match.");
                }
                break;
                
            case 'unique':
                // This would require database checking - simplified for now
                // Format: unique:table,column,except_id
                if (count($parameters) >= 2) {
                    $table = $parameters[0];
                    $column = $parameters[1];
                    $exceptId = $parameters[2] ?? null;
                    
                    // For now, just validate format - actual DB check would go here
                    if ($value && $this->checkUnique($table, $column, $value, $exceptId)) {
                        $this->addError($field, "The {$field} has already been taken.");
                    }
                }
                break;
                
            case 'exists':
                // This would require database checking - simplified for now
                // Format: exists:table,column
                if (count($parameters) >= 2) {
                    $table = $parameters[0];
                    $column = $parameters[1];
                    
                    // For now, just validate format - actual DB check would go here
                    if ($value && !$this->checkExists($table, $column, $value)) {
                        $this->addError($field, "The selected {$field} is invalid.");
                    }
                }
                break;
        }
    }

    /**
     * Parse validation rule
     */
    private function parseRule(string $rule): array
    {
        if (strpos($rule, ':') !== false) {
            [$name, $params] = explode(':', $rule, 2);
            return [$name, explode(',', $params)];
        }
        
        return [$rule, []];
    }

    /**
     * Add validation error
     */
    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        
        $this->errors[$field][] = $message;
    }

    /**
     * Check if validation passes
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Check if validation fails
     */
    public function fails(): bool
    {
        return !$this->passes();
    }

    /**
     * Get validation errors
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Get validated data
     */
    public function validated(): array
    {
        return $this->validated;
    }
}    /**

     * Check if value is unique in database (placeholder)
     */
    private function checkUnique(string $table, string $column, $value, $exceptId = null): bool
    {
        // This is a placeholder - in a real implementation, you would:
        // 1. Get database connection
        // 2. Query the table to check if value exists
        // 3. Exclude the current record if exceptId is provided
        // For now, return false (not duplicate)
        return false;
    }

    /**
     * Check if value exists in database (placeholder)
     */
    private function checkExists(string $table, string $column, $value): bool
    {
        // This is a placeholder - in a real implementation, you would:
        // 1. Get database connection
        // 2. Query the table to check if value exists
        // For now, return true (exists)
        return true;
    }

    /**
     * Static validation method
     */
    public static function validate(array $data, array $rules): array
    {
        $validator = new self($data, $rules);
        
        if ($validator->fails()) {
            return $validator->errors();
        }
        
        return [];
    }
}