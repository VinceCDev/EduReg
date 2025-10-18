<?php
header('Content-Type: application/json');
session_start();

// Check if user is logged in and has student role
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../config/database.php';

// Get the raw POST data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate input data
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON data']);
    exit;
}

try {
    $database = include __DIR__ . '/../config/database.php';
    $studentsCollection = $database->students;

    // Prepare update data (only allow updating specific fields)
    $updateData = [
        'firstName' => $data['firstName'] ?? '',
        'lastName' => $data['lastName'] ?? '',
        'phone' => $data['phone'] ?? '',
        'address' => $data['address'] ?? '',
        'birthDate' => $data['birthDate'] ?? '',
        'gender' => $data['gender'] ?? '',
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ];

    // Update the student record
    $result = $studentsCollection->updateOne(
        ['email' => $_SESSION['user']['email']],
        ['$set' => $updateData]
    );

    if ($result->getModifiedCount() === 0) {
        throw new Exception('No changes were made to the student record');
    }

    // Return success response
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>