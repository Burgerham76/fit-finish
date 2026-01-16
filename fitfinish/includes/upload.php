<?php
require_once 'config.php';

function handleImageUpload($file, $type = 'product') {
    global $conn;
    
    $errors = [];
    $file_name = '';
    
    // Check for errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload error: " . $file['error'];
        return ['errors' => $errors];
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = "File is too large. Maximum size: 5MB.";
    }
    
    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, ALLOWED_TYPES)) {
        $errors[] = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
    }
    
    if (!empty($errors)) {
        return ['errors' => $errors];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = uniqid() . '_' . time() . '.' . $extension;
    
    // Create directory if it doesn't exist
    $upload_dir = UPLOAD_PATH . $type . 's/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $upload_dir . $file_name)) {
        return [
            'success' => true,
            'file_name' => $type . 's/' . $file_name,
            'full_path' => $upload_dir . $file_name
        ];
    } else {
        return ['errors' => ['Failed to move uploaded file.']];
    }
}
?>