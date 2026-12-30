<?php
/**
 * Axovate Technologies - Validation Helper
 * Input validation and sanitization
 */

declare(strict_types=1);

class Validator {
    private array $errors = [];
    private array $data;

    public function __construct(array $data) {
        $this->data = $data;
    }

    /**
     * Validate required field
     */
    public function required(string $field, string $label = 'Field'): self {
        if (!isset($this->data[$field]) || trim((string)$this->data[$field]) === '') {
            $this->errors[$field] = "$label is required.";
        }
        return $this;
    }

    /**
     * Validate email
     */
    public function email(string $field, string $label = 'Email'): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = "$label must be a valid email address.";
            }
        }
        return $this;
    }

    /**
     * Validate phone number (10 digits for India)
     */
    public function phone(string $field, string $label = 'Phone number'): self {
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            $phone = preg_replace('/[^0-9]/', '', $this->data[$field]);
            if (strlen($phone) !== 10) {
                $this->errors[$field] = "$label must be a valid 10-digit number.";
            }
        }
        return $this;
    }

    /**
     * Validate minimum length
     */
    public function minLength(string $field, int $min, string $label = 'Field'): self {
        if (isset($this->data[$field]) && strlen((string)$this->data[$field]) < $min) {
            $this->errors[$field] = "$label must be at least $min characters.";
        }
        return $this;
    }

    /**
     * Validate maximum length
     */
    public function maxLength(string $field, int $max, string $label = 'Field'): self {
        if (isset($this->data[$field]) && strlen((string)$this->data[$field]) > $max) {
            $this->errors[$field] = "$label must not exceed $max characters.";
        }
        return $this;
    }

    /**
     * Validate specific values (for select dropdowns)
     */
    public function in(string $field, array $allowed, string $label = 'Field'): self {
        if (isset($this->data[$field]) && !in_array($this->data[$field], $allowed, true)) {
            $this->errors[$field] = "$label has an invalid value.";
        }
        return $this;
    }

    /**
     * Sanitize string input
     */
    public static function sanitize(string $value): string {
        return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Get sanitized data
     */
    public function getSanitized(): array {
        $sanitized = [];
        foreach ($this->data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = self::sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Check if validation passed
     */
    public function passes(): bool {
        return empty($this->errors);
    }

    /**
     * Get validation errors
     */
    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Get first error message
     */
    public function getFirstError(): string {
        return !empty($this->errors) ? reset($this->errors) : '';
    }
}
