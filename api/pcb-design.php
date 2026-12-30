<?php
/**
 * Axovate Technologies - PCB Design Enquiry API
 * Handles PCB design form submissions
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
        ->required('layers', 'Number of PCB layers')
        ->in('layers', ['2', '4', '6', 'Not sure'], 'Number of PCB layers')
        ->required('description', 'Project description')
        ->minLength('description', 10, 'Project description');

    if (!$validator->passes()) {
        $db->rollBack();
        Response::validationError('Please check the submitted fields.', $validator->getErrors());
    }

    $data = $validator->getSanitized();

    // Insert PCB enquiry
    $stmt = $db->prepare("
        INSERT INTO pcb_design_enquiries (name, company_name, email, phone, board_layers, dimensions, project_description, completion_date)
        VALUES (:name, :company_name, :email, :phone, :board_layers, :dimensions, :project_description, :completion_date)
    ");

    $stmt->execute([
        ':name' => $data['name'],
        ':company_name' => $data['company'] ?? null,
        ':email' => $data['email'],
        ':phone' => $data['phone'],
        ':board_layers' => $data['layers'],
        ':dimensions' => $data['dimensions'] ?? null,
        ':project_description' => $data['description'],
        ':completion_date' => !empty($data['completion_date']) ? $data['completion_date'] : null
    ]);

    $enquiryId = (int)$db->lastInsertId();

    // Handle file upload if present
    $fileData = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $upload = new FileUpload();
        $fileData = $upload->handle('attachment', 'pcb');

        if ($fileData === null && $upload->hasErrors()) {
            $db->rollBack();
            Response::validationError('File upload failed', $upload->getErrors());
        }

        if ($fileData) {
            $fileStmt = $db->prepare("
                INSERT INTO uploaded_files (enquiry_type, enquiry_id, original_filename, stored_filename, file_path, file_extension, mime_type, file_size)
                VALUES ('pcb', :enquiry_id, :original_filename, :stored_filename, :file_path, :file_extension, :mime_type, :file_size)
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

    logError('PCB enquiry submitted', ['id' => $enquiryId, 'email' => $data['email'], 'layers' => $data['layers']]);

    Response::success('Your PCB design enquiry has been submitted successfully. Our team will review and contact you.', [
        'id' => $enquiryId,
        'has_attachment' => $fileData !== null
    ]);

} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    logError('PCB API error: ' . $e->getMessage());
    Response::serverError();
}
