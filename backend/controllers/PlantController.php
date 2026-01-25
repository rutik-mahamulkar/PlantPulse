<?php
/**
 * Plant Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class PlantController {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function handleRequest($method, $action, $id) {
        // Handle different actions
        if ($action === '' || $action === 'list') {
            if ($method === 'GET') {
                $this->getPlants();
            } else {
                Response::error('Method not allowed', 405);
            }
            return;
        }

        if ($action === 'categories') {
            if ($method === 'GET') {
                $this->getCategories();
            } else {
                Response::error('Method not allowed', 405);
            }
            return;
        }

        if ($action === 'create') {
            AuthMiddleware::authenticate();
            AuthMiddleware::requireAdmin();
            if ($method === 'POST') {
                $this->createPlant();
            } else {
                Response::error('Method not allowed', 405);
            }
            return;
        }

        // For update/delete, the ID is in $action, not $id
        if (is_numeric($action)) {
            if ($method === 'GET') {
                // GET plant details is public - no authentication required
                $this->getPlant($action);
            } elseif ($method === 'PUT') {
                // PUT requires admin access
                AuthMiddleware::authenticate();
                AuthMiddleware::requireAdmin();
                $this->updatePlant($action);
            } elseif ($method === 'DELETE') {
                // DELETE requires admin access
                AuthMiddleware::authenticate();
                AuthMiddleware::requireAdmin();
                $this->deletePlant($action);
            } else {
                Response::error('Method not allowed', 405);
            }
            return;
        }

        Response::notFound('Invalid plant endpoint');
    }

    /**
     * Get all plants
     */
    private function getPlants() {
        try {
            $query = "SELECT p.*, pc.name as category_name 
                      FROM plants p
                      LEFT JOIN plant_categories pc ON p.category_id = pc.category_id
                      ORDER BY p.plant_id ASC";
            
            $stmt = $this->conn->query($query);
            $plants = $stmt->fetchAll();

            Response::success($plants);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch plants');
        }
    }

    /**
     * Get all categories
     */
    public function getCategories() {
        try {
            $query = "SELECT * FROM plant_categories ORDER BY name";
            $stmt = $this->conn->query($query);
            $categories = $stmt->fetchAll();

            Response::success($categories);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch categories');
        }
    }

    /**
     * Get single plant
     */
    private function getPlant($id) {
        try {
            $query = "SELECT p.*, pc.name as category_name 
                      FROM plants p
                      LEFT JOIN plant_categories pc ON p.category_id = pc.category_id
                      WHERE p.plant_id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['id' => $id]);
            $plant = $stmt->fetch();

            if (!$plant) {
                Response::notFound('Plant not found');
            }

            Response::success($plant);
        } catch (Exception $e) {
            Response::serverError('Failed to fetch plant');
        }
    }

    /**
     * Create new plant
     */
    private function createPlant() {
        $data = json_decode(file_get_contents('php://input'), true);

        $validator = new Validator($data);
        $validator->required('plant_name')
                  ->required('price')
                  ->required('quantity');

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        try {
            $query = "INSERT INTO plants (
                        plant_name, scientific_name, category_id, price, quantity,
                        size, age, discount, sunlight, water_requirement, soil_type,
                        growth_rate, tags, images, description, care_instructions
                      ) VALUES (
                        :plant_name, :scientific_name, :category_id, :price, :quantity,
                        :size, :age, :discount, :sunlight, :water_requirement, :soil_type,
                        :growth_rate, :tags, :images, :description, :care_instructions
                      )";

            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'plant_name' => $data['plant_name'],
                'scientific_name' => $data['scientific_name'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'price' => $data['price'],
                'quantity' => $data['quantity'],
                'size' => $data['size'] ?? null,
                'age' => $data['age'] ?? null,
                'discount' => $data['discount'] ?? 0,
                'sunlight' => $data['sunlight'] ?? null,
                'water_requirement' => $data['water_requirement'] ?? null,
                'soil_type' => $data['soil_type'] ?? null,
                'growth_rate' => $data['growth_rate'] ?? null,
                'tags' => $data['tags'] ?? null,
                'images' => isset($data['images']) ? json_encode($data['images']) : null,
                'description' => $data['description'] ?? null,
                'care_instructions' => $data['care_instructions'] ?? null
            ]);

            $plantId = $this->conn->lastInsertId();

            Response::success(['plant_id' => $plantId], 'Plant created successfully', 201);
        } catch (Exception $e) {
            error_log('Plant creation error: ' . $e->getMessage());
            Response::serverError('Failed to create plant: ' . $e->getMessage());
        }
    }

    /**
     * Update plant
     */
    private function updatePlant($id) {
        $data = json_decode(file_get_contents('php://input'), true);

        try {
            $query = "UPDATE plants SET
                        plant_name = :plant_name,
                        scientific_name = :scientific_name,
                        category_id = :category_id,
                        price = :price,
                        quantity = :quantity,
                        size = :size,
                        age = :age,
                        discount = :discount,
                        sunlight = :sunlight,
                        water_requirement = :water_requirement,
                        soil_type = :soil_type,
                        growth_rate = :growth_rate,
                        mature_height = :mature_height,
                        mature_width = :mature_width,
                        hardiness_zone = :hardiness_zone,
                        seasonal_availability = :seasonal_availability,
                        tags = :tags,
                        images = :images,
                        description = :description,
                        care_instructions = :care_instructions
                      WHERE plant_id = :id";

            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                'id' => $id,
                'plant_name' => $data['plant_name'],
                'scientific_name' => $data['scientific_name'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'price' => $data['price'],
                'quantity' => $data['quantity'],
                'size' => $data['size'] ?? null,
                'age' => $data['age'] ?? null,
                'discount' => $data['discount'] ?? 0,
                'sunlight' => $data['sunlight'] ?? null,
                'water_requirement' => $data['water_requirement'] ?? null,
                'soil_type' => $data['soil_type'] ?? null,
                'growth_rate' => $data['growth_rate'] ?? null,
                'mature_height' => $data['mature_height'] ?? null,
                'mature_width' => $data['mature_width'] ?? null,
                'hardiness_zone' => $data['hardiness_zone'] ?? null,
                'seasonal_availability' => $data['seasonal_availability'] ?? null,
                'tags' => $data['tags'] ?? null,
                'images' => isset($data['images']) ? json_encode($data['images']) : null,
                'description' => $data['description'] ?? null,
                'care_instructions' => $data['care_instructions'] ?? null
            ]);

            Response::success(null, 'Plant updated successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to update plant');
        }
    }

    /**
     * Delete plant
     */
    private function deletePlant($id) {
        try {
            $query = "DELETE FROM plants WHERE plant_id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(['id' => $id]);

            Response::success(null, 'Plant deleted successfully');
        } catch (Exception $e) {
            Response::serverError('Failed to delete plant');
        }
    }
}
