<?php
/**
 * PlantPulse API Entry Point
 */

// Load configuration
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/Response.php';
require_once __DIR__ . '/utils/Validator.php';

// Ensure we always output JSON
ob_start();

// Error handling
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    ob_clean(); // Clear any output buffer
    if (APP_ENV === 'development') {
        Response::serverError("Error: $errstr in $errfile on line $errline");
    } else {
        Response::serverError('An error occurred');
    }
});

set_exception_handler(function($exception) {
    ob_clean(); // Clear any output buffer
    if (APP_ENV === 'development') {
        Response::serverError($exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine());
    } else {
        Response::serverError('An error occurred');
    }
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        if (APP_ENV === 'development') {
            Response::serverError("Fatal Error: {$error['message']} in {$error['file']} on line {$error['line']}");
        } else {
            Response::serverError('A fatal error occurred');
        }
    }
});

// Get request method and URI
$method = $_SERVER['REQUEST_METHOD'];

// Try to get URI from different sources
$uri = '';

// First, try from .htaccess rewrite
if (isset($_GET['request'])) {
    $uri = $_GET['request'];
}
// If not, try from REQUEST_URI (direct access)
elseif (isset($_SERVER['REQUEST_URI'])) {
    $requestUri = $_SERVER['REQUEST_URI'];
    // Remove script name and query string
    $scriptName = dirname($_SERVER['SCRIPT_NAME']);
    $uri = str_replace($scriptName, '', $requestUri);
    $uri = strtok($uri, '?');
}

// Remove query string and trailing slash
$uri = strtok($uri, '?');
$uri = trim($uri, '/');

// Debug logging in development
if (APP_ENV === 'development') {
    error_log("API Request - Method: $method, URI: $uri, REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'not set'));
}

// Split URI into parts
$uriParts = explode('/', $uri);

// API routing
if (empty($uri) || $uriParts[0] !== 'api') {
    if (APP_ENV === 'development') {
        Response::error("Invalid API endpoint. Received URI: '$uri'. Expected format: 'api/resource/action'. Full REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'not set'), 404);
    } else {
        Response::notFound('Invalid API endpoint');
    }
}

// Remove 'api' from parts
array_shift($uriParts);

// Get resource and action
$resource = $uriParts[0] ?? '';
$action = $uriParts[1] ?? '';
$id = $uriParts[2] ?? null;

// For admin routes, handle action and ID properly
if ($resource === 'admin') {
    if (count($uriParts) >= 2) {
        $action = $uriParts[1];
        // Check if there's an ID (numeric) or sub-action
        if (isset($uriParts[2])) {
            if (is_numeric($uriParts[2])) {
                $id = $uriParts[2];
            } else {
                // It's a sub-action like 'orders/recent'
                $action = implode('/', array_slice($uriParts, 1));
                $id = null;
            }
        }
    }
}

// For users routes, handle /users/{id}/profile
if ($resource === 'users' && count($uriParts) >= 3) {
    $action = $uriParts[1]; // user ID
    $id = $uriParts[2]; // 'profile'
}

// Route to appropriate controller
try {
    switch ($resource) {
        case 'auth':
            require_once __DIR__ . '/controllers/AuthController.php';
            $controller = new AuthController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'plants':
            require_once __DIR__ . '/controllers/PlantController.php';
            $controller = new PlantController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'plant-doctor':
            require_once __DIR__ . '/controllers/PlantDoctorController.php';
            $controller = new PlantDoctorController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'cart':
            require_once __DIR__ . '/controllers/CartController.php';
            $controller = new CartController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'wishlist':
            require_once __DIR__ . '/controllers/WishlistController.php';
            $controller = new WishlistController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'orders':
            require_once __DIR__ . '/controllers/OrderController.php';
            $controller = new OrderController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'reviews':
            require_once __DIR__ . '/controllers/ReviewController.php';
            $controller = new ReviewController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'profile':
            require_once __DIR__ . '/controllers/ProfileController.php';
            $controller = new ProfileController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'admin':
            require_once __DIR__ . '/controllers/AdminController.php';
            $controller = new AdminController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'consultations':
            require_once __DIR__ . '/controllers/ConsultationController.php';
            $controller = new ConsultationController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'upload':
            require_once __DIR__ . '/controllers/UploadController.php';
            $controller = new UploadController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'otp':
            require_once __DIR__ . '/controllers/OTPController.php';
            $controller = new OTPController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'reviews':
            require_once __DIR__ . '/controllers/ReviewController.php';
            $controller = new ReviewController();
            $controller->handleRequest($method, $action, $id);
            break;

        case 'users':
            require_once __DIR__ . '/controllers/UserController.php';
            $controller = new UserController();
            $controller->handleRequest($method, $action, $id);
            break;

        default:
            Response::notFound('Resource not found');
    }
} catch (Exception $e) {
    if (APP_ENV === 'development') {
        Response::serverError($e->getMessage());
    } else {
        Response::serverError('An error occurred');
    }
}
