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

    // Validate required course fields
    $requiredFields = ['code', 'name', 'units', 'instructorId', 'semester', 'year', 'program'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Validate schedules
    if (empty($data['schedules']) || !is_array($data['schedules'])) {
        throw new Exception('At least one schedule is required');
    }

    $schedules = [];
    foreach ($data['schedules'] as $schedule) {
        if (empty($schedule['day']) || empty($schedule['time']) || empty($schedule['section'])) {
            throw new Exception('Each schedule must include day, time, and section');
        }
        $schedules[] = [
            'day' => $schedule['day'],
            'time' => $schedule['time'],
            'section' => $schedule['section']
        ];
    }

    // Connect to database
    $db = require '../config/database.php';

    // Prepare data for insertion
    $insertData = [
        'code' => $data['code'],
        'name' => $data['name'],
        'units' => (int)$data['units'],
        'instructorId' => $data['instructorId'],
        'program' => $data['program'],
        'semester' => $data['semester'],
        'year' => (int)$data['year'],
        'status' => $data['status'] ?? 'Active',
        'enrollmentStatus' => $data['enrollmentStatus'] ?? 'Open',
        'schedules' => $schedules,
        'createdAt' => new MongoDB\BSON\UTCDateTime(),
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ];

    // Optional: include nested instructor info if provided
    if (!empty($data['instructorInfo']) && is_array($data['instructorInfo'])) {
        $insertData['instructorInfo'] = $data['instructorInfo'];
    }

    $result = $db->courses->insertOne($insertData);

    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Course added successfully',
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
