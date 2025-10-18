<?php
// Strict error handling
error_reporting(0);
ini_set('display_errors', 0);

// Always return JSON
header('Content-Type: application/json');

// Database configuration
require_once '../config/database.php';

// Main try-catch block
try {
    // Get and validate input data
    $jsonInput = file_get_contents('php://input');
    if (empty($jsonInput)) {
        throw new Exception('No data received', 400);
    }

    $data = json_decode($jsonInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON format', 400);
    }

    // Validate required fields
    if (empty($data['email']) || empty($data['password'])) {
        throw new Exception('Email and password are required', 400);
    }

    // Validate email format
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format', 400);
    }

    // Database operations
    try {
        $database = include '../config/database.php';
        $collection = $database->users;
        
        $user = $collection->findOne(['email' => $data['email']]);
        
        if (!$user) {
            throw new Exception('Wrong email or password', 401);
        }

        // Verify password with hashed version
        if (!password_verify($data['password'], $user['password'])) {
            throw new Exception('Wrong email or password', 401);
        }

        // Validate user role
        if (!isset($user['role']) || !in_array($user['role'], ['student', 'instructor', 'administrator'])) {
            throw new Exception('Unauthorized access', 403);
        }

        // Start session with appropriate settings
        $sessionParams = session_get_cookie_params();
        session_set_cookie_params([
            'lifetime' => $data['rememberMe'] ? 30 * 24 * 60 * 60 : 0, // 30 days if remember me
            'path' => $sessionParams['path'],
            'domain' => $sessionParams['domain'],
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        session_start();

        $_SESSION['user'] = [
            'id' => (string)$user['_id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'name' => $user['name'] ?? ''
        ];

        // Successful response
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'role' => $user['role']
        ]);
        exit;

    } catch (MongoDB\Driver\Exception\Exception $e) {
        throw new Exception('Database error', 500);
    }

} catch (Exception $e) {
    // Generic error message for security
    $message = $e->getCode() === 401 ? 'Wrong email or password' : $e->getMessage();
    
    // Error response
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}