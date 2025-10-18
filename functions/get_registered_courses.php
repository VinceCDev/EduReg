<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

session_start();

try {
    // Validate session
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
        throw new Exception('Unauthorized - Please login as student', 401);
    }

    // Get database connection
    $database = include __DIR__ . '/../config/database.php';
    $registrationsCollection = $database->registrations;
    $instructorsCollection = $database->instructors;

    // Get filter parameters from request
    $semester = $_GET['semester'] ?? null;
    $year = $_GET['year'] ?? null;
    $searchQuery = $_GET['search'] ?? null;

    // Build the base query
    $query = ['studentEmail' => $_SESSION['user']['email']];

    // Add semester filter if provided
    if ($semester) {
        $query['coursesDetails.semester'] = $semester;
    }

    // Add year filter if provided
    if ($year) {
        $query['coursesDetails.year'] = (int)$year;
    }

    // Add search filter if provided
    if ($searchQuery) {
        $query['$or'] = [
            ['coursesDetails.code' => new MongoDB\BSON\Regex($searchQuery, 'i')],
            ['coursesDetails.name' => new MongoDB\BSON\Regex($searchQuery, 'i')]
        ];
    }

    // Find all registrations for this student with coursesDetails
    $registrations = $registrationsCollection->find($query, [
        'sort' => ['registrationDate' => -1]
    ])->toArray();

    // Initialize totals
    $totalCourses = 0;
    $totalUnits = 0;
    $registeredCourses = [];

    // Get all unique instructor IDs from courseDetails
    $instructorObjectIds = [];
    foreach ($registrations as $reg) {
        if (!empty($reg['coursesDetails'])) {
            foreach ($reg['coursesDetails'] as $course) {
                // Count courses and sum units
                $totalCourses++;
                $totalUnits += (int)($course['units'] ?? 0);
                
                if (!empty($course['instructorId'])) {
                    try {
                        $instructorObjectIds[] = new MongoDB\BSON\ObjectId($course['instructorId']);
                    } catch (Exception $e) {
                        error_log("Invalid instructorId format: " . $course['instructorId']);
                    }
                }
            }
        }
    }

    // Pre-fetch all needed instructors by _id
    $instructors = [];
    if (!empty($instructorObjectIds)) {
        $instructorCursor = $instructorsCollection->find([
            '_id' => ['$in' => $instructorObjectIds]
        ]);

        foreach ($instructorCursor as $instructor) {
            $instructors[(string)$instructor['_id']] = $instructor;
        }
    }

    // Extract all registered courses with instructor details
    foreach ($registrations as $reg) {
        if (!empty($reg['coursesDetails'])) {
            foreach ($reg['coursesDetails'] as $course) {
                $courseData = $course;
                $instructorId = $course['instructorId'] ?? null;
                
                if ($instructorId && isset($instructors[$instructorId])) {
                    $instructor = $instructors[$instructorId];
                    $courseData['instructor'] = [
                        'fullName' => trim(($instructor['firstName'] ?? '') . ' ' . 
                                     ($instructor['middleName'] ?? '') . ' ' . 
                                     ($instructor['lastName'] ?? '')),
                        'department' => $instructor['department'] ?? '',
                        'email' => $instructor['email'] ?? ''
                    ];
                } else {
                    $courseData['instructor'] = [
                        'fullName' => 'Not Assigned',
                        'department' => '',
                        'email' => ''
                    ];
                }
                $registeredCourses[] = $courseData;
            }
        }
    }

    // Prepare response
    $response = [
        'success' => true,
        'registeredCourses' => $registeredCourses,
        'totalCourses' => $totalCourses,
        'totalUnits' => $totalUnits,
        'filterOptions' => [
            'semesters' => array_values(array_unique(array_column($registeredCourses, 'semester'))),
            'years' => array_values(array_unique(array_column($registeredCourses, 'year')))
        ]
    ];

    // Add debug info in development
    if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1') {
        $response['debug'] = [
            'query' => $query,
            'totalCourses' => $totalCourses,
            'totalUnits' => $totalUnits,
            'instructorsFound' => count($instructors)
        ];
    }

    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => $e->getTraceAsString()
    ]);
}