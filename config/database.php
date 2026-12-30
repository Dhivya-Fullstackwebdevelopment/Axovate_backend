<?php
/**
 * Axovate Technologies - Database Configuration
 * Handles PDO connection and automatic database/table creation
 */

declare(strict_types=1);

class Database {
    private static ?PDO $instance = null;
    private static array $config = [];

    /**
     * Load configuration from environment
     */
    private static function loadConfig(): array {
        if (!empty(self::$config)) {
            return self::$config;
        }

        $envFile = __DIR__ . '/../.env';
        $config = [
            'host' => 'localhost',
            'port' => 3306,
            'name' => 'axovate',
            'user' => 'root',
            'pass' => '',
        ];

        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $config[strtolower($key)] = trim($value);
            }
        }

        self::$config = $config;
        return $config;
    }

    /**
     * Get PDO instance
     */
    public static function getInstance(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $config = self::loadConfig();

        try {
            // First connect without database to create it if needed
            $dsn = sprintf(
                'mysql:host=%s;port=%s;charset=utf8mb4',
                $config['host'],
                $config['port']
            );
            $pdo = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            // Create database if it doesn't exist
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$config['name']}`");

            // Run schema setup
            self::runSchema($pdo);

            self::$instance = $pdo;
            return $pdo;
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new RuntimeException("Database connection failed. Please check your configuration.");
        }
    }

    /**
     * Run database schema creation
     */
    private static function runSchema(PDO $pdo): void {
        $schemaFile = __DIR__ . '/../database/schema.php';
        if (file_exists($schemaFile)) {
            require_once $schemaFile;
        }
    }

    /**
     * Close connection
     */
    public static function close(): void {
        self::$instance = null;
    }

    /**
     * Get config value
     */
    public static function getConfig(string $key): string {
        $config = self::loadConfig();
        return $config[strtolower($key)] ?? '';
    }
}
