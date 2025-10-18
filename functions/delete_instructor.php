<?php
$db = require '../../config/database.php'; // Directly assign DB

header('Content-Type: application/json');

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data || !isset($data['id'])) {
        throw new Exception('Invalid input data');
    }

    $id = new MongoDB\BSON\ObjectId($data['id']);

    // Find the instructor
    $instructor = $db->instructors->findOne(['_id' => $id]);
    if (!$instructor) {
        throw new Exception('Instructor not found');
    }

    // Delete the instructor record
    $deleteInstructorResult = $db->instructors->deleteOne(['_id' => $id]);
    if ($deleteInstructorResult->getDeletedCount() === 0) {
        throw new Exception('Failed to delete instructor record');
    }

    // If associated user exists, deactivate instead of deleting
    if (isset($instructor->userId)) {
        $db->users->updateOne(
            ['_id' => $instructor->userId],
            ['$set' => [
                'status' => 'inactive',
                'updatedAt' => new MongoDB\BSON\UTCDateTime()
            ]]
        );
    }

    echo json_encode([
        'success' => true,
        'message' => 'Instructor deleted successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400); // Set proper status code
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
