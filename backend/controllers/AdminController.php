<?php
/**
 * Admin Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';

class AdminController {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function handleRequest($method, $action, $id) {
        // Verify admin authentication
        AuthMiddleware::authenticate();
        AuthMiddleware::requireAdmin();

        switch ($action) {
            case 'stats':
                if ($method === 'GET') $this->getDashboardStats();
                break;
            case 'users':
                if ($method === 'GET' && !$id) $this->getUsers();
                elseif ($method === 'GET' && $id) $this->getUserDetails($id);
                elseif ($method === 'PUT' && $id) $this->updateUser($id);
                elseif ($method === 'DELETE' && $id) $this->deleteUser($id);
                break;
            case 'orders':
                if ($method === 'GET' && !$id) $this->getAllOrders();
                elseif ($method === 'GET' && $id) $this->getOrderDetails($id);
                elseif ($method === 'PUT' && $id) $this->updateOrder($id);
                break;
            case 'plants':
                if ($method === 'POST') $this->createPlant();
                elseif ($method === 'PUT' && $id) $this->updatePlant($id);
                elseif ($method === 'DELETE' && $id) $this->deletePlant($id);
                break;
            case 'reviews':
                if ($method === 'GET') $this->getAllReviews();
                elseif ($method === 'DELETE' && $id) $this->deleteReview($id);
                break;
            case 'categories':
                if ($method === 'POST') $this->createCategory();
                elseif ($method === 'PUT' && $id) $this->updateCategory($id);
                elseif ($method === 'DELETE' && $id) $this->deleteCategory($id);
                break;
            case 'analytics':
                if ($method === 'GET') $this->getAnalytics();
                break;
            case 'chart-data':
                if ($method === 'GET') $this->getChartData();
                break;
            default:
                // Handle nested routes
                if (strpos($action, '/') !== false) {
                    $parts = explode('/', $action);
                    
                    if ($parts[0] === 'orders') {
                        if (isset($parts[1]) && $parts[1] === 'recent') {
                            $this->getRecentOrders();
                        } elseif (isset($parts[2])) {
                            if ($parts[2] === 'status') {
                                $this->updateOrderStatus($parts[1]);
                            } elseif ($parts[2] === 'payment') {
                                $this->updatePaymentStatus($parts[1]);
                            }
                        }
                    } elseif ($parts[0] === 'plants' && isset($parts[1]) && $parts[1] === 'low-stock') {
                        $this->getLowStockPlants();
                    } else {
                        Response::notFound('Invalid admin endpoint');
                    }
                } else {
                    Response::notFound('Invalid admin action');
                }
        }
    }

    /**
     * Get dashboard statistics
     */
    private function getDashboardStats() {
        try {
            $stats = [];

            // Total users
            $query = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
            $stmt = $this->conn->query($query);
            $stats['total_users'] = $stmt->fetch()['count'];

            // Total plants
            $query = "SELECT COUNT(*) as count FROM plants";
            $stmt = $this->conn->query($query);
            $stats['total_plants'] = $stmt->fetch()['count'];

            // Total orders
            $query = "SELECT COUNT(*) as count FROM orders";
            $stmt = $this->conn->query($query);
            $stats['total_orders'] = $stmt->fetch()['count'];

            // Total revenue
            $query = "SELECT COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE status != 'cancelled'";
            $stmt = $this->conn->query($query);
            $stats['total_revenue'] = $stmt->fetch()['revenue'];

            // Pending orders
            $query = "SELECT COUNT(*) as count FROM orders WHERE status = 'pending'";
            $stmt = $this->conn->query($query);
            $stats['pending_orders'] = $stmt->fetch()['count'];

            // Low stock plants
            $query = "SELECT COUNT(*) as count FROM plants WHERE quantity <= 10";
            $stmt = $this->conn->query($query);
            $stats['low_stock_plants'] = $stmt->fetch()['count'];

            Response::success($stats);
        } catch (Exception $e) {
            error_log('Error in getDashboardStats: ' . $e->getMessage());
            Response::serverError('Failed to fetch dashboard stats: ' . $e->getMessage());
        }
    }

    /**
     * Get all users
     */
    private function getUsers() {
        try {
            $query = "SELECT u.id, u.username, u.email, u.role, u.created_at,
                             p.first_name, p.last_name, p.phone,
                             p.address, p.city, p.state, p.postal_code, p.country,
                             COUNT(DISTINCT o.order_id) as order_count
                      FROM users u
                      LEFT JOIN user_profiles p ON u.id = p.user_id
                      LEFT JOIN orders o ON u.id = o.user_id
                      GROUP BY u.id, u.username, u.email, u.role, u.created_at, 
                               p.first_name, p.last_name, p.phone,
                               p.address, p.city, p.state, p.postal_code, p.country
                      ORDER BY u.id ASC";
            
            $stmt = $this->conn->query($query);
            $users = $stmt->fetchAll();

            Response::success($users);
        } catch (Exception $e) {
            error_log('Error in getUsers: ' . $e->getMessage());
            Response::serverError('Failed to fetch users: ' . $e->getMessage());
        }
    }

    /**
     * Get analytics data
     */
    private function getAnalytics() {
        try {
            $analytics = [];

            // Sales by month
            $query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
                             COUNT(*) as orders, 
                             SUM(total_amount) as revenue
                      FROM orders 
                      WHERE status != 'cancelled'
                      GROUP BY month
                      ORDER BY month DESC
                      LIMIT 12";
            $stmt = $this->conn->query($query);
            $analytics['monthly_sales'] = $stmt->fetchAll();

            // Top selling plants
            $query = "SELECT p.plant_id, p.plant_name, 
                             COUNT(oi.order_item_id) as times_ordered,
                             SUM(oi.quantity) as total_sold
                      FROM plants p
                      INNER JOIN order_items oi ON p.plant_id = oi.plant_id
                      GROUP BY p.plant_id
                      ORDER BY total_sold DESC
                      LIMIT 10";
            $stmt = $this->conn->query($query);
            $analytics['top_plants'] = $stmt->fetchAll();

            Response::success($analytics);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch analytics');
        }
    }

    /**
     * Get chart data for dashboard
     */
    private function getChartData() {
        try {
            $chartData = [];

            // Monthly revenue (last 6 months)
            $query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
                             DATE_FORMAT(created_at, '%b') as month_name,
                             COALESCE(SUM(total_amount), 0) as revenue,
                             COUNT(*) as order_count
                      FROM orders 
                      WHERE status != 'cancelled' 
                      AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                      GROUP BY month, month_name
                      ORDER BY month ASC";
            $stmt = $this->conn->query($query);
            $chartData['monthly_revenue'] = $stmt->fetchAll();

            // Order status distribution
            $query = "SELECT status, COUNT(*) as count FROM orders GROUP BY status";
            $stmt = $this->conn->query($query);
            $chartData['order_status'] = $stmt->fetchAll();

            // Category-wise plant count (inventory)
            $query = "SELECT c.name as category_name, 
                             COUNT(p.plant_id) as plant_count,
                             COALESCE(SUM(p.quantity), 0) as total_stock,
                             COALESCE(SUM(p.price * p.quantity), 0) as inventory_value
                      FROM plant_categories c
                      LEFT JOIN plants p ON c.category_id = p.category_id
                      GROUP BY c.category_id, c.name
                      HAVING plant_count > 0
                      ORDER BY plant_count DESC";
            $stmt = $this->conn->query($query);
            $chartData['category_sales'] = $stmt->fetchAll();

            // Top sold plants from order_items
            $query = "SELECT p.plant_name, 
                             COALESCE(SUM(oi.quantity), 0) as total_sold,
                             COALESCE(SUM(oi.quantity * oi.price), 0) as revenue
                      FROM plants p
                      LEFT JOIN order_items oi ON p.plant_id = oi.plant_id
                      GROUP BY p.plant_id, p.plant_name
                      HAVING total_sold > 0
                      ORDER BY total_sold DESC
                      LIMIT 5";
            $stmt = $this->conn->query($query);
            $chartData['top_plants'] = $stmt->fetchAll();

            // Payment method distribution
            $query = "SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total
                      FROM orders 
                      WHERE status != 'cancelled'
                      GROUP BY payment_method";
            $stmt = $this->conn->query($query);
            $chartData['payment_methods'] = $stmt->fetchAll();

            Response::success($chartData);
        } catch (Exception $e) {
            error_log('Error in getChartData: ' . $e->getMessage());
            Response::serverError('Failed to fetch chart data: ' . $e->getMessage());
        }
    }

    /**
     * Get all orders
     */
    private function getAllOrders() {
        try {
            $query = "SELECT o.order_id, o.order_number, o.user_id, o.total_amount, o.payment_method, 
                             o.payment_status, o.status, o.shipping_address, o.notes,
                             o.delivery_date, o.created_at, o.updated_at,
                             o.payment_id, o.upi_transaction_id, o.upi_app, 
                             o.merchant_upi_id, o.payment_completed_at,
                             o.payment_approval_status, o.payment_rejection_reason,
                             o.payment_approved_at, o.payment_approved_by,
                             u.username, u.email
                      FROM orders o
                      JOIN users u ON o.user_id = u.id
                      ORDER BY o.created_at DESC";
            $stmt = $this->conn->query($query);
            $orders = $stmt->fetchAll();
            Response::success($orders);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch orders');
        }
    }

    /**
     * Get recent orders
     */
    private function getRecentOrders() {
        try {
            $query = "SELECT o.*, u.username
                      FROM orders o
                      JOIN users u ON o.user_id = u.id
                      ORDER BY o.created_at DESC
                      LIMIT 10";
            $stmt = $this->conn->query($query);
            $orders = $stmt->fetchAll();
            Response::success($orders);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch recent orders');
        }
    }

    /**
     * Get order details
     */
    private function getOrderDetails($orderId) {
        try {
            $query = "SELECT o.*, u.username, u.email
                      FROM orders o
                      JOIN users u ON o.user_id = u.id
                      WHERE o.order_id = :order_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['order_id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                Response::notFound('Order not found');
            }

            // Get order items
            $itemsQuery = "SELECT oi.*, p.plant_name
                          FROM order_items oi
                          JOIN plants p ON oi.plant_id = p.plant_id
                          WHERE oi.order_id = :order_id";
            $itemsStmt = $this->conn->prepare($itemsQuery);
            $itemsStmt->execute(['order_id' => $orderId]);
            $order['items'] = $itemsStmt->fetchAll();

            Response::success($order);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch order details');
        }
    }

    /**
     * Update order
     */
    private function updateOrder($orderId) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            $updates = [];
            $params = ['order_id' => $orderId];

            if (isset($data['status'])) {
                $updates[] = "status = :status";
                $params['status'] = $data['status'];
            }

            if (isset($data['payment_status'])) {
                $updates[] = "payment_status = :payment_status";
                $params['payment_status'] = $data['payment_status'];
            }

            if (empty($updates)) {
                Response::error('No fields to update', 400);
            }

            $query = "UPDATE orders SET " . implode(', ', $updates) . " WHERE order_id = :order_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);

            Response::success(null, 'Order updated successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to update order');
        }
    }

    /**
     * Update order status
     */
    private function updateOrderStatus($orderId) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['status'])) {
            Response::error('Status is required', 400);
        }

        try {
            $query = "UPDATE orders SET status = :status WHERE order_id = :order_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'status' => $data['status'],
                'order_id' => $orderId
            ]);
            Response::success(null, 'Order status updated');
        } catch (Exception $e) {
            Response::serverError('Failed to update order status');
        }
    }

    /**
     * Update payment status
     */
    private function updatePaymentStatus($orderId) {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['payment_status'])) {
            Response::error('Payment status is required', 400);
        }

        try {
            $query = "UPDATE orders SET payment_status = :payment_status WHERE order_id = :order_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'payment_status' => $data['payment_status'],
                'order_id' => $orderId
            ]);
            Response::success(null, 'Payment status updated');
        } catch (Exception $e) {
            Response::serverError('Failed to update payment status');
        }
    }

    /**
     * Get low stock plants
     */
    private function getLowStockPlants() {
        try {
            $query = "SELECT * FROM plants WHERE quantity <= 10 ORDER BY quantity ASC";
            $stmt = $this->conn->query($query);
            $plants = $stmt->fetchAll();
            Response::success($plants);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch low stock plants');
        }
    }

    /**
     * Create plant
     */
    private function createPlant() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['plant_name']) || !isset($data['price'])) {
            Response::error('Plant name and price are required', 400);
        }

        try {
            $query = "INSERT INTO plants (plant_name, scientific_name, category_id, price, quantity, description, image_url)
                      VALUES (:plant_name, :scientific_name, :category_id, :price, :quantity, :description, :image_url)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'plant_name' => $data['plant_name'],
                'scientific_name' => $data['scientific_name'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'price' => $data['price'],
                'quantity' => $data['quantity'] ?? 0,
                'description' => $data['description'] ?? null,
                'image_url' => $data['image_url'] ?? null
            ]);
            Response::success(['plant_id' => $this->conn->lastInsertId()], 'Plant created successfully', 201);
        } catch (Exception $e) {
            Response::serverError('Failed to create plant: ' . $e->getMessage());
        }
    }

    /**
     * Update plant
     */
    private function updatePlant($plantId) {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            $query = "UPDATE plants SET 
                      plant_name = :plant_name,
                      scientific_name = :scientific_name,
                      category_id = :category_id,
                      price = :price,
                      quantity = :quantity,
                      description = :description,
                      image_url = :image_url
                      WHERE plant_id = :plant_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'plant_name' => $data['plant_name'],
                'scientific_name' => $data['scientific_name'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'price' => $data['price'],
                'quantity' => $data['quantity'],
                'description' => $data['description'] ?? null,
                'image_url' => $data['image_url'] ?? null,
                'plant_id' => $plantId
            ]);
            Response::success(null, 'Plant updated successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to update plant: ' . $e->getMessage());
        }
    }

    /**
     * Delete plant
     */
    private function deletePlant($plantId) {
        try {
            $query = "DELETE FROM plants WHERE plant_id = :plant_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['plant_id' => $plantId]);
            Response::success(null, 'Plant deleted successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to delete plant');
        }
    }

    /**
     * Get all reviews
     */
    private function getAllReviews() {
        try {
            $query = "SELECT r.*, u.username, u.email, p.plant_name
                      FROM plant_reviews r
                      JOIN users u ON r.user_id = u.id
                      JOIN plants p ON r.plant_id = p.plant_id
                      ORDER BY r.review_id ASC";
            $stmt = $this->conn->query($query);
            $reviews = $stmt->fetchAll();
            Response::success($reviews);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch reviews');
        }
    }

    /**
     * Delete review
     */
    private function deleteReview($reviewId) {
        try {
            $query = "DELETE FROM plant_reviews WHERE review_id = :review_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['review_id' => $reviewId]);
            Response::success(null, 'Review deleted successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to delete review');
        }
    }

    /**
     * Create category
     */
    private function createCategory() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['name'])) {
            Response::error('Category name is required', 400);
        }

        try {
            $query = "INSERT INTO plant_categories (name, description) VALUES (:name, :description)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'name' => $data['name'],
                'description' => $data['description'] ?? null
            ]);
            Response::success(['category_id' => $this->conn->lastInsertId()], 'Category created successfully', 201);
        } catch (Exception $e) {
            Response::serverError('Failed to create category');
        }
    }

    /**
     * Update category
     */
    private function updateCategory($categoryId) {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            $query = "UPDATE plant_categories SET name = :name, description = :description WHERE category_id = :category_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'category_id' => $categoryId
            ]);
            Response::success(null, 'Category updated successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to update category');
        }
    }

    /**
     * Delete category
     */
    private function deleteCategory($categoryId) {
        try {
            $query = "DELETE FROM plant_categories WHERE category_id = :category_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['category_id' => $categoryId]);
            Response::success(null, 'Category deleted successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to delete category');
        }
    }

    /**
     * Get user details
     */
    private function getUserDetails($userId) {
        try {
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
            Response::serverError('Failed to fetch user details');
        }
    }

    /**
     * Update user
     */
    private function updateUser($userId) {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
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
            Response::success(null, 'User updated successfully');
        } catch (Exception $e) {
            $this->conn->rollBack();
            Response::serverError('Failed to update user: ' . $e->getMessage());
        }
    }

    /**
     * Delete user
     */
    private function deleteUser($userId) {
        try {
            // Check if user is admin
            $checkQuery = "SELECT role FROM users WHERE id = :user_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute(['user_id' => $userId]);
            $user = $checkStmt->fetch();

            if ($user && $user['role'] === 'admin') {
                Response::error('Cannot delete admin user', 403);
            }

            $query = "DELETE FROM users WHERE id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['user_id' => $userId]);
            Response::success(null, 'User deleted successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to delete user');
        }
    }
}
