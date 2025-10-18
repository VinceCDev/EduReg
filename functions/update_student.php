<?php
// functions/update_student.php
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

    if (!isset($data['student']) || !is_array($data['student'])) {
        sendJsonResponse(false, 'Invalid student data');
    }

    $studentData = $data['student'];

    // Remove empty fields by setting them to null
    foreach ($studentData as $key => $value) {
        if ($value === '') {
            $studentData[$key] = null;
        }
    }

    // Update student record
    $updateResult = $db->students->updateOne(
        ['_id' => $id],
        ['$set' => array_merge($studentData, [
            'updatedAt' => new MongoDB\BSON\UTCDateTime()
        ])]
    );

    if ($updateResult->getModifiedCount() === 0) {
        sendJsonResponse(false, 'No changes made or student not found');
    }

    // If email was updated, also update the users collection
    if (isset($studentData['email'])) {
        $student = $db->students->findOne(['_id' => $id]);
        if ($student && isset($student->userId)) {
            $db->users->updateOne(
                ['_id' => $student->userId],
                ['$set' => [
                    'email' => $studentData['email'],
                    'updatedAt' => new MongoDB\BSON\UTCDateTime()
                ]]
            );
        }
    }

    sendJsonResponse(true, 'Student updated successfully');

} catch (JsonException $e) {
    sendJsonResponse(false, 'Invalid JSON data: ' . $e->getMessage());
} catch (MongoDB\Driver\Exception\Exception $e) {
    error_log('MongoDB error: ' . $e->getMessage());
    sendJsonResponse(false, 'Database error occurred');
} catch (Exception $e) {
    error_log('Update student error: ' . $e->getMessage());
    sendJsonResponse(false, 'Server error: ' . $e->getMessage());
}