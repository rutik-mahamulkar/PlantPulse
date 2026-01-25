<?php
/**
 * Admin Authorization Middleware
 */

require_once __DIR__ . '/AuthMiddleware.php';

class AdminMiddleware {
    /**
     * Check if user is admin
     */
    public static function check() {
        AuthMiddleware::authenticate();

        $role = AuthMiddleware::userRole();

        if ($role !== 'admin') {
            Response::forbidden('Admin access required');
        }

        return true;
    }
}
