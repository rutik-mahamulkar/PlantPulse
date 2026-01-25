<?php
/**
 * Order Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';

class OrderController {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function handleRequest($method, $action, $id) {
        AuthMiddleware::authenticate();

        switch ($action) {
            case '':
            case 'list':
                if ($method === 'GET') {
                    $this->getOrders();
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'create':
                if ($method === 'POST') {
                    $this->createOrder();
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'details':
                if ($method === 'GET' && $id) {
                    $this->getOrderDetails($id);
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'cancel':
                if ($method === 'PUT' && $id) {
                    $this->cancelOrder($id);
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'approve-payment':
                if ($method === 'PUT' && $id) {
                    $this->approvePayment($id);
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'reject-payment':
                if ($method === 'PUT' && $id) {
                    $this->rejectPayment($id);
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            default:
                Response::notFound('Invalid order endpoint');
        }
    }

    private function getOrders() {
        try {
            $userId = AuthMiddleware::userId();

            $query = "SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['user_id' => $userId]);
            $orders = $stmt->fetchAll();

            Response::success($orders);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch orders');
        }
    }

    private function createOrder() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['shipping_address']) || !isset($data['payment_method'])) {
            Response::error('Shipping address and payment method are required', 400);
        }

        try {
            $userId = AuthMiddleware::userId();

            // Get cart items
            $cartQuery = "SELECT c.*, p.plant_name, p.price, p.quantity as stock
                         FROM cart c
                         JOIN plants p ON c.plant_id = p.plant_id
                         WHERE c.user_id = :user_id";
            $cartStmt = $this->conn->prepare($cartQuery);
            $cartStmt->execute(['user_id' => $userId]);
            $cartItems = $cartStmt->fetchAll();

            if (empty($cartItems)) {
                Response::error('Cart is empty', 400);
            }

            // Validate stock
            foreach ($cartItems as $item) {
                if ($item['quantity'] > $item['stock']) {
                    Response::error("Insufficient stock for {$item['plant_name']}", 400);
                }
            }

            // Calculate total
            $totalAmount = 0;
            foreach ($cartItems as $item) {
                $totalAmount += $item['price'] * $item['quantity'];
            }

            // Generate order number
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

            // Begin transaction
            $this->conn->beginTransaction();

            // Determine payment status based on payment method
            if ($data['payment_method'] === 'cod') {
                $paymentApprovalStatus = 'approved';
                $paymentStatus = 'cod'; // Show COD instead of pending
            } else {
                $paymentApprovalStatus = 'pending';
                $paymentStatus = 'upi'; // Show UPI instead of pending
            }

            // Create order
            $orderQuery = "INSERT INTO orders (user_id, order_number, total_amount, shipping_address, payment_method, payment_status, payment_approval_status)
                          VALUES (:user_id, :order_number, :total_amount, :shipping_address, :payment_method, :payment_status, :payment_approval_status)";
            $orderStmt = $this->conn->prepare($orderQuery);
            $orderStmt->execute([
                'user_id' => $userId,
                'order_number' => $orderNumber,
                'total_amount' => $totalAmount,
                'shipping_address' => $data['shipping_address'],
                'payment_method' => $data['payment_method'],
                'payment_status' => $paymentStatus,
                'payment_approval_status' => $paymentApprovalStatus
            ]);

            $orderId = $this->conn->lastInsertId();

            // Create order items
            $itemQuery = "INSERT INTO order_items (order_id, plant_id, quantity, price, total)
                         VALUES (:order_id, :plant_id, :quantity, :price, :total)";
            $itemStmt = $this->conn->prepare($itemQuery);

            foreach ($cartItems as $item) {
                $itemTotal = $item['price'] * $item['quantity'];
                $itemStmt->execute([
                    'order_id' => $orderId,
                    'plant_id' => $item['plant_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $itemTotal
                ]);
            }

            // Clear cart
            $clearCartQuery = "DELETE FROM cart WHERE user_id = :user_id";
            $clearCartStmt = $this->conn->prepare($clearCartQuery);
            $clearCartStmt->execute(['user_id' => $userId]);

            // Commit transaction
            $this->conn->commit();

            // Send order confirmation email
            try {
                require_once __DIR__ . '/../services/EmailService.php';
                
                // Get user details
                $userQuery = "SELECT username, email FROM users WHERE id = :user_id";
                $userStmt = $this->conn->prepare($userQuery);
                $userStmt->execute(['user_id' => $userId]);
                $user = $userStmt->fetch();
                
                if ($user && $user['email']) {
                    // Prepare order data for email
                    $orderData = [
                        'order_id' => $orderNumber,
                        'customer_name' => $user['username'],
                        'total_amount' => $totalAmount,
                        'payment_method' => $data['payment_method'],
                        'shipping_address' => $data['shipping_address'],
                        'created_at' => date('Y-m-d H:i:s'),
                        'items' => []
                    ];
                    
                    // Add items to order data
                    foreach ($cartItems as $item) {
                        $orderData['items'][] = [
                            'plant_name' => $item['plant_name'],
                            'quantity' => $item['quantity'],
                            'price' => $item['price']
                        ];
                    }
                    
                    // Send appropriate email based on payment method
                    if ($data['payment_method'] === 'cod') {
                        $emailSent = EmailService::sendCODOrderConfirmation($user['email'], $orderData);
                        error_log('COD Order email sent to ' . $user['email'] . ': ' . ($emailSent ? 'Success' : 'Failed'));
                    } else {
                        $emailSent = EmailService::sendPaymentPendingEmail($user['email'], $orderData);
                        error_log('Payment pending email sent to ' . $user['email'] . ': ' . ($emailSent ? 'Success' : 'Failed'));
                    }
                } else {
                    error_log('Cannot send email: User email not found for user ID ' . $userId);
                }
            } catch (Exception $emailError) {
                // Log email error but don't fail the order
                error_log('Email sending exception: ' . $emailError->getMessage());
            }

            Response::success([
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'total_amount' => $totalAmount
            ], 'Order placed successfully', 201);

        } catch (Exception $e) {
            $this->conn->rollBack();
            Response::serverError('Failed to create order: ' . $e->getMessage());
        }
    }

    private function getOrderDetails($orderId) {
        try {
            $userId = AuthMiddleware::userId();

            // Get order
            $orderQuery = "SELECT * FROM orders WHERE order_id = :order_id AND user_id = :user_id";
            $orderStmt = $this->conn->prepare($orderQuery);
            $orderStmt->execute(['order_id' => $orderId, 'user_id' => $userId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                Response::notFound('Order not found');
            }

            // Get order items
            $itemsQuery = "SELECT oi.*, p.plant_name, p.scientific_name, p.image_url
                          FROM order_items oi
                          JOIN plants p ON oi.plant_id = p.plant_id
                          WHERE oi.order_id = :order_id";
            $itemsStmt = $this->conn->prepare($itemsQuery);
            $itemsStmt->execute(['order_id' => $orderId]);
            $items = $itemsStmt->fetchAll();

            $order['items'] = $items;

            Response::success($order);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch order details');
        }
    }

    private function cancelOrder($orderId) {
        try {
            $userId = AuthMiddleware::userId();

            // Check if order exists and belongs to user
            $checkQuery = "SELECT status FROM orders WHERE order_id = :order_id AND user_id = :user_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute(['order_id' => $orderId, 'user_id' => $userId]);
            $order = $checkStmt->fetch();

            if (!$order) {
                Response::notFound('Order not found');
            }

            if ($order['status'] === 'cancelled') {
                Response::error('Order already cancelled', 400);
            }

            if (in_array($order['status'], ['shipped', 'delivered'])) {
                Response::error('Cannot cancel order that has been shipped or delivered', 400);
            }

            // Update order status
            $updateQuery = "UPDATE orders SET status = 'cancelled' WHERE order_id = :order_id";
            $updateStmt = $this->conn->prepare($updateQuery);
            $updateStmt->execute(['order_id' => $orderId]);

            Response::success(null, 'Order cancelled successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to cancel order');
        }
    }

    private function approvePayment($orderId) {
        try {
            $adminId = AuthMiddleware::userId();
            $user = AuthMiddleware::user();

            // Check if user is admin
            if ($user['role'] !== 'admin') {
                Response::error('Unauthorized. Admin access required.', 403);
            }

            // Get order details
            $orderQuery = "SELECT o.*, u.username, u.email 
                          FROM orders o 
                          JOIN users u ON o.user_id = u.id 
                          WHERE o.order_id = :order_id";
            $orderStmt = $this->conn->prepare($orderQuery);
            $orderStmt->execute(['order_id' => $orderId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                Response::notFound('Order not found');
            }

            if ($order['payment_method'] !== 'online') {
                Response::error('Only online payments can be approved', 400);
            }

            // Check if payment_approval_status column exists
            if (!isset($order['payment_approval_status'])) {
                Response::error('Payment approval system not configured. Please run backend/add-payment-approval-column.php first.', 500);
            }

            if ($order['payment_approval_status'] === 'approved') {
                Response::error('Payment already approved', 400);
            }

            // Update payment approval status
            $updateQuery = "UPDATE orders 
                           SET payment_approval_status = 'approved',
                               payment_status = 'paid',
                               payment_approved_at = NOW(),
                               payment_approved_by = :admin_id,
                               payment_rejection_reason = NULL
                           WHERE order_id = :order_id";
            $updateStmt = $this->conn->prepare($updateQuery);
            $updateStmt->execute([
                'admin_id' => $adminId,
                'order_id' => $orderId
            ]);

            // Send approval email
            try {
                require_once __DIR__ . '/../services/EmailService.php';
                
                // Get order items
                $itemsQuery = "SELECT oi.*, p.plant_name 
                              FROM order_items oi 
                              JOIN plants p ON oi.plant_id = p.plant_id 
                              WHERE oi.order_id = :order_id";
                $itemsStmt = $this->conn->prepare($itemsQuery);
                $itemsStmt->execute(['order_id' => $orderId]);
                $items = $itemsStmt->fetchAll();

                $orderData = [
                    'order_id' => $order['order_number'],
                    'customer_name' => $order['username'],
                    'total_amount' => $order['total_amount'],
                    'payment_method' => $order['payment_method'],
                    'shipping_address' => $order['shipping_address'],
                    'created_at' => $order['created_at'],
                    'items' => []
                ];

                foreach ($items as $item) {
                    $orderData['items'][] = [
                        'plant_name' => $item['plant_name'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price']
                    ];
                }

                EmailService::sendPaymentApprovedEmail($order['email'], $orderData);
                error_log('Payment approval email sent to ' . $order['email']);
            } catch (Exception $emailError) {
                error_log('Email sending error: ' . $emailError->getMessage());
            }

            Response::success(null, 'Payment approved successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to approve payment: ' . $e->getMessage());
        }
    }

    private function rejectPayment($orderId) {
        try {
            $adminId = AuthMiddleware::userId();
            $user = AuthMiddleware::user();

            // Check if user is admin
            if ($user['role'] !== 'admin') {
                Response::error('Unauthorized. Admin access required.', 403);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $rejectionReason = $data['rejection_reason'] ?? 'Payment verification failed';

            if (empty(trim($rejectionReason))) {
                Response::error('Rejection reason is required', 400);
            }

            // Get order details
            $orderQuery = "SELECT o.*, u.username, u.email 
                          FROM orders o 
                          JOIN users u ON o.user_id = u.id 
                          WHERE o.order_id = :order_id";
            $orderStmt = $this->conn->prepare($orderQuery);
            $orderStmt->execute(['order_id' => $orderId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                Response::notFound('Order not found');
            }

            if ($order['payment_method'] !== 'online') {
                Response::error('Only online payments can be rejected', 400);
            }

            // Check if payment_approval_status column exists
            if (!isset($order['payment_approval_status'])) {
                Response::error('Payment approval system not configured. Please run backend/add-payment-approval-column.php first.', 500);
            }

            if ($order['payment_approval_status'] === 'rejected') {
                Response::error('Payment already rejected', 400);
            }

            // Update payment approval status
            $updateQuery = "UPDATE orders 
                           SET payment_approval_status = 'rejected',
                               payment_status = 'failed',
                               payment_rejection_reason = :rejection_reason,
                               payment_approved_at = NOW(),
                               payment_approved_by = :admin_id,
                               status = 'cancelled'
                           WHERE order_id = :order_id";
            $updateStmt = $this->conn->prepare($updateQuery);
            $updateStmt->execute([
                'rejection_reason' => $rejectionReason,
                'admin_id' => $adminId,
                'order_id' => $orderId
            ]);

            // Send rejection email
            try {
                require_once __DIR__ . '/../services/EmailService.php';

                $orderData = [
                    'order_id' => $order['order_number'],
                    'customer_name' => $order['username'],
                    'total_amount' => $order['total_amount'],
                    'payment_method' => $order['payment_method']
                ];

                EmailService::sendPaymentRejectedEmail($order['email'], $orderData, $rejectionReason);
                error_log('Payment rejection email sent to ' . $order['email']);
            } catch (Exception $emailError) {
                error_log('Email sending error: ' . $emailError->getMessage());
            }

            Response::success(null, 'Payment rejected successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to reject payment: ' . $e->getMessage());
        }
    }
}
