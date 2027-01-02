<?php
/**
 * Axovate Technologies - File Upload Handler
 * Secure file upload with extension, MIME type, and content validation
 */

declare(strict_types=1);

class FileUpload {
    private array $config;
    private array $errors = [];

    // Blocked executable and dangerous file types
    private const BLOCKED_EXTENSIONS = [
        'exe', 'dll', 'com', 'bat', 'cmd', 'msi', 'msp', 'scr', 'pif',
        'ps1', 'psm1', 'vbs', 'vbe', 'js', 'jse', 'wsf', 'wsh', 'hta',
        'jar', 'apk', 'dmg', 'pkg', 'deb', 'rpm', 'app', 'reg', 'lnk',
        'sh', 'bash', 'php', 'asp', 'aspx', 'jsp', 'iso', 'war'
    ];

    // Gerber, drill and job files
    private const GERBER_EXTENSIONS = [
        'gbr', 'ger', 'gtl', 'gbl', 'gtm', 'gto', 'gtp', 'gbs', 'gts', 'gbo',
        'gbp', 'gko', 'gm1', 'gm2', 'drl', 'xln', 'gbrjob'
    ];

    public function __construct() {
        $this->config = $this->loadConfig();
    }

    /**
     * Load upload configuration
     */
    private function loadConfig(): array {
        $envFile = __DIR__ . '/../.env';
        $config = [
            'max_size' => 10 * 1024 * 1024, // 10MB default
            'upload_dir' => __DIR__ . '/../storage/uploads/',
            'allowed_docs' => ['pdf', 'xls', 'xlsx', 'csv', 'zip', 'txt'],
            'allowed_pcb' => ['pdf', 'xls', 'xlsx', 'csv', 'zip', 'txt', 'xml'],
        ];

        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$key, $value] = explode('=', $line, 2);
                $key = strtoupper(trim($key));
                $value = trim($value);
                if ($key === 'MAX_UPLOAD_SIZE') {
                    $config['max_size'] = (int)$value;
                } elseif ($key === 'UPLOAD_DIR') {
                    $config['upload_dir'] = realpath(__DIR__ . '/../') . '/' . trim($value, './') . '/';
                } elseif ($key === 'ALLOWED_DOCUMENTS') {
                    $config['allowed_docs'] = array_map('trim', explode(',', $value));
                } elseif ($key === 'ALLOWED_PCB') {
                    $config['allowed_pcb'] = array_map('trim', explode(',', $value));
                }
            }
        }

        // PCB uploads always accept Gerber/drill files
        $config['allowed_pcb'] = array_values(array_unique(
            array_merge($config['allowed_pcb'], self::GERBER_EXTENSIONS)
        ));

        // Ensure upload directory exists
        if (!is_dir($config['upload_dir'])) {
            mkdir($config['upload_dir'], 0755, true);
        }

        return $config;
    }

    /**
     * Handle file upload
     */
    public function handle(string $fileInputName, string $type = 'docs'): ?array {
        if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
            if (isset($_FILES[$fileInputName])) {
                $error = $_FILES[$fileInputName]['error'];
                $this->errors[$fileInputName] = $this->getUploadErrorMessage($error);
            }
            return null;
        }

        $file = $_FILES[$fileInputName];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // Check file size
        if ($file['size'] > $this->config['max_size']) {
            $this->errors[$fileInputName] = 'File size exceeds the maximum allowed size of ' .
                ($this->config['max_size'] / 1024 / 1024) . ' MB.';
            return null;
        }

        // Check blocked extensions
        if (in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
            $this->errors[$fileInputName] = "Files with .$extension extension are not allowed for security reasons.";
            return null;
        }

        // Check allowed extensions based on type
        $allowed = $type === 'pcb' ? $this->config['allowed_pcb'] : $this->config['allowed_docs'];
        if (!in_array($extension, $allowed, true)) {
            $this->errors[$fileInputName] = "File type .$extension is not allowed. Allowed: " .
                implode(', ', $allowed) . '.';
            return null;
        }

        // Validate MIME type using Fileinfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!$this->isValidMime($extension, $mimeType)) {
            $this->errors[$fileInputName] = "File content does not match its extension.";
            return null;
        }

        // If ZIP, inspect contents
        if ($extension === 'zip' && class_exists('ZipArchive')) {
            $zipErrors = $this->validateZipContents($file['tmp_name'], $type);
            if (!empty($zipErrors)) {
                $this->errors[$fileInputName] = $zipErrors;
                return null;
            }
        }

        // Generate unique filename
        $storedFilename = $this->generateUniqueFilename($extension);
        $targetPath = $this->config['upload_dir'] . $storedFilename;

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $this->errors[$fileInputName] = 'Failed to save uploaded file.';
            return null;
        }

        return [
            'original_filename' => $file['name'],
            'stored_filename' => $storedFilename,
            'file_path' => $targetPath,
            'file_extension' => $extension,
            'mime_type' => $mimeType,
            'file_size' => $file['size']
        ];
    }

    /**
     * Check that the detected MIME type suits the extension
     */
    private function isValidMime(string $extension, string $mimeType): bool {
        if (in_array($extension, self::GERBER_EXTENSIONS, true)) {
            // Gerber/drill files are text, and detection varies between servers
            return str_starts_with($mimeType, 'text/') || in_array($mimeType,
                ['application/octet-stream', 'application/json', 'application/vnd.gerber'], true);
        }
        return in_array($mimeType, $this->getAllowedMimes($extension), true);
    }

    /**
     * Validate ZIP contents
     */
    private function validateZipContents(string $tmpPath, string $type): ?string {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) !== true) {
            return 'The file is not a valid ZIP archive.';
        }

        // Component (docs) ZIPs may also contain Gerber/drill files
        $allowedZipExts = $type === 'pcb'
            ? $this->config['allowed_pcb']
            : array_diff(array_merge($this->config['allowed_docs'], $this->config['allowed_pcb']), ['zip']);
        $badFiles = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            // Skip directories and macOS metadata
            if (str_ends_with($filename, '/') ||
                str_starts_with($filename, '__MACOSX/') ||
                str_contains($filename, '.DS_Store')) {
                continue;
            }

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, self::BLOCKED_EXTENSIONS, true) ||
                ($ext !== '' && !in_array($ext, $allowedZipExts, true))) {
                $badFiles[] = basename($filename);
            }
        }

        $zip->close();

        if (!empty($badFiles)) {
            $badFiles = array_unique($badFiles);
            $show = array_slice($badFiles, 0, 5);
            $message = 'ZIP contains unsupported files: ' . implode(', ', $show);
            if (count($badFiles) > 5) {
                $message .= ' and ' . (count($badFiles) - 5) . ' more.';
            }
            return $message;
        }

        return null;
    }

    /**
     * Get allowed MIME types for extension
     */
    private function getAllowedMimes(string $extension): array {
        $mimeMap = [
            'pdf' => ['application/pdf'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
            'xls' => ['application/vnd.ms-excel', 'application/excel', 'application/vnd.ms-office', 'application/CDFV2'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
            'txt' => ['text/plain'],
            'xml' => ['text/xml', 'application/xml'],
        ];
        return $mimeMap[$extension] ?? ['application/octet-stream'];
    }

    /**
     * Generate unique filename
     */
    private function generateUniqueFilename(string $extension): string {
        return bin2hex(random_bytes(16)) . '.' . $extension;
    }

    /**
     * Get upload error message
     */
    private function getUploadErrorMessage(int $code): string {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload.',
        ];
        return $messages[$code] ?? 'Unknown upload error.';
    }

    /**
     * Check if upload has errors
     */
    public function hasErrors(): bool {
        return !empty($this->errors);
    }

    /**
     * Get errors
     */
    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Get first error
     */
    public function getFirstError(): string {
        return !empty($this->errors) ? reset($this->errors) : '';
    }
}