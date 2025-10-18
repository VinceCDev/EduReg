<?php
header('Content-Type: application/json');
ob_start(); // Start output buffering
session_start();

require_once __DIR__ . '/../config/database.php';

try {
    // Check if user is logged in and is an administrator
    if (!isset($_SESSION['user'])) {
        throw new Exception('User not authenticated', 401);
    }

    if ($_SESSION['user']['role'] !== 'administrator') {
        throw new Exception('Unauthorized access', 403);
    }

    // Get the raw POST data
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON data', 400);
    }

    // Validate required fields
    $requiredFields = ['firstName', 'lastName', 'email', 'position', 'department'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            throw new Exception("Required field '$field' is missing", 400);
        }
    }

    // Get database connection
    $database = include __DIR__ . '/../config/database.php';
    $adminsCollection = $database->administrator;

    // Prepare update data with all fields from your HTML form
    $updateData = [
        'firstName' => $data['firstName'],
        'lastName' => $data['lastName'],
        'email' => $data['email'],
        'phone' => $data['phone'] ?? null,
        'address' => $data['address'] ?? null,
        'position' => $data['position'],
        'gender' => $data['gender'],
        'department' => $data['department'],
        'accessLevel' => $data['accessLevel'] ?? 'Super Admin',
        'status' => $data['status'] ?? 'active',
        'employeeId' => $data['employeeId'] ?? null,
        'systemAccess' => $data['systemAccess'] ?? [],
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ];

    // Update the admin record
    $result = $adminsCollection->updateOne(
        ['email' => $_SESSION['user']['email']],
        ['$set' => $updateData]
    );

    if ($result->getModifiedCount() === 0) {
        throw new Exception('No changes were made to the admin record', 200);
    }

    // Update session data if email was changed
    if ($_SESSION['user']['email'] !== $data['email']) {
        $_SESSION['user']['email'] = $data['email'];
    }

    // Return success response with updated admin data
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Admin information updated successfully',
        'admin' => $updateData
    ]);

} catch (Exception $e) {
    ob_clean();
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

exit;