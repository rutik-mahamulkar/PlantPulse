<?php
/**
 * Upload Controller - Handle file uploads
 */

require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';

class UploadController {
    private $uploadDir;
    private $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    private $maxFileSize = 5242880; // 5MB

    public function __construct() {
        $this->uploadDir = __DIR__ . '/../uploads/plants/';
        
        // Create upload directory if it doesn't exist
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    public function handleRequest($method, $action) {
        AuthMiddleware::authenticate();
        AuthMiddleware::requireAdmin();

        if ($method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        if ($action === 'plant') {
            $this->uploadPlantImage();
        } else {
            Response::notFound('Invalid upload endpoint');
        }
    }

    private function uploadPlantImage() {
        if (!isset($_FILES['image'])) {
            Response::error('No file uploaded', 400);
        }

        $file = $_FILES['image'];

        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Response::error('Upload failed: ' . $this->getUploadError($file['error']), 400);
        }

        // Check file size
        if ($file['size'] > $this->maxFileSize) {
            Response::error('File too large. Maximum size is 5MB', 400);
        }

        // Check file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $this->allowedTypes)) {
            Response::error('Invalid file type. Only images are allowed', 400);
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('plant_') . '_' . time() . '.' . $extension;
        $filepath = $this->uploadDir . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            Response::error('Failed to save file', 500);
        }

        // Return the filename and URL
        $imageUrl = '/PlantPulse/backend/uploads/plants/' . $filename;
        Response::success([
            'filename' => $filename,
            'url' => $imageUrl,
            'image_url' => $imageUrl
        ], 'Image uploaded successfully');
    }

    private function getUploadError($code) {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File too large';
            case UPLOAD_ERR_PARTIAL:
                return 'File partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file';
            case UPLOAD_ERR_EXTENSION:
                return 'Upload blocked by extension';
            default:
                return 'Unknown error';
        }
    }
}
