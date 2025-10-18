<?php
header('Content-Type: application/json');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get JSON input
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON input');
        }

        require __DIR__ . '/../config/database.php';
        $db = include __DIR__ . '/../config/database.php';

        $token = $data['token'] ?? '';
        $newPassword = $data['newPassword'] ?? '';
        $confirmPassword = $data['confirmPassword'] ?? '';

        // Validate inputs
        if (empty($token)) {
            throw new Exception('Token is required');
        }

        if (empty($newPassword)) {
            throw new Exception('New password is required');
        }

        if (strlen($newPassword) < 8) {
            throw new Exception('Password must be at least 8 characters long');
        }

        if ($newPassword !== $confirmPassword) {
            throw new Exception('Passwords do not match');
        }

        $usersCollection = $db->users;
        
        // Find user by token and check expiry
        $user = $usersCollection->findOne([
            'reset_token' => $token,
            'reset_token_expiry' => ['$gte' => new MongoDB\BSON\UTCDateTime()]
        ]);

        if (!$user) {
            throw new Exception('Invalid or expired token. Please request a new password reset.');
        }

        // Hash the new password using bcrypt (matches your existing format)
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        // Update user password and clear reset token
        $result = $usersCollection->updateOne(
            ['_id' => $user->_id],
            ['$set' => [
                'password' => $hashedPassword,
                'reset_token' => null,
                'reset_token_expiry' => null,
                'updatedAt' => new MongoDB\BSON\UTCDateTime()
            ]]
        );

        if ($result->getModifiedCount() === 0) {
            throw new Exception('Failed to update password');
        }

        // Send confirmation email
        require __DIR__ . '/../vendor/autoload.php';
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'allencristal12@gmail.com';
            $mail->Password   = 'ugwb vksz wjto zbwf';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('allencristal12@gmail.com', 'EduReg Support');
            $mail->addAddress($user->email);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Confirmation';
            $mail->Body = '
            <div style="font-family: \'Segoe UI\', Arial, sans-serif; max-width: 600px; margin: auto; padding: 0; background-color: #f8f9fa; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                <!-- Header -->
                <div style="background: linear-gradient(135deg, #5E35B1 0%, #3949AB 100%); color: white; padding: 25px; text-align: center;">
                    <h1 style="margin: 0; font-size: 24px; font-weight: 600;">Password Reset Confirmation</h1>
                    <div style="margin-top: 10px; font-size: 14px; opacity: 0.9;">
                        Account Security Notification
                    </div>
                </div>
                
                <!-- Content -->
                <div style="padding: 30px; background-color: white;">
                    <div style="text-align: center; margin-bottom: 25px;">
                        <div style="display: inline-block; background-color: #E8F5E9; border-radius: 50%; padding: 15px;">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M9 12L11 14L15 10M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="#2E7D32" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                    
                    <p style="font-size: 16px; line-height: 1.6; color: #424242; margin-bottom: 20px;">
                        Your password has been <strong style="color: #2E7D32;">successfully updated</strong>. You can now use your new password to access your account.
                    </p>
                    
                    <div style="background-color: #FFF8E1; border-left: 4px solid #FFC107; padding: 12px 15px; margin: 20px 0; border-radius: 0 4px 4px 0;">
                        <p style="font-size: 14px; line-height: 1.5; color: #5D4037; margin: 0;">
                            <strong>Important:</strong> If you didn\'t request this change, please contact our support team immediately.
                        </p>
                    </div>
                    
                    <div style="margin-top: 30px; font-size: 14px; color: #757575; text-align: center;">
                        <p style="margin: 5px 0;">This change was processed on:</p>
                        <p style="margin: 5px 0; font-weight: 600; color: #424242;">' . date('F j, Y \a\t g:i A') . '</p>
                    </div>
                </div>
                
                <!-- Footer -->
                <div style="padding: 15px; text-align: center; background-color: #f5f5f5; font-size: 12px; color: #9E9E9E;">
                    <p style="margin: 5px 0;">© ' . date('Y') . ' EduReg.Inc. All rights reserved.</p>
                    <p style="margin: 5px 0;">For assistance, contact <a href="mailto:edureg_support@gmail.com" style="color: #5E35B1; text-decoration: none;">edureg_support@gmail.com</a></p>
                </div>
            </div>
        ';

            $mail->send();
            
            echo json_encode([
                'success' => true,
                'message' => 'Your password has been successfully reset. You can now login with your new password.'
            ]);
            
        } catch (Exception $e) {
            // Even if email fails, password was still reset
            echo json_encode([
                'success' => true,
                'message' => 'Your password has been reset, but we couldn\'t send a confirmation email.'
            ]);
        }

    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}