<?php
/**
 * Review Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';

class ReviewController {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function handleRequest($method, $action, $id) {
        switch ($action) {
            case '':
                if ($method === 'POST') {
                    AuthMiddleware::authenticate();
                    $this->createReview();
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'plant':
                if ($method === 'GET' && $id) {
                    $this->getPlantReviews($id);
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            case 'user':
                if ($method === 'GET') {
                    AuthMiddleware::authenticate();
                    $this->getUserReviews();
                } else {
                    Response::error('Method not allowed', 405);
                }
                break;

            default:
                if ($method === 'DELETE' && $action) {
                    AuthMiddleware::authenticate();
                    $this->deleteReview($action);
                } else {
                    Response::notFound('Invalid review endpoint');
                }
        }
    }

    private function getPlantReviews($plantId) {
        try {
            $query = "SELECT pr.*, u.username 
                      FROM plant_reviews pr
                      LEFT JOIN users u ON pr.user_id = u.id
                      WHERE pr.plant_id = :plant_id
                      ORDER BY pr.created_at DESC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute(['plant_id' => $plantId]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($reviews);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch reviews: ' . $e->getMessage());
        }
    }

    private function getUserReviews() {
        try {
            $userId = AuthMiddleware::userId();

            $query = "SELECT pr.*, p.plant_name 
                      FROM plant_reviews pr
                      JOIN plants p ON pr.plant_id = p.plant_id
                      WHERE pr.user_id = :user_id
                      ORDER BY pr.created_at DESC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute(['user_id' => $userId]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success($reviews);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch user reviews');
        }
    }

    private function createReview() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['plant_id']) || !isset($data['rating']) || !isset($data['review_text'])) {
            Response::error('Plant ID, rating, and review text are required', 400);
        }

        if ($data['rating'] < 1 || $data['rating'] > 5) {
            Response::error('Rating must be between 1 and 5', 400);
        }

        try {
            $userId = AuthMiddleware::userId();

            // Check if user already reviewed this plant
            $checkQuery = "SELECT review_id FROM plant_reviews 
                          WHERE user_id = :user_id AND plant_id = :plant_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute([
                'user_id' => $userId,
                'plant_id' => $data['plant_id']
            ]);

            if ($checkStmt->fetch()) {
                Response::error('You have already reviewed this plant', 400);
            }

            // Insert review
            $query = "INSERT INTO plant_reviews (user_id, plant_id, rating, review_text) 
                      VALUES (:user_id, :plant_id, :rating, :review_text)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'user_id' => $userId,
                'plant_id' => $data['plant_id'],
                'rating' => $data['rating'],
                'review_text' => $data['review_text']
            ]);

            Response::success([
                'review_id' => $this->conn->lastInsertId()
            ], 'Review submitted successfully', 201);

        } catch (Exception $e) {
            Response::serverError('Failed to submit review: ' . $e->getMessage());
        }
    }

    private function deleteReview($reviewId) {
        try {
            $userId = AuthMiddleware::userId();

            // Check if review belongs to user
            $checkQuery = "SELECT review_id FROM plant_reviews 
                          WHERE review_id = :review_id AND user_id = :user_id";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute([
                'review_id' => $reviewId,
                'user_id' => $userId
            ]);

            if (!$checkStmt->fetch()) {
                Response::error('Review not found or unauthorized', 404);
            }

            // Delete review
            $query = "DELETE FROM plant_reviews WHERE review_id = :review_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['review_id' => $reviewId]);

            Response::success(null, 'Review deleted successfully');

        } catch (Exception $e) {
            Response::serverError('Failed to delete review');
        }
    }
}
