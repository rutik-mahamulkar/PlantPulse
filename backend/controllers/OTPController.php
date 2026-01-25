<?php
/**
 * OTP Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/EmailService.php';
require_once __DIR__ . '/../services/JWTService.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class OTPController {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function handleRequest($method, $action, $id) {
        switch ($action) {
            case 'send':
                if ($method === 'POST') $this->sendOTP();
                break;
            case 'verify':
                if ($method === 'POST') $this->verifyOTP();
                break;
            case 'reset-password':
                if ($method === 'POST') $this->resetPassword();
                break;
            default:
                Response::notFound();
        }
    }

    /**
     * Send OTP to email
     */
    private function sendOTP() {
        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('email')->email('email');

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $email = Validator::sanitize($data['email']);

        // Check if user exists
        $query = "SELECT id, username FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Don't reveal if email exists
            Response::success(null, 'If email exists, OTP will be sent');
        }

        // Generate 6-digit OTP
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Delete old OTPs for this email
        $query = "DELETE FROM otp_verifications WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email]);

        // Store OTP
        $query = "INSERT INTO otp_verifications (email, otp, expires_at) VALUES (:email, :otp, :expires_at)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            'email' => $email,
            'otp' => $otp,
            'expires_at' => $expiresAt
        ]);

        // Send OTP email
        $subject = 'Your OTP Code - PlantPulse';
        $body = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h2 style='color: #2d5016;'>Your OTP Code</h2>
                <p>Hello {$user['username']},</p>
                <p>Your OTP code for login is:</p>
                <div style='background: #e8f5e9; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0;'>
                    <h1 style='color: #2d5016; font-size: 48px; letter-spacing: 8px; margin: 0;'>{$otp}</h1>
                </div>
                <p><strong>This OTP is valid for 10 minutes.</strong></p>
                <p>If you didn't request this, please ignore this email.</p>
                <p>Best regards,<br>PlantPulse Team</p>
            </div>
        </body>
        </html>
        ";

        EmailService::send($email, $subject, $body);

        Response::success(null, 'OTP sent to your email');
    }

    /**
     * Verify OTP and login
     */
    private function verifyOTP() {
        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('email')->email('email')
                  ->required('otp')->min('otp', 6)->max('otp', 6);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $email = Validator::sanitize($data['email']);
        $otp = $data['otp'];

        // Verify OTP
        $query = "SELECT * FROM otp_verifications 
                  WHERE email = :email AND otp = :otp AND expires_at > NOW() AND verified = FALSE
                  ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email, 'otp' => $otp]);
        $otpRecord = $stmt->fetch();

        if (!$otpRecord) {
            Response::error('Invalid or expired OTP', 400);
        }

        // Mark OTP as verified
        $query = "UPDATE otp_verifications SET verified = TRUE WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['id' => $otpRecord['id']]);

        // Get user
        $query = "SELECT id, username, email, role FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('User not found', 404);
        }

        // Generate token
        $token = JWTService::generate([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ]);

        Response::success([
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ], 'Login successful');
    }

    /**
     * Reset password with OTP
     */
    private function resetPassword() {
        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('email')->email('email')
                  ->required('otp')->min('otp', 6)->max('otp', 6)
                  ->required('password')->min('password', 6);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $email = Validator::sanitize($data['email']);
        $otp = $data['otp'];
        $password = $data['password'];

        // Verify OTP
        $query = "SELECT * FROM otp_verifications 
                  WHERE email = :email AND otp = :otp AND expires_at > NOW() AND verified = FALSE
                  ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email, 'otp' => $otp]);
        $otpRecord = $stmt->fetch();

        if (!$otpRecord) {
            Response::error('Invalid or expired OTP', 400);
        }

        // Mark OTP as verified
        $query = "UPDATE otp_verifications SET verified = TRUE WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['id' => $otpRecord['id']]);

        // Update password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $query = "UPDATE users SET password = :password WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            'password' => $hashedPassword,
            'email' => $email
        ]);

        Response::success(null, 'Password reset successful');
    }
}
