<?php
header('Content-Type: application/json');
session_start();

// Destroy the session
$_SESSION = array();
session_destroy();

// Clear session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// Return success response with redirect URL
echo json_encode([
    'success' => true,
    'redirect' => 'login.php'
]);
exit;
?>