<?php
/**
 * User Controller - Profile Management
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';

class UserController {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function handleRequest($method, $action, $id) {
        AuthMiddleware::authenticate();

        // $action is the user ID, $id is 'profile'
        // URL: /api/users/{userId}/profile
        if (is_numeric($action) && $id === 'profile') {
            $userId = $action;
            if ($method === 'GET') {
                $this->getProfile($userId);
            } elseif ($method === 'PUT') {
                $this->updateProfile($userId);
            }
            return;
        }

        Response::notFound('Invalid user endpoint');
    }

    /**
     * Get user profile
     */
    private function getProfile($userId) {
        try {
            $currentUserId = AuthMiddleware::userId();
            
            // Users can only view their own profile
            if ($currentUserId != $userId) {
                Response::error('Unauthorized', 403);
            }

            $query = "SELECT u.id, u.username, u.email, u.role, u.created_at,
                             p.first_name, p.last_name, p.phone,
                             p.address, p.city, p.state, p.postal_code, p.country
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
        } catch (Exception $e) {
            error_log('Error in getProfile: ' . $e->getMessage());
            Response::serverError('Failed to fetch profile');
        }
    }

    /**
     * Update user profile
     */
    private function updateProfile($userId) {
        try {
            $currentUserId = AuthMiddleware::userId();
            
            // Users can only update their own profile
            if ($currentUserId != $userId) {
                Response::error('Unauthorized', 403);
            }

            $data = json_decode(file_get_contents('php://input'), true);

            $this->conn->beginTransaction();

            // Update users table
            if (isset($data['username']) || isset($data['email'])) {
                $updates = [];
                $params = ['user_id' => $userId];

                if (isset($data['username'])) {
                    $updates[] = "username = :username";
                    $params['username'] = $data['username'];
                }

                if (isset($data['email'])) {
                    // Check if email already exists
                    $checkQuery = "SELECT id FROM users WHERE email = :email AND id != :user_id";
                    $checkStmt = $this->conn->prepare($checkQuery);
                    $checkStmt->execute(['email' => $data['email'], 'user_id' => $userId]);
                    
                    if ($checkStmt->fetch()) {
                        Response::error('Email already exists', 400);
                    }

                    $updates[] = "email = :email";
                    $params['email'] = $data['email'];
                }

                if (!empty($updates)) {
                    $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = :user_id";
                    $stmt = $this->conn->prepare($query);
                    $stmt->execute($params);
                }
            }

            // Update user_profiles table
            $profileFields = ['first_name', 'last_name', 'phone', 'address', 'city', 'state', 'postal_code', 'country'];
            $profileUpdates = [];
            $profileParams = ['user_id' => $userId];

            foreach ($profileFields as $field) {
                if (isset($data[$field])) {
                    $profileUpdates[] = "$field = :$field";
                    $profileParams[$field] = $data[$field];
                }
            }

            if (!empty($profileUpdates)) {
                // Check if profile exists
                $checkQuery = "SELECT profile_id FROM user_profiles WHERE user_id = :user_id";
                $checkStmt = $this->conn->prepare($checkQuery);
                $checkStmt->execute(['user_id' => $userId]);
                
                if ($checkStmt->fetch()) {
                    // Update existing profile
                    $query = "UPDATE user_profiles SET " . implode(', ', $profileUpdates) . " WHERE user_id = :user_id";
                } else {
                    // Insert new profile
                    $fields = array_keys($profileParams);
                    $placeholders = array_map(function($f) { return ":$f"; }, $fields);
                    $query = "INSERT INTO user_profiles (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                }
                
                $stmt = $this->conn->prepare($query);
                $stmt->execute($profileParams);
            }

            $this->conn->commit();
            Response::success(null, 'Profile updated successfully');
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log('Error in updateProfile: ' . $e->getMessage());
            Response::serverError('Failed to update profile: ' . $e->getMessage());
        }
    }
}
