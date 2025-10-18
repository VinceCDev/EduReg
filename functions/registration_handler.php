<?php
// Include the database connection
$db = require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $firstName = $_POST['first-name'] ?? '';
        $lastName = $_POST['last-name'] ?? '';
        $email = $_POST['email'] ?? '';
        $studentId = $_POST['student-id'] ?? '';
        $password = $_POST['password'] ?? '';
        
        // Validate required fields
        if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
            throw new Exception('All required fields must be filled');
        }
        
        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Current timestamp
        $currentTime = new MongoDB\BSON\UTCDateTime();
        
        // Prepare data for users collection (WITH status field)
        $userData = [
            'email' => $email,
            'password' => $hashedPassword,
            'role' => 'student',
            'status' => 'pending', // Added only to users collection
            'created_at' => $currentTime,
            'updated_at' => $currentTime
        ];
        
        // Prepare data for students collection (WITHOUT status field)
        $studentData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'student_id' => $studentId,
            'created_at' => $currentTime,
            'updated_at' => $currentTime
        ];
        
        // Insert into both collections
        $usersCollection = $db->selectCollection('users');
        $studentsCollection = $db->selectCollection('students');
        
        $userResult = $usersCollection->insertOne($userData);
        $studentResult = $studentsCollection->insertOne($studentData);
        
        // Success response
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful! Your account is pending approval.',
            'user_id' => (string)$userResult->getInsertedId(),
            'student_id' => (string)$studentResult->getInsertedId()
        ]);
        exit;
        
    } catch (Exception $e) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Registration failed: ' . $e->getMessage()
        ]);
        exit;
    }
}