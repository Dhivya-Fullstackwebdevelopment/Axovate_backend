<?php
/**
 * Axovate Technologies - Component Procurement Enquiry API
 * Handles component/BOM form submissions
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
        ->phone('phone', 'Mobile number');

    if (!$validator->passes()) {
        $db->rollBack();
        Response::validationError('Please check the submitted fields.', $validator->getErrors());
    }

    $data = $validator->getSanitized();

    // Insert component enquiry
    $stmt = $db->prepare("
        INSERT INTO component_enquiries (name, company_name, email, phone, bom_details, project_description)
        VALUES (:name, :company_name, :email, :phone, :bom_details, :project_description)
    ");

    $stmt->execute([
        ':name' => $data['name'],
        ':company_name' => $data['company'] ?? null,
        ':email' => $data['email'],
        ':phone' => $data['phone'],
        ':bom_details' => $data['description'] ?? null, // Form's description maps to bom_details
        ':project_description' => null
    ]);

    $enquiryId = (int)$db->lastInsertId();

    // Handle file upload (required for BOM)
    $fileData = null;
    if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
        $db->rollBack();
        Response::validationError('BOM file is required for component procurement enquiries.');
    }

    $upload = new FileUpload();
    $fileData = $upload->handle('attachment', 'docs'); // Only documents allowed

    if ($fileData === null && $upload->hasErrors()) {
        $db->rollBack();
        Response::validationError('File upload failed', $upload->getErrors());
    }

    if ($fileData) {
        $fileStmt = $db->prepare("
            INSERT INTO uploaded_files (enquiry_type, enquiry_id, original_filename, stored_filename, file_path, file_extension, mime_type, file_size)
            VALUES ('component', :enquiry_id, :original_filename, :stored_filename, :file_path, :file_extension, :mime_type, :file_size)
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

    $db->commit();

    logError('Component enquiry submitted', ['id' => $enquiryId, 'email' => $data['email']]);

    Response::success('Your BOM has been uploaded successfully. Our team will review and contact you with a quotation.', [
        'id' => $enquiryId,
        'has_attachment' => $fileData !== null
    ]);

} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    logError('Component API error: ' . $e->getMessage());
    Response::serverError();
}
