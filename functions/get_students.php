<?php
header('Content-Type: application/json');
ob_start(); // Start output buffering
session_start();

require_once __DIR__ . '/../config/database.php';

function getAllStudents() {
    try {
        $database = include __DIR__ . '/../config/database.php';
        $studentsCollection = $database->students;

        // Find all students
        $students = $studentsCollection->find()->toArray();

        // Convert MongoDB objects to arrays
        $result = [];
        foreach ($students as $student) {
            $result[] = [
                'id' => (string)$student['_id'],
                'studentId' => $student['studentId'],
                'firstName' => $student['firstName'],
                'middleName' => $student['middleName'] ?? '',
                'lastName' => $student['lastName'],
                'email' => $student['email'],
                'phone' => $student['phone'] ?? '',
                'birthDate' => $student['birthDate'],
                'gender' => $student['gender'] ?? 'Male',
                'address' => $student['address'] ?? '',
                'college' => $student['college'],
                'program' => $student['program'],
                'yearLevel' => $student['yearLevel'],
                'enrollmentStatus' => $student['enrollmentStatus'] ?? 'Regular',
                'admissionDate' => $student['admissionDate'],
                'status' => $student['status'] ?? 'Active'
            ];
        }

        return $result;
    } catch (Exception $e) {
        error_log("Error fetching students: " . $e->getMessage());
        throw $e;
    }
}

try {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'administrator') {
        throw new Exception('Unauthorized', 401);
    }

    $students = getAllStudents();

    ob_clean(); // Clear any previous output
    echo json_encode([
        'success' => true,
        'data' => $students
    ]);
} catch (Exception $e) {
    ob_clean();
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
exit;