<?php
require '../config/database.php';

// Start output buffering
ob_start();

try {
    header('Content-Type: application/json');
    
    $input = file_get_contents('php://input');
    if (empty($input)) {
        throw new Exception('No input data received');
    }

    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON: ' . json_last_error_msg());
    }

    if (!isset($data['instructor']) || !isset($data['user'])) {
        throw new Exception('Missing instructor or user data');
    }

    $instructorData = $data['instructor'];
    $userData = $data['user'];

    // Validate required fields
    $requiredFields = [
        'instructorId', 'firstName', 'lastName', 'email', 
        'department', 'position'
    ];
    
    foreach ($requiredFields as $field) {
        if (empty($instructorData[$field])) {
            throw new Exception("Field $field is required");
        }
    }

    // Validate email
    if (!filter_var($instructorData['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }

    $db = require '../config/database.php';

    // Check for existing instructor or user
    if ($db->instructors->findOne(['instructorId' => $instructorData['instructorId']])) {
        throw new Exception('Instructor ID already exists');
    }

    if ($db->users->findOne(['email' => $userData['email']])) {
        throw new Exception('Email already registered');
    }

    // Process degrees array
    $degrees = [];
    if (!empty($instructorData['degrees'])) {
        foreach ($instructorData['degrees'] as $degree) {
            if (!empty($degree['degree']) || !empty($degree['institution']) || !empty($degree['year'])) {
                $degrees[] = [
                    'degree' => $degree['degree'] ?? '',
                    'institution' => $degree['institution'] ?? '',
                    'year' => $degree['year'] ?? ''
                ];
            }
        }
    }

    // Create user
    $userInsert = $db->users->insertOne([
        'email' => $userData['email'],
        'password' => password_hash($userData['password'], PASSWORD_DEFAULT),
        'role' => 'instructor',
        'status' => 'active',
        'createdAt' => new MongoDB\BSON\UTCDateTime(),
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ]);

    // Create instructor with processed degrees
    $instructorInsert = [
        'userId' => $userInsert->getInsertedId(),
        'instructorId' => $instructorData['instructorId'],
        'firstName' => $instructorData['firstName'],
        'middleName' => $instructorData['middleName'] ?? null,
        'lastName' => $instructorData['lastName'],
        'email' => $instructorData['email'],
        'phone' => $instructorData['phone'] ?? null,
        'birthDate' => !empty($instructorData['birthDate']) ? new MongoDB\BSON\UTCDateTime(strtotime($instructorData['birthDate']) * 1000) : null,
        'gender' => $instructorData['gender'] ?? 'Male',
        'address' => $instructorData['address'] ?? null,
        'department' => $instructorData['department'],
        'position' => $instructorData['position'],
        'hireDate' => !empty($instructorData['hireDate']) ? new MongoDB\BSON\UTCDateTime(strtotime($instructorData['hireDate']) * 1000) : null,
        'status' => $instructorData['status'] ?? 'Active',
        'degrees' => $degrees, // The processed degrees array
        'createdAt' => new MongoDB\BSON\UTCDateTime(),
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ];

    $result = $db->instructors->insertOne($instructorInsert);

    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Instructor added successfully',
        'data' => [
            'id' => (string)$result->getInsertedId()
        ]
    ]);
    exit;

} catch (Exception $e) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}