<?php
// functions/delete_student.php
require '../config/database.php';

// Start output buffering to prevent any accidental output
ob_start();

// Set error handling
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '../logs/php_errors.log');

header('Content-Type: application/json');

function sendJsonResponse($success, $message = '', $data = []) {
    // Clear any captured output
    if (ob_get_length()) ob_end_clean();
    http_response_code($success ? 200 : 400);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_THROW_ON_ERROR);
    exit;
}

try {
    // Get database connection
    $db = require '../config/database.php';
    
    if (!($db instanceof MongoDB\Database)) {
        error_log('MongoDB connection not initialized');
        sendJsonResponse(false, 'Database connection error');
    }

    // Get the raw POST data
    $input = file_get_contents('php://input');
    if (empty($input)) {
        sendJsonResponse(false, 'No input data received');
    }

    $data = json_decode($input, true, 512, JSON_THROW_ON_ERROR);

    if (!$data || !isset($data['id'])) {
        sendJsonResponse(false, 'Invalid input data - missing student ID');
    }

    try {
        $id = new MongoDB\BSON\ObjectId($data['id']);
    } catch (Exception $e) {
        sendJsonResponse(false, 'Invalid student ID format');
    }

    // First find the student to get the associated user ID
    $student = $db->students->findOne(['_id' => $id]);
    if (!$student) {
        sendJsonResponse(false, 'Student not found');
    }

    // Delete the student record
    $deleteStudentResult = $db->students->deleteOne(['_id' => $id]);

    if ($deleteStudentResult->getDeletedCount() === 0) {
        sendJsonResponse(false, 'Failed to delete student record');
    }

    // Also delete the associated user account if it exists
    if (isset($student->userId)) {
        $deleteUserResult = $db->users->deleteOne(['_id' => $student->userId]);
        
        // Optional: Check if user was actually deleted
        if ($deleteUserResult->getDeletedCount() === 0) {
            error_log('Warning: Associated user account not found for student ID: ' . $data['id']);
        }
    }

    sendJsonResponse(true, 'Student deleted successfully');

} catch (JsonException $e) {
    sendJsonResponse(false, 'Invalid JSON data: ' . $e->getMessage());
} catch (MongoDB\Driver\Exception\Exception $e) {
    error_log('MongoDB error: ' . $e->getMessage());
    sendJsonResponse(false, 'Database error occurred');
} catch (Exception $e) {
    error_log('Delete student error: ' . $e->getMessage());
    sendJsonResponse(false, 'Server error: ' . $e->getMessage());
}