<?php
/**
 * Axovate Technologies - Response Helper
 * Standardized JSON response format
 */

declare(strict_types=1);

class Response {
    /**
     * Send success response
     */
    public static function success(string $message, array $data = [], int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Send error response
     */
    public static function error(string $message, array $errors = [], int $statusCode = 400): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        $response = [
            'success' => false,
            'message' => $message
        ];
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Send server error response
     */
    public static function serverError(string $message = 'Something went wrong. Please try again later.'): void {
        self::error($message, [], 500);
    }

    /**
     * Send method not allowed response
     */
    public static function methodNotAllowed(array $allowedMethods = ['POST']): void {
        header('Allow: ' . implode(', ', $allowedMethods));
        self::error('Method not allowed', [], 405);
    }

    /**
     * Send unauthorized response
     */
    public static function unauthorized(string $message = 'Unauthorized access'): void {
        self::error($message, [], 401);
    }

    /**
     * Send validation error response
     */
    public static function validationError(string $message, array $errors = []): void {
        self::error($message, $errors, 422);
    }

    /**
     * Send file too large response
     */
    public static function fileTooLarge(string $message = 'File size exceeds the allowed limit.'): void {
        self::error($message, [], 413);
    }

    /**
     * Send unsupported media type response
     */
    public static function unsupportedMediaType(string $message = 'Unsupported file type.'): void {
        self::error($message, [], 415);
    }
}
