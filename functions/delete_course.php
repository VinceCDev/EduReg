<?php
// Ensure no output before headers
ob_start();

// Disable error display, enable logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '../logs/error.log'); // Update to a writable path

$db = require '../config/database.php'; // Assign the returned DB directly

header('Content-Type: application/json');

try {
    // Verify POST method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed');
    }

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data || !isset($data['id'])) {
        throw new Exception('Invalid input data');
    }

    // Validate ObjectId format
    if (!preg_match('/^[a-f\d]{24}$/i', $data['id'])) {
        throw new Exception('Invalid course ID format');
    }

    $id = new MongoDB\BSON\ObjectId($data['id']);

    // Verify database connection
    if (!$db) {
        throw new Exception('Database connection failed');
    }

    // Find the course
    $course = $db->courses->findOne(['_id' => $id]);
    if (!$course) {
        throw new Exception('Course not found');
    }

    // Delete the course
    $db->courses->deleteOne(['_id' => $id]);

    // Clean output buffer and send success response
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Course deleted successfully'
    ]);

} catch (Exception $e) {
    // Log the error
    error_log('Delete course error: ' . $e->getMessage() . ' in ' . __FILE__ . ' on line ' . $e->getLine());

    // Clean output buffer and send error response
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}