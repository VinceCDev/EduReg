<?php
header('Content-Type: application/json');
ob_start(); // Start output buffering
session_start();

require_once __DIR__ . '/../config/database.php';

function getAdminInfo($email) {
    try {
        $database = include __DIR__ . '/../config/database.php'; // $database must be returned in database.php
        $adminsCollection = $database->administrator;

        $admin = $adminsCollection->findOne(['email' => $email]);

        if (!$admin) {
            throw new Exception('Administrator not found', 404);
        }

        return [
            'id' => (string)$admin['_id'],
            'employeeId' => $admin['employeeId'],
            'firstName' => $admin['firstName'],
            'lastName' => $admin['lastName'],
            'fullName' => $admin['firstName'] . ' ' . $admin['lastName'],
            'phone' => $admin['phone'],
            'email' => $admin['email'],
            'address' => $admin['address'],
            'gender' => $admin['gender'] ?? null, // Changed from $data['gender'] to $admin['gender']
            'position' => $admin['position'],
            'department' => $admin['department'],
            'accessLevel' => $admin['accessLevel'],
            'status' => $admin['status'],
            'lastLogin' => isset($admin['lastLogin']) ? $admin['lastLogin']->toDateTime()->format('Y-m-d H:i:s') : null,
            'systemAccess' => $admin['systemAccess'] ?? []
        ];
    } catch (Exception $e) {
        error_log("Error fetching admin info: " . $e->getMessage());
        throw $e;
    }
}

try {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'administrator') {
        throw new Exception('Unauthorized', 401);
    }

    $adminInfo = getAdminInfo($_SESSION['user']['email']);

    ob_clean(); // Clear any previous output
    echo json_encode($adminInfo);
} catch (Exception $e) {
    ob_clean();
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['error' => $e->getMessage()]);
}
exit;