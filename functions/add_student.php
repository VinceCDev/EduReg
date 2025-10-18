<?php
// functions/add_student.php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/email.php';
require __DIR__ . '/../vendor/autoload.php';

// Error handling configuration
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Ensure no output before headers
while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json');

/**
 * Generate HTML email template
 */
function generateEmailTemplate($firstName, $studentId, $email, $password, $loginUrl, $supportEmail) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');
            
            body {
                font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
                line-height: 1.6;
                color: #4a5568;
                background-color: #f7fafc;
                margin: 0;
                padding: 0;
            }
            
            .email-container {
                max-width: 600px;
                margin: 20px auto;
                background: white;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            }
            
            .email-header {
                background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                color: white;
                padding: 32px 20px;
                text-align: center;
                position: relative;
            }
            
            .email-header h1 {
                margin: 0;
                font-size: 24px;
                font-weight: 600;
            }
            
            .email-header p {
                margin: 8px 0 0;
                opacity: 0.9;
                font-size: 16px;
            }
            
            .email-body {
                padding: 32px;
            }
            
            .welcome-icon {
                display: inline-block;
                background-color: #dbeafe;
                border-radius: 50%;
                padding: 16px;
                margin-bottom: 16px;
            }
            
            .credentials-box {
                background-color: #f8fafc;
                border-radius: 8px;
                padding: 24px;
                margin: 24px 0;
                border: 1px solid #e2e8f0;
            }
            
            .credential-row {
                display: flex;
                margin-bottom: 12px;
                align-items: center;
            }
            
            .credential-label {
                font-weight: 500;
                color: #4a5568;
                min-width: 120px;
            }
            
            .credential-value {
                font-weight: 600;
                color: #1a202c;
            }
            
            .login-button {
                display: inline-block;
                background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                color: white;
                text-decoration: none;
                padding: 12px 24px;
                border-radius: 6px;
                font-weight: 500;
                color: white;
                margin: 16px 0;
                box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.3), 0 2px 4px -1px rgba(37, 99, 235, 0.06);
                transition: all 0.2s ease;
            }
            
            .login-button:hover {
                transform: translateY(-1px);
                box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.3), 0 4px 6px -2px rgba(37, 99, 235, 0.05);
            }
            
            .security-note {
                background-color: #fef2f2;
                border-left: 4px solid #dc2626;
                padding: 16px;
                border-radius: 0 6px 6px 0;
                margin: 24px 0;
            }
            
            .security-note p {
                margin: 0;
                color: #7f1d1d;
                font-size: 14px;
            }
            
            .email-footer {
                padding: 24px;
                text-align: center;
                background-color: #f7fafc;
                border-top: 1px solid #e2e8f0;
                font-size: 14px;
                color: #718096;
            }
            
            .footer-link {
                color: #2563eb;
                text-decoration: none;
            }
            
            @media (max-width: 480px) {
                .email-body {
                    padding: 24px;
                }
                
                .credential-row {
                    flex-direction: column;
                    align-items: flex-start;
                }
                
                .credential-label {
                    margin-bottom: 4px;
                }
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='email-header'>
                <h1>Welcome to EduReg, {$firstName}!</h1>
                <p>Your student account is ready</p>
            </div>
            
            <div class='email-body'>
                <div style='text-align: center;'>
                    <div class='welcome-icon'>
                        <svg width='40' height='40' viewBox='0 0 24 24' fill='none' xmlns='http://www.w3.org/2000/svg'>
                            <path d='M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z' stroke='#2563eb' stroke-width='2'/>
                            <path d='M8 14C8 14 9.5 16 12 16C14.5 16 16 14 16 14' stroke='#2563eb' stroke-width='2' stroke-linecap='round'/>
                            <path d='M9 9H9.01' stroke='#2563eb' stroke-width='2' stroke-linecap='round'/>
                            <path d='M15 9H15.01' stroke='#2563eb' stroke-width='2' stroke-linecap='round'/>
                        </svg>
                    </div>
                    <p style='font-size: 16px; line-height: 1.5;'>
                        Thank you for registering with EduReg. Below are your account credentials:
                    </p>
                </div>
                
                <div class='credentials-box'>
                    <div class='credential-row'>
                        <span class='credential-label'>Student ID:</span>
                        <span class='credential-value'>{$studentId}</span>
                    </div>
                    <div class='credential-row'>
                        <span class='credential-label'>Email:</span>
                        <span class='credential-value'>{$email}</span>
                    </div>
                    <div class='credential-row'>
                        <span class='credential-label'>Temporary Password:</span>
                        <span class='credential-value'>{$password}</span>
                    </div>
                </div>
                
                <div style='text-align: center;'>
                    <p style='margin-bottom: 16px;'>Click below to access your account:</p>
                    <a href='{$loginUrl}' class='login-button'>Login to Your Account</a>
                </div>
                
                <div class='security-note'>
                    <p>
                        <strong>Important Security Notice:</strong> This is a temporary password. 
                        Please change it immediately after your first login.
                    </p>
                </div>
                
                <p style='font-size: 14px; text-align: center; color: #718096;'>
                    If you didn't request this account, please contact our support team immediately at 
                    <a href='mailto:{$supportEmail}' class='footer-link'>{$supportEmail}</a>.
                </p>
            </div>
            
            <div class='email-footer'>
                <p>© " . date('Y') . " EduReg System. All rights reserved.</p>
                <p>
                    <a href='https://yourdomain.com' class='footer-link'>Visit our website</a> | 
                    <a href='https://yourdomain.com/privacy' class='footer-link'>Privacy Policy</a>
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Generate plain text version of email
 */
function generateTextEmail($firstName, $studentId, $email, $password, $loginUrl, $supportEmail) {
    return "
Welcome to EduReg, {$firstName}!

Your student account has been created successfully. Here are your login details:

Student ID: {$studentId}
Email: {$email}
Temporary Password: {$password}

Login to your account here: {$loginUrl}

IMPORTANT: This is a temporary password. Please change it immediately after your first login.

If you didn't request this account, please contact our support team immediately at {$supportEmail}.

© " . date('Y') . " EduReg System. All rights reserved.
";
}

/**
 * Send welcome email with credentials
 */
function sendWelcomeEmail($email, $firstName, $studentId, $password) {
    $config = require __DIR__ . '/../config/email.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port = $config['port'];

        // Recipients
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($email, $firstName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your EduReg Account Credentials';
        $mail->Body = generateEmailTemplate(
            $firstName,
            $studentId,
            $email,
            $password,
            $config['login_url'] ?? 'https://yourdomain.com/login',
            $config['support_email']
        );
        $mail->AltBody = generateTextEmail(
            $firstName,
            $studentId,
            $email,
            $password,
            $config['login_url'] ?? 'https://yourdomain.com/login',
            $config['support_email']
        );

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Email Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send JSON response
 */
function jsonResponse($success, $message = '', $data = []) {
    http_response_code($success ? 200 : 400);
    exit(json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_THROW_ON_ERROR));
}

try {
    // Verify request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Only POST requests are allowed');
    }

    // Get input data
    $input = file_get_contents('php://input');
    if (empty($input)) {
        jsonResponse(false, 'No input data received');
    }

    $data = json_decode($input, true, 512, JSON_THROW_ON_ERROR);
    
    // Validate data structure
    if (!isset($data['student'], $data['user'])) {
        jsonResponse(false, 'Invalid data structure');
    }

    // Process student data
    $studentData = $data['student'];
    $userData = $data['user'];

    // Validate required fields
    $required = [
        'student' => ['studentId', 'firstName', 'lastName', 'email', 'college', 'program', 'yearLevel'],
        'user' => ['email', 'password']
    ];

    $missing = [];
    foreach ($required['student'] as $field) {
        if (empty($studentData[$field])) {
            $missing[] = "student.$field";
        }
    }
    foreach ($required['user'] as $field) {
        if (empty($userData[$field])) {
            $missing[] = "user.$field";
        }
    }

    if (!empty($missing)) {
        jsonResponse(false, 'Missing required fields: ' . implode(', ', $missing));
    }

    // Validate email format
    if (!filter_var($studentData['email'], FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Invalid email format');
    }

    // Database operations
    $db = require __DIR__ . '/../config/database.php';
    if (!($db instanceof MongoDB\Database)) {
        throw new RuntimeException('Database connection failed');
    }

    // Check for existing records
    if ($db->students->findOne(['studentId' => $studentData['studentId']])) {
        jsonResponse(false, 'Student ID already exists');
    }

    if ($db->users->findOne(['email' => $userData['email']])) {
        jsonResponse(false, 'Email already registered');
    }

    // Create user account
    $userResult = $db->users->insertOne([
        'email' => $userData['email'],
        'password' => password_hash($userData['password'], PASSWORD_DEFAULT),
        'role' => 'student',
        'status' => 'active',
        'createdAt' => new MongoDB\BSON\UTCDateTime(),
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ]);

    if (!$userResult->getInsertedId()) {
        throw new RuntimeException('Failed to create user account');
    }

    // Create student record
    $studentResult = $db->students->insertOne([
        'userId' => $userResult->getInsertedId(),
        'studentId' => $studentData['studentId'],
        'firstName' => $studentData['firstName'],
        'middleName' => $studentData['middleName'] ?? null,
        'lastName' => $studentData['lastName'],
        'email' => $studentData['email'],
        'phone' => $studentData['phone'] ?? null,
        'birthDate' => $studentData['birthDate'] ?? null,
        'gender' => $studentData['gender'] ?? null,
        'address' => $studentData['address'] ?? null,
        'college' => $studentData['college'],
        'program' => $studentData['program'],
        'yearLevel' => $studentData['yearLevel'],
        'enrollmentStatus' => $studentData['enrollmentStatus'] ?? 'Regular',
        'admissionDate' => $studentData['admissionDate'] ?? null,
        'status' => $studentData['status'] ?? 'Active',
        'createdAt' => new MongoDB\BSON\UTCDateTime(),
        'updatedAt' => new MongoDB\BSON\UTCDateTime()
    ]);

    if (!$studentResult->getInsertedId()) {
        // Rollback user creation if student creation fails
        $db->users->deleteOne(['_id' => $userResult->getInsertedId()]);
        throw new RuntimeException('Failed to create student record');
    }

    // Send welcome email with credentials
    $emailSent = sendWelcomeEmail(
        $userData['email'],
        $studentData['firstName'],
        $studentData['studentId'],
        $userData['password']
    );

    if (!$emailSent) {
        error_log('Failed to send welcome email to: ' . $userData['email']);
        // Continue anyway since account was created successfully
    }

    jsonResponse(true, 'Student registered successfully', [
        'studentId' => (string)$studentResult->getInsertedId(),
        'emailSent' => $emailSent
    ]);

} catch (JsonException $e) {
    jsonResponse(false, 'Invalid JSON data');
} catch (MongoDB\Driver\Exception\Exception $e) {
    error_log('MongoDB Error: ' . $e->getMessage());
    jsonResponse(false, 'Database operation failed');
} catch (Exception $e) {
    error_log('System Error: ' . $e->getMessage());
    jsonResponse(false, 'An unexpected error occurred');
}