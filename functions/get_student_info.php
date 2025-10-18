<?php
header('Content-Type: application/json');
ob_start(); // Start output buffering
session_start();

require_once __DIR__ . '/../config/database.php';

function getStudentInfo($email) {
    try {
        $database = include __DIR__ . '/../config/database.php';
        $studentsCollection = $database->students;

        $student = $studentsCollection->findOne(['email' => $email]);

        if (!$student) {
            throw new Exception('Student not found', 404);
        }

        return [
            'id' => (string)$student['_id'],
            'studentId' => $student['studentId'],
            'fullName' => $student['firstName'] . ' ' . 
                         ($student['middleName'] ? $student['middleName'] . ' ' : '') . 
                         $student['lastName'],
            'firstName' => $student['firstName'],
            'lastName' => $student['lastName'],
            'phone' => $student['phone'],
            'college' => $student['college'],
            'program' => $student['program'],
            'yearLevel' => $student['yearLevel'],
            'email' => $student['email'],
            'enrollmentStatus' => $student['enrollmentStatus'],
            'birthDate' => $student['birthDate'],
            'gender' => $student['gender'],
            'address' => $student['address'],
            'admissionDate' => $student['admissionDate'],
            'status' => $student['status']
        ];
    } catch (Exception $e) {
        error_log("Error fetching student info: " . $e->getMessage());
        throw $e;
    }
}

try {
    if (!isset($_SESSION['user']) || empty($_SESSION['user']['email'])) {
        throw new Exception('Unauthorized', 401);
    }

    $studentInfo = getStudentInfo($_SESSION['user']['email']);

    if (!$studentInfo) {
        throw new Exception('Student not found', 404);
    }

    ob_clean(); // Clear any previous output
    echo json_encode($studentInfo);
} catch (Exception $e) {
    ob_clean();
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['error' => $e->getMessage()]);
}
exit;