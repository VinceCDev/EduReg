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
        require __DIR__ . '/../vendor/autoload.php'; // PHPMailer

        $db = include __DIR__ . '/../config/database.php';

        $email = trim($data['email'] ?? '');
        
        if (empty($email)) {
            throw new Exception('Email is required');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address');
        }

        $usersCollection = $db->users;
        $user = $usersCollection->findOne(['email' => $email]);

        if (!$user) {
            throw new Exception('No account found with that email');
        }

        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expiry = new MongoDB\BSON\UTCDateTime((time() + 3600) * 1000); // 1 hour

        // Update user document with token
        $usersCollection->updateOne(
            ['_id' => $user->_id],
            ['$set' => [
                'reset_token' => $token, 
                'reset_token_expiry' => $expiry
            ]]
        );

        // Send email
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
            $mail->addAddress($email);

            $resetLink = "http://localhost/edureg/reset_password.php?token=$token";

            $mail->isHTML(true);
            $mail->Subject = 'Reset Your Password';
            $mail->Body = '
            <div style="font-family: \'Inter\', -apple-system, BlinkMacSystemFont, sans-serif; max-width: 600px; margin: 0 auto; padding: 0; background-color: #f9fafb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e5e7eb;">
                <!-- Header -->
                <div style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); padding: 28px; text-align: center; color: white;">
                    <h1 style="margin: 0; font-size: 22px; font-weight: 600;">Reset Your Password</h1>
                    <div style="margin-top: 8px; font-size: 14px; opacity: 0.9;">
                        Secure your account
                    </div>
                </div>

                <!-- Content -->
                <div style="padding: 32px; background-color: white;">
                    <div style="text-align: center; margin-bottom: 24px;">
                        <div style="display: inline-block; background-color: #dbeafe; border-radius: 50%; padding: 16px; margin-bottom: 16px;">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21ZM16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11H16Z" stroke="#2563eb" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <p style="font-size: 16px; line-height: 1.5; color: #4b5563; margin-bottom: 24px;">
                            We received a request to reset your password. Click the button below to securely update your credentials.
                        </p>
                    </div>

                    <!-- Primary Action Button -->
                    <div style="text-align: center; margin: 24px 0;">
                        <a href="'.$resetLink.'" style="display: inline-block; padding: 12px 24px; background-color: #2563eb; color: white; text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: all 0.2s;">
                            Reset Password
                        </a>
                    </div>

                    <!-- Security Notice -->
                    <div style="background-color: #fef2f2; border-left: 4px solid #dc2626; padding: 12px 16px; border-radius: 0 6px 6px 0; margin: 24px 0;">
                        <p style="font-size: 14px; line-height: 1.5; color: #7f1d1d; margin: 0;">
                            <strong>Important:</strong> This link will expire in <strong>1 hour</strong>. If you didn\'t request this, please ignore this email or contact support immediately.
                        </p>
                    </div>

                    <!-- Additional Help -->
                    <div style="font-size: 14px; color: #6b7280; text-align: center; margin-top: 24px;">
                        <p style="margin: 4px 0;">Having trouble? Copy and paste this link in your browser:</p>
                        <p style="margin: 8px 0; word-break: break-all; color: #2563eb;">'.$resetLink.'</p>
                    </div>
                </div>

                <!-- Footer -->
                <div style="padding: 16px; text-align: center; background-color: #f3f4f6; font-size: 12px; color: #6b7280; border-top: 1px solid #e5e7eb;">
                    <p style="margin: 4px 0;">For your security, this link expires in 60 minutes.</p>
                    <p style="margin: 4px 0;">© '.date('Y').' EduReg.Inc. All rights reserved.</p>
                </div>
            </div>
            ';

            $mail->AltBody = "Reset your password by visiting this link: $resetLink";

            $mail->send();
            
            echo json_encode([
                'success' => true,
                'message' => 'Password reset link has been sent to your email.'
            ]);
            
        } catch (Exception $e) {
            throw new Exception("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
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
?>