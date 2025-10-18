<?php
$db = require '../config/database.php';

try {
    header('Content-Type: application/json; charset=utf-8');

    // Check MongoDB connection
    $db->command(['ping' => 1]);

    // Fetch all courses
    $courses = $db->courses->find([], [
        'sort' => ['code' => 1]
    ]);

    $courseList = [];

    foreach ($courses as $course) {
        $courseList[] = [
            'id' => (string)$course->_id,
            'code' => (string)($course->code ?? ''),
            'name' => (string)($course->name ?? ''),
            'units' => (int)($course->units ?? 0),
            'schedules' => $course->schedules ?? [],
            'instructorId' => (string)($course->instructorId ?? ''),
            'status' => (string)($course->status ?? 'Active'),
            'semester' => (string)($course->semester ?? ''),
            'year' => (int)($course->year ?? 0),
            'program' => (string)($course->program ?? ''),
            'enrollmentStatus' => (string)($course->enrollmentStatus ?? 'Open')
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $courseList
    ], JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching courses: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
