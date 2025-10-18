<?php
header('Content-Type: application/json');
ob_start(); // Start output buffering

require_once __DIR__ . '/../config/database.php';

try {
    $program = filter_input(INPUT_GET, 'program', FILTER_SANITIZE_STRING);
    if (empty($program)) {
        throw new Exception('Program parameter is required', 400);
    }

    $database = include __DIR__ . '/../config/database.php';
    $coursesCollection = $database->courses;
    $instructorsCollection = $database->instructors;

    $courses = $coursesCollection->find([
        'program' => $program,
        'enrollmentStatus' => 'Open',
        'status' => 'Active'
    ])->toArray();

    $result = array_map(function($course) use ($instructorsCollection) {
    $instructorName = 'TBA';
    
    if (!empty($course['instructorId'])) {
        $instructor = $instructorsCollection->findOne([
            '_id' => new MongoDB\BSON\ObjectId($course['instructorId'])
        ]);
        
        if ($instructor && isset($instructor['firstName'], $instructor['lastName'])) {
            // Concatenate full name (you can customize format)
            $instructorName = $instructor['firstName'] . 
                (!empty($instructor['middleName']) ? ' ' . $instructor['middleName'] : '') .
                ' ' . $instructor['lastName'];
        }
    }

    return [
        '_id' => (string)$course['_id'],
        'code' => $course['code'],
        'name' => $course['name'],
        'units' => $course['units'],
        'instructor' => $instructorName,
        'semester' => $course['semester'],
        'year' => $course['year'],
        'schedules' => $course['schedules'] ?? []
    ];
}, $courses);


    ob_clean(); // Clear any previous output
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Error fetching courses: " . $e->getMessage());
    ob_clean();
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['error' => $e->getMessage()]);
}
exit;
