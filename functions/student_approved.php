<?php 
require 'C:/xampp/htdocs/student_registration_system - Copy/config/database.php';

// Fetch all students data from MongoDB
try {
    $studentsCollection = $db->selectCollection('students');
    $usersCollection = $db->selectCollection('users');
    
    // Find all students with their user status
    $students = $studentsCollection->find();
    $studentsData = [];
    
    foreach ($students as $student) {
        $user = $usersCollection->findOne(['email' => $student['email']]);
        $studentsData[] = [
            'name' => ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''),
            'email' => $student['email'] ?? '',
            'student_id' => $student['student_id'] ?? 'N/A',
            'status' => $user['status'] ?? 'pending',
            'documents' => $student['documents_submitted'] ?? []
        ];
    }

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}