<?php
/**
 * Authentication Middleware
 */

require_once __DIR__ . '/../services/JWTService.php';
require_once __DIR__ . '/../utils/Response.php';

class AuthMiddleware {
    /**
     * Verify JWT token and authenticate user
     */
    public static function authenticate() {
        $token = JWTService::extractToken();

        if (!$token) {
            Response::unauthorized('No token provided');
        }

        $payload = JWTService::verify($token);

        if (!$payload) {
            Response::unauthorized('Invalid or expired token');
        }

        // Store user data in global variable for access in controllers
        $GLOBALS['auth_user'] = $payload;

        return $payload;
    }

    /**
     * Get authenticated user data
     */
    public static function user() {
        return $GLOBALS['auth_user'] ?? null;
    }

    /**
     * Get authenticated user ID
     */
    public static function userId() {
        $user = self::user();
        return $user['user_id'] ?? null;
    }

    /**
     * Get authenticated user role
     */
    public static function userRole() {
        $user = self::user();
        return $user['role'] ?? null;
    }

    /**
     * Require admin role
     */
    public static function requireAdmin() {
        $role = self::userRole();
        
        if ($role !== 'admin') {
            Response::error('Admin access required', 403);
        }
    }
}
