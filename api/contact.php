<?php
/**
 * Axovate Technologies - Contact Enquiry API
 * Handles contact form submissions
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
        ->required('subject', 'Subject')
        ->minLength('subject', 3, 'Subject')
        ->required('message', 'Message')
        ->minLength('message', 10, 'Message');

    if (!$validator->passes()) {
        $db->rollBack();
        Response::validationError('Please check the submitted fields.', $validator->getErrors());
    }

    $data = $validator->getSanitized();

    // Insert contact enquiry
    $stmt = $db->prepare("
        INSERT INTO contact_enquiries (name, company_name, email, phone, subject, message)
        VALUES (:name, :company_name, :email, :phone, :subject, :message)
    ");

    $stmt->execute([
        ':name' => $data['name'],
        ':company_name' => $data['company_name'] ?? null,
        ':email' => $data['email'],
        ':phone' => $data['phone'],
        ':subject' => $data['subject'],
        ':message' => $data['message']
    ]);

    $enquiryId = (int)$db->lastInsertId();

    // Handle file upload if present
    $fileData = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $upload = new FileUpload();
        $fileData = $upload->handle('attachment', 'docs');

        if ($fileData === null && $upload->hasErrors()) {
            $db->rollBack();
            Response::validationError('File upload failed', $upload->getErrors());
        }

        if ($fileData) {
            $fileStmt = $db->prepare("
                INSERT INTO uploaded_files (enquiry_type, enquiry_id, original_filename, stored_filename, file_path, file_extension, mime_type, file_size)
                VALUES ('contact', :enquiry_id, :original_filename, :stored_filename, :file_path, :file_extension, :mime_type, :file_size)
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

    logError('Contact enquiry submitted', ['id' => $enquiryId, 'email' => $data['email']]);

    Response::success('Your message has been sent successfully. We will get back to you soon.', [
        'id' => $enquiryId,
        'has_attachment' => $fileData !== null
    ]);

} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    logError('Contact API error: ' . $e->getMessage());
    Response::serverError();
}
