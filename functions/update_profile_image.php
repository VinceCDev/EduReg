<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and has student role
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$email = $_SESSION['user']['email'];

try {
    $database = include __DIR__ . '/../config/database.php';
    $studentsCollection = $database->students;

    // Check if file was uploaded
    if (!isset($_FILES['profileImage']) || $_FILES['profileImage']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error', 400);
    }

    // Validate the file
    $file = $_FILES['profileImage'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Only JPG, PNG, and GIF images are allowed', 400);
    }

    if ($file['size'] > $maxSize) {
        throw new Exception('Image size must be less than 2MB', 400);
    }

    // Read the file content
    $imageData = file_get_contents($file['tmp_name']);
    $base64Image = 'data:' . $file['type'] . ';base64,' . base64_encode($imageData);

    // Update the student's profile image
    $result = $studentsCollection->updateOne(
        ['email' => $email],
        ['$set' => ['profileImage' => $base64Image]]
    );

    if ($result->getModifiedCount() === 0) {
        throw new Exception('Failed to update profile image', 500);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Profile image updated successfully',
        'imageUrl' => $base64Image
    ]);

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['error' => $e->getMessage()]);
}