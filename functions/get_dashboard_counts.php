<?php
// functions/get_dashboard_counts.php
header('Content-Type: application/json');
ob_start();
session_start();

require_once __DIR__ . '/../config/database.php';

try {
    // Fixed syntax error in the if statement - added missing parenthesis
    if (!isset($_SESSION['user'])) {
        throw new Exception('Unauthorized', 401);
    }

    $database = include __DIR__ . '/../config/database.php';

    // Get student counts
    $totalStudents = $database->students->countDocuments();
    $today = new MongoDB\BSON\UTCDateTime(strtotime('today') * 1000);
    $newStudentsToday = $database->students->countDocuments([
        'createdAt' => ['$gte' => $today],
        'status' => 'Active'
    ]);

    // Get faculty count
    $totalFaculty = $database->instructors->countDocuments();

    // Get course counts by semester
    $semesterCounts = [
        '1st Semester' => $database->courses->countDocuments(['semester' => '1st Semester']),
        '2nd Semester' => $database->courses->countDocuments(['semester' => '2nd Semester']),
        'Summer' => $database->courses->countDocuments(['semester' => 'Summer'])
    ];

    // Get approval counts
    $pendingApprovals = $database->students->countDocuments(['status' => 'Pending']);

    // Get monthly registration data
    $monthlyRegistrations = array_fill(0, 12, 0);
    $currentYear = date('Y');
    
    $pipeline = [
        [
            '$match' => [
                'createdAt' => [
                    '$gte' => new MongoDB\BSON\UTCDateTime(strtotime("$currentYear-01-01") * 1000),
                    '$lt' => new MongoDB\BSON\UTCDateTime(strtotime(($currentYear + 1) . "-01-01") * 1000)
                ]
            ]
        ],
        [
            '$group' => [
                '_id' => ['$month' => '$createdAt'],
                'count' => ['$sum' => 1]
            ]
        ]
    ];
    
    $monthlyData = $database->students->aggregate($pipeline)->toArray();
    
    foreach ($monthlyData as $data) {
        $monthIndex = $data['_id'] - 1; // Convert to 0-based index
        if ($monthIndex >= 0 && $monthIndex < 12) {
            $monthlyRegistrations[$monthIndex] = $data['count'];
        }
    }

    ob_clean();
    echo json_encode([
        'success' => true,
        'data' => [
            'totalStudents' => $totalStudents,
            'newStudentsToday' => $newStudentsToday,
            'totalFaculty' => $totalFaculty,
            'semesterCounts' => $semesterCounts,
            'pendingApprovals' => $pendingApprovals,
            'monthlyRegistrations' => $monthlyRegistrations
        ]
    ], JSON_NUMERIC_CHECK); // Added JSON_NUMERIC_CHECK to ensure numbers stay as numbers
} catch (Exception $e) {
    ob_clean();
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
exit;