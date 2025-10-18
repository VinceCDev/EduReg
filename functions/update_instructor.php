<?php
$db = require '../config/database.php'; // Assign the returned DB directly

header('Content-Type: application/json');

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data || !isset($data['id']) || !isset($data['instructor'])) {
        throw new Exception('Invalid input data');
    }

    $id = new MongoDB\BSON\ObjectId($data['id']);
    $instructorData = $data['instructor'];

    // Basic validation
    $requiredFields = ['instructorId', 'firstName', 'lastName', 'email', 'department', 'position'];
    foreach ($requiredFields as $field) {
        if (empty($instructorData[$field])) {
            throw new Exception("$field is required");
        }
    }

    // Validate email
    if (!filter_var($instructorData['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
    }

    // Clean up empty fields and process degrees
    foreach ($instructorData as $key => $value) {
        if ($value === '') {
            $instructorData[$key] = null;
        }
    }

    if (isset($instructorData['degrees'])) {
        $instructorData['degrees'] = array_filter($instructorData['degrees'], function($degree) {
            return !empty($degree['degree']) || !empty($degree['institution']) || !empty($degree['year']);
        });
    }

    // Fetch existing instructor (to check if email changed)
    $existingInstructor = $db->instructors->findOne(['_id' => $id]);
    if (!$existingInstructor) {
        throw new Exception('Instructor not found');
    }

    $instructorData['updatedAt'] = new MongoDB\BSON\UTCDateTime();

    // Update instructor
    $updateResult = $db->instructors->updateOne(
        ['_id' => $id],
        ['$set' => $instructorData]
    );

    if ($updateResult->getModifiedCount() === 0) {
        throw new Exception('No changes made to instructor record');
    }

    // Update related user email if needed
    if (
        isset($existingInstructor->userId) &&
        isset($instructorData['email']) &&
        $instructorData['email'] !== $existingInstructor->email
    ) {
        $db->users->updateOne(
            ['_id' => $existingInstructor->userId],
            ['$set' => [
                'email' => $instructorData['email'],
                'updatedAt' => new MongoDB\BSON\UTCDateTime()
            ]]
        );
    }

    echo json_encode([
        'success' => true,
        'message' => 'Instructor updated successfully'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
