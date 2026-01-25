<?php
/**
 * Authentication Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/JWTService.php';
require_once __DIR__ . '/../services/EmailService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AuthController {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function handleRequest($method, $action, $id) {
        switch ($action) {
            case 'register':
                if ($method === 'POST') $this->register();
                break;
            case 'login':
                if ($method === 'POST') $this->login();
                break;
            case 'me':
                if ($method === 'GET') $this->getCurrentUser();
                break;
            case 'forgot-password':
                if ($method === 'POST') $this->forgotPassword();
                break;
            case 'reset-password':
                if ($method === 'POST') $this->resetPassword();
                break;
            case 'logout':
                if ($method === 'POST') $this->logout();
                break;
            default:
                Response::notFound();
        }
    }

    /**
     * Register new user
     */
    private function register() {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate input
        $validator = new Validator($data);
        $validator->required('username')->min('username', 3)->max('username', 50)
                  ->required('email')->email('email')
                  ->required('password')->min('password', 6);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $username = Validator::sanitize($data['username']);
        $email = Validator::sanitize($data['email']);
        $password = $data['password'];

        // Check if user already exists
        $query = "SELECT id FROM users WHERE email = :email OR username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email, 'username' => $username]);

        if ($stmt->fetch()) {
            Response::error('User already exists with this email or username', 409);
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);

        // Insert user
        $query = "INSERT INTO users (username, email, password) VALUES (:username, :email, :password)";
        $stmt = $this->conn->prepare($query);
        
        try {
            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password' => $hashedPassword
            ]);

            $userId = $this->conn->lastInsertId();

            // Create user profile
            $query = "INSERT INTO user_profiles (user_id) VALUES (:user_id)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['user_id' => $userId]);

            // Send welcome email (disabled)
            // EmailService::sendWelcomeEmail($email, $username);

            // Generate token
            $token = JWTService::generate([
                'user_id' => $userId,
                'username' => $username,
                'email' => $email,
                'role' => 'user'
            ]);

            Response::success([
                'token' => $token,
                'user' => [
                    'id' => $userId,
                    'username' => $username,
                    'email' => $email,
                    'role' => 'user'
                ]
            ], 'Registration successful', 201);

        } catch (PDOException $e) {
            Response::serverError('Registration failed');
        }
    }

    /**
     * User login
     */
    private function login() {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate input
        $validator = new Validator($data);
        $validator->required('email')->email('email')
                  ->required('password');

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $email = Validator::sanitize($data['email']);
        $password = $data['password'];

        // Get user
        $query = "SELECT id, username, email, password, role FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            Response::error('Invalid credentials', 401);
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
     * Get current authenticated user
     */
    private function getCurrentUser() {
        AuthMiddleware::authenticate();
        $userId = AuthMiddleware::userId();

        $query = "SELECT u.id, u.username, u.email, u.role, u.created_at,
                         p.first_name, p.last_name, p.phone, p.avatar
                  FROM users u
                  LEFT JOIN user_profiles p ON u.id = p.user_id
                  WHERE u.id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['user_id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::notFound('User not found');
        }

        Response::success($user);
    }

    /**
     * Forgot password - send reset link
     */
    private function forgotPassword() {
        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('email')->email('email');

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $email = Validator::sanitize($data['email']);

        // Check if user exists
        $query = "SELECT id FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['email' => $email]);

        if (!$stmt->fetch()) {
            // Don't reveal if email exists
            Response::success(null, 'If email exists, reset link will be sent');
        }

        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Store token
        $query = "INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, :expires_at)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            'email' => $email,
            'token' => $token,
            'expires_at' => $expiresAt
        ]);

        // Send reset email (disabled)
        // $resetLink = FRONTEND_URL . '/reset-password.html?token=' . $token;
        // EmailService::sendPasswordReset($email, $resetLink);

        Response::success(null, 'If email exists, reset link will be sent');
    }

    /**
     * Reset password with token
     */
    private function resetPassword() {
        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('token')
                  ->required('password')->min('password', 6);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $token = $data['token'];
        $password = $data['password'];

        // Verify token
        $query = "SELECT email FROM password_resets 
                  WHERE token = :token AND expires_at > NOW() 
                  ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['token' => $token]);
        $reset = $stmt->fetch();

        if (!$reset) {
            Response::error('Invalid or expired token', 400);
        }

        // Update password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $query = "UPDATE users SET password = :password WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            'password' => $hashedPassword,
            'email' => $reset['email']
        ]);

        // Delete used token
        $query = "DELETE FROM password_resets WHERE token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(['token' => $token]);

        Response::success(null, 'Password reset successful');
    }

    /**
     * Logout (client-side token removal)
     */
    private function logout() {
        AuthMiddleware::authenticate();
        Response::success(null, 'Logout successful');
    }
}
