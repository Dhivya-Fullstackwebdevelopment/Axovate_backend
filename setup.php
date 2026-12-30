<?php
/**
 * Axovate Technologies - Backend Setup Script
 * Run this script to verify the environment and setup the database
 */

declare(strict_types=1);

echo "=== Axovate Technologies Backend Setup ===\n\n";

// Check PHP version
echo "PHP Version: " . PHP_VERSION . "\n";
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    echo "ERROR: PHP 7.4 or higher is required.\n";
    exit(1);
}

// Check required extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'fileinfo', 'json'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

if (!empty($missingExtensions)) {
    echo "ERROR: Missing required extensions: " . implode(', ', $missingExtensions) . "\n";
    exit(1);
}

echo "Required extensions: OK\n";

// Check .env file
$envFile = __DIR__ . '/.env';
if (!file_exists($envFile)) {
    echo "WARNING: .env file not found. Copy .env.example to .env and configure it.\n";
    if (file_exists(__DIR__ . '/.env.example')) {
        copy(__DIR__ . '/.env.example', $envFile);
        echo "Created .env from .env.example. Please edit it with your database credentials.\n";
    }
} else {
    echo ".env file: OK\n";
}

// Create required directories
$directories = [
    __DIR__ . '/storage/uploads',
    __DIR__ . '/logs'
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "Created directory: $dir\n";
    } else {
        echo "Directory exists: $dir\n";
    }
}

// Test database connection
echo "\nTesting database connection...\n";
try {
    require_once __DIR__ . '/config/database.php';
    $db = Database::getInstance();
    echo "Database connection: OK\n";
    echo "Database name: " . Database::getConfig('name') . "\n";

    // Check if tables exist
    $tables = ['contact_enquiries', 'quote_requests', 'pcb_design_enquiries', 'component_enquiries', 'uploaded_files'];
    $stmt = $db->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        if (in_array($table, $existingTables, true)) {
            echo "Table '$table': OK\n";
        } else {
            echo "ERROR: Table '$table' not found. Run schema creation.\n";
        }
    }

} catch (Exception $e) {
    echo "ERROR: Database connection failed - " . $e->getMessage() . "\n";
    echo "Please ensure MySQL is running and credentials in .env are correct.\n";
    exit(1);
}

echo "\n=== Setup Complete ===\n";
echo "You can now start the PHP server:\n";
echo "cd " . __DIR__ . "\n";
echo "php -S localhost:8000\n";
