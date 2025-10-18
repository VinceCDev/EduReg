<?php
$db = require '../config/database.php'; // ✅ This assigns $db

try {
    header('Content-Type: application/json; charset=utf-8');

    // Check MongoDB connection
    $db->command(['ping' => 1]);

    // Fetch instructors sorted by lastName
    $instructors = $db->instructors->find([], [
        'sort' => ['lastName' => 1]
    ]);

    $instructorList = [];

    foreach ($instructors as $instructor) {
        // Initialize degrees array
        $degrees = [];
        if (isset($instructor->degrees) && is_array($instructor->degrees)) {
            foreach ($instructor->degrees as $degree) {
                $degrees[] = [
                    'degree' => (string)($degree->degree ?? ''),
                    'institution' => (string)($degree->institution ?? ''),
                    'year' => (string)($degree->year ?? '')
                ];
            }
        }

        // Handle MongoDB date objects properly
        $birthDate = '';
        if (isset($instructor->birthDate)) {
            $birthDate = is_object($instructor->birthDate) && method_exists($instructor->birthDate, 'toDateTime')
                ? $instructor->birthDate->toDateTime()->format('Y-m-d')
                : (string)$instructor->birthDate;
        }

        $hireDate = '';
        if (isset($instructor->hireDate)) {
            $hireDate = is_object($instructor->hireDate) && method_exists($instructor->hireDate, 'toDateTime')
                ? $instructor->hireDate->toDateTime()->format('Y-m-d')
                : (string)$instructor->hireDate;
        }

        $instructorList[] = [
            'id' => (string)$instructor->_id,
            'instructorId' => (string)($instructor->instructorId ?? ''),
            'firstName' => (string)($instructor->firstName ?? ''),
            'middleName' => isset($instructor->middleName) ? (string)$instructor->middleName : null,
            'lastName' => (string)($instructor->lastName ?? ''),
            'email' => (string)($instructor->email ?? ''),
            'phone' => isset($instructor->phone) ? (string)$instructor->phone : null,
            'birthDate' => $birthDate,
            'gender' => (string)($instructor->gender ?? 'Male'),
            'address' => isset($instructor->address) ? (string)$instructor->address : null,
            'department' => (string)($instructor->department ?? ''),
            'position' => (string)($instructor->position ?? ''),
            'hireDate' => $hireDate,
            'status' => (string)($instructor->status ?? 'Active'),
            'degrees' => $degrees
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $instructorList
    ], JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching instructors: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>