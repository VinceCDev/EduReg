<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

session_start();

// Basic sanitization function
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

try {
    // Validate session
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
        throw new Exception('Unauthorized - Please login as student', 401);
    }

    // Verify this is an AJAX request
    if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
        throw new Exception('Invalid request', 400);
    }

    // Get database connection
    $database = include __DIR__ . '/../config/database.php';
    $studentsCollection = $database->students;
    
    // Find student by email from session
    $student = $studentsCollection->findOne(['email' => $_SESSION['user']['email']]);
    
    if (!$student) {
        throw new Exception('Student record not found', 404);
    }

    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON input', 400);
    }
    
    // Validate course selection
    if (!isset($input['courseIds']) || !is_array($input['courseIds']) || count($input['courseIds']) === 0) {
        throw new Exception('Please select at least one course', 400);
    }

    // Sanitize course IDs
    $courseIds = array_map(function($id) {
        if (!preg_match('/^[a-f\d]{24}$/i', $id)) {
            throw new Exception('Invalid course ID format', 400);
        }
        return new MongoDB\BSON\ObjectId($id);
    }, $input['courseIds']);

    $registrationsCollection = $database->registrations;
    $coursesCollection = $database->courses;

    // Verify courses exist and get their details
    $courses = [];
    $totalUnits = 0;
    foreach ($courseIds as $courseId) {
        $course = $coursesCollection->findOne(['_id' => $courseId]);
        if (!$course) {
            throw new Exception("Course not found", 404);
        }
        $courses[] = $course;
        $totalUnits += (int)$course['units'];
    }

    // Check for schedule conflicts
    $timeSlots = [];
    foreach ($courses as $course) {
        if (!isset($course['schedules'])) continue;
        
        foreach ($course['schedules'] as $schedule) {
            $days = isset($schedule['days']) ? explode(',', $schedule['days']) : [];
            $timeRange = $schedule['time'] ?? '';
            
            foreach ($days as $day) {
                $day = trim($day);
                if (empty($day)) continue;
                
                $key = $day . $timeRange;
                if (isset($timeSlots[$key])) {
                    throw new Exception(
                        "Schedule conflict between {$course['code']} and {$timeSlots[$key]} " .
                        "on {$day} at {$timeRange}"
                    );
                }
                $timeSlots[$key] = $course['code'];
            }
        }
    }

    // Check maximum unit limit (example: 18 units)
    if ($totalUnits > 18) {
        throw new Exception("Maximum unit limit exceeded (18 units max). You selected {$totalUnits} units.", 400);
    }

    // Create registration record
    $registrationData = [
        'studentId' => $student->_id, // Using student ID from collection
        'studentEmail' => $_SESSION['user']['email'],
        'studentName' => $_SESSION['user']['name'] ?? 'Student',
        'courses' => $courseIds,
        'coursesDetails' => $courses,
        'registrationDate' => new MongoDB\BSON\UTCDateTime(),
        'status' => 'Pending',
        'semester' => $courses[0]['semester'] ?? '',
        'year' => $courses[0]['year'] ?? date('Y'),
        'totalUnits' => $totalUnits,
        'program' => $student->program ?? null // Adding student's program if available
    ];
    
    $result = $registrationsCollection->insertOne($registrationData);
    
    if (!$result->getInsertedId()) {
        throw new Exception('Failed to register courses', 500);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Registration submitted successfully',
        'registrationId' => (string)$result->getInsertedId(),
        'totalUnits' => $totalUnits
    ]);
    
} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'errorCode' => $e->getCode()
    ]);
}