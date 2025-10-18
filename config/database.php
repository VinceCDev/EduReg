<?php
require_once __DIR__ . '/../vendor/autoload.php';

$username = 'user_122403';
$password = '0322-1944_lspyu';
$cluster = 'cluster0.wuqyltk.mongodb.net';
$database = 'student_registration';

$uri = sprintf(
    'mongodb+srv://%s:%s@%s/%s?retryWrites=true&w=majority',
    urlencode($username),
    urlencode($password),
    $cluster,
    $database
);

try {
    $client = new MongoDB\Client($uri, [
        'connectTimeoutMS' => 5000,
        'socketTimeoutMS' => 5000,
        'serverSelectionTimeoutMS' => 5000
    ]);
    
    // Force connection attempt
    $client->listDatabases();
    
    return $client->selectDatabase($database);

} catch (Exception $e) {
    // For API usage, don't output HTML - just throw the exception
    throw new Exception("Database connection failed: " . $e->getMessage());
}

?>