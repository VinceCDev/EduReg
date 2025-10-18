<?php
$db = require '../config/database.php'; // Assign the returned DB directly

header('Content-Type: application/json');

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data || !isset($data['id'])) {
        throw new Exception('Invalid input data');
    }

    $id = new MongoDB\BSON\ObjectId($data['id']);

    // Basic validation
    $requiredFields = ['code', 'name', 'units', 'instructorId', 'semester', 'year', 'program'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            throw new Exception("$field is required");
        }
    }

    if (empty($data['schedules']) || !is_array($data['schedules'])) {
        throw new Exception('At least one schedule is required');
    }

    foreach ($data['schedules'] as $index => $schedule) {
        if (empty($schedule['day']) || empty($schedule['time']) || empty($schedule['section'])) {
            throw new Exception("Schedule #$index is missing required fields");
        }
    }

    // Fetch existing course (to verify it exists)
    $existingCourse = $db->courses->findOne(['_id' => $id]);
    if (!$existingCourse) {
        throw new Exception('Course not found');
    }

    $updateData = [
        'code' => $data['code'],
        'name' => $data['name'],
        'units' => (int)$data['units'],
        'schedules' => $data['schedules'],
        'instructorId' => $data['instructorId'],
        'status' => $data['status'] ?? 'Active',
        'semester' => $data['semester'],
        'year' => (int)$data['year'],
        'program' => $data['program'],
        'enrollmentStatus' => $data['enrollmentStatus'] ?? 'Open',
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ];

    $updateResult = $db->courses->updateOne(
        ['_id' => $id],
        ['$set' => $updateData]
    );

    if ($updateResult->getModifiedCount() === 0) {
        throw new Exception('No changes made to course record');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Course updated successfully'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
