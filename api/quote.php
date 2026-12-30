<?php
/**
 * Axovate Technologies - Quote Request API
 * Handles quote/requirement form submissions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/functions.php';

sendCorsHeaders();
handlePreflight();

if (!isPost()) {
    Response::methodNotAllowed(['POST']);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    // Validate input
    $validator = new Validator($_POST);
    $validator
        ->required('name', 'Full name')
        ->minLength('name', 2, 'Full name')
        ->required('email', 'Email address')
        ->email('email', 'Email address')
        ->required('phone', 'Mobile number')
        ->phone('phone', 'Mobile number')
        ->required('category', 'Enquiry category')
        ->in('category', ['Project Development', 'PCB Design', 'Component Procurement', 'Student / Institution Support'], 'Enquiry category')
        ->required('description', 'Project description')
        ->minLength('description', 10, 'Project description');

    if (!$validator->passes()) {
        $db->rollBack();
        Response::validationError('Please check the submitted fields.', $validator->getErrors());
    }

    $data = $validator->getSanitized();

    // Insert quote request
    $stmt = $db->prepare("
        INSERT INTO quote_requests (name, company_name, email, phone, service_type, project_description, quantity, delivery_date)
        VALUES (:name, :company_name, :email, :phone, :service_type, :project_description, :quantity, :delivery_date)
    ");

    $stmt->execute([
        ':name' => $data['name'],
        ':company_name' => $data['company'] ?? null,
        ':email' => $data['email'],
        ':phone' => $data['phone'],
        ':service_type' => $data['category'],
        ':project_description' => $data['description'],
        ':quantity' => !empty($data['quantity']) ? (int)$data['quantity'] : null,
        ':delivery_date' => !empty($data['delivery_date']) ? $data['delivery_date'] : null
    ]);

    $enquiryId = (int)$db->lastInsertId();

    // Handle file upload if present
    $fileData = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $upload = new FileUpload();
        $fileData = $upload->handle('attachment', 'pcb'); // Allow PCB files for quote

        if ($fileData === null && $upload->hasErrors()) {
            $db->rollBack();
            Response::validationError('File upload failed', $upload->getErrors());
        }

        if ($fileData) {
            $fileStmt = $db->prepare("
                INSERT INTO uploaded_files (enquiry_type, enquiry_id, original_filename, stored_filename, file_path, file_extension, mime_type, file_size)
                VALUES ('quote', :enquiry_id, :original_filename, :stored_filename, :file_path, :file_extension, :mime_type, :file_size)
            ");

            $fileStmt->execute([
                ':enquiry_id' => $enquiryId,
                ':original_filename' => $fileData['original_filename'],
                ':stored_filename' => $fileData['stored_filename'],
                ':file_path' => $fileData['file_path'],
                ':file_extension' => $fileData['file_extension'],
                ':mime_type' => $fileData['mime_type'],
                ':file_size' => $fileData['file_size']
            ]);
        }
    }

    $db->commit();

    logError('Quote request submitted', ['id' => $enquiryId, 'email' => $data['email'], 'category' => $data['category']]);

    Response::success('Your enquiry has been submitted successfully. Our team will review and contact you.', [
        'id' => $enquiryId,
        'has_attachment' => $fileData !== null
    ]);

} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    logError('Quote API error: ' . $e->getMessage());
    Response::serverError();
}
