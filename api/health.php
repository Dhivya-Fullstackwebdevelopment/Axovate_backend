<?php
/**
 * Axovate Technologies - Health Check API
 * Returns system status and database connection information
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/functions.php';

sendCorsHeaders();
handlePreflight();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed(['GET']);
}

try {
    $db = Database::getInstance();
    $status = [
        'php_version' => PHP_VERSION,
        'api_status' => 'online',
        'timestamp' => date('Y-m-d H:i:s'),
        'database' => [
            'connected' => true,
            'name' => Database::getConfig('name'),
            'host' => Database::getConfig('host'),
        ],
        'extensions' => [
            'pdo' => extension_loaded('pdo'),
            'pdo_mysql' => extension_loaded('pdo_mysql'),
            'fileinfo' => extension_loaded('fileinfo'),
            'zip' => extension_loaded('zip'),
        ]
    ];

    Response::success('API is running', $status);
} catch (Exception $e) {
    logError('Health check failed: ' . $e->getMessage());
    Response::error('Database connection failed', [], 503);
}
