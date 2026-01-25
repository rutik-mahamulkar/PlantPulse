<?php
/**
 * Cart Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';

class CartController {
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
                    $this->getCart();
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'add':
                if ($method === 'POST') {
                    $this->addToCart();
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'update':
                if ($method === 'PUT' && $id) {
                    $this->updateCartItem($id);
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'remove':
                if ($method === 'DELETE' && $id) {
                    $this->removeFromCart($id);
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'clear':
                if ($method === 'DELETE') {
                    $this->clearCart();
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            default:
                Response::notFound('Invalid cart endpoint');
        }
    }

    private function getCart() {
        try {
            $userId = AuthMiddleware::userId();

            $query = "SELECT c.*, p.plant_name, p.scientific_name, p.price, p.image_url, p.quantity as stock
                      FROM cart c
                      JOIN plants p ON c.plant_id = p.plant_id
                      WHERE c.user_id = :user_id
                      ORDER BY c.added_at DESC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute(['user_id' => $userId]);
            $cartItems = $stmt->fetchAll();

            // Calculate totals
            $subtotal = 0;
            foreach ($cartItems as &$item) {
                $item['total'] = $item['price'] * $item['quantity'];
                $subtotal += $item['total'];
            }

            Response::success([
                'items' => $cartItems,
                'subtotal' => $subtotal,
                'count' => count($cartItems)
            ]);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch cart');
        }
    }

    private function addToCart() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['plant_id']) || !isset($data['quantity'])) {
            Response::error('Plant ID and quantity are required', 400);
        }

        try {
            $userId = AuthMiddleware::userId();
            $plantId = $data['plant_id'];
            $quantity = $data['quantity'];

            // Check if item already exists in cart
            $checkQuery = "SELECT cart_id, quantity FROM cart WHERE user_id = :user_id AND plant_id = :plant_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute(['user_id' => $userId, 'plant_id' => $plantId]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                // Update quantity
                $newQuantity = $existing['quantity'] + $quantity;
                $updateQuery = "UPDATE cart SET quantity = :quantity WHERE cart_id = :cart_id";
                $updateStmt = $this->conn->prepare($updateQuery);
                $updateStmt->execute([
                    'quantity' => $newQuantity,
                    'cart_id' => $existing['cart_id']
                ]);
                Response::success(['cart_id' => $existing['cart_id']], 'Cart updated successfully');
            } else {
                // Insert new item
                $insertQuery = "INSERT INTO cart (user_id, plant_id, quantity) VALUES (:user_id, :plant_id, :quantity)";
                $insertStmt = $this->conn->prepare($insertQuery);
                $insertStmt->execute([
                    'user_id' => $userId,
                    'plant_id' => $plantId,
                    'quantity' => $quantity
                ]);
                Response::success(['cart_id' => $this->conn->lastInsertId()], 'Added to cart successfully', 201);
            }
        } catch (Exception $e) {
            Response::serverError('Failed to add to cart');
        }
    }

    private function updateCartItem($cartId) {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['quantity'])) {
            Response::error('Quantity is required', 400);
        }

        try {
            $userId = AuthMiddleware::userId();

            $query = "UPDATE cart SET quantity = :quantity WHERE cart_id = :cart_id AND user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'quantity' => $data['quantity'],
                'cart_id' => $cartId,
                'user_id' => $userId
            ]);

            Response::success(null, 'Cart updated successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to update cart');
        }
    }

    private function removeFromCart($cartId) {
        try {
            $userId = AuthMiddleware::userId();

            $query = "DELETE FROM cart WHERE cart_id = :cart_id AND user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'cart_id' => $cartId,
                'user_id' => $userId
            ]);

            Response::success(null, 'Item removed from cart');
        } catch (Exception $e) {
            Response::serverError('Failed to remove item');
        }
    }

    private function clearCart() {
        try {
            $userId = AuthMiddleware::userId();

            $query = "DELETE FROM cart WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['user_id' => $userId]);

            Response::success(null, 'Cart cleared successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to clear cart');
        }
    }
}
