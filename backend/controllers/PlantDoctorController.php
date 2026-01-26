<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class PlantDoctorController {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }
    
    public function handleRequest($method, $action, $id = null) {
        // Apply authentication middleware
        $authResult = AuthMiddleware::authenticate();
        if (!$authResult['success']) {
            return Response::unauthorized($authResult['message']);
        }
        
        switch ($method) {
            case 'POST':
                if ($action === 'diagnose') {
                    return $this->diagnosePlant();
                } elseif ($action === 'save-diagnosis') {
                    return $this->saveDiagnosis();
                }
                break;
            case 'GET':
                if ($action === 'history') {
                    return $this->getDiagnosisHistory();
                } elseif ($action === 'tips') {
                    return $this->getPlantCareTips();
                }
                break;
        }
        
        return Response::methodNotAllowed();
    }
    
    public function diagnosePlant() {
        try {
            // Check if image was uploaded
            if (!isset($_FILES['plant_image']) || $_FILES['plant_image']['error'] !== UPLOAD_ERR_OK) {
                return Response::badRequest('Please upload a plant image');
            }
            
            $file = $_FILES['plant_image'];
            
            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                return Response::badRequest('Only JPG, PNG, and WebP images are allowed');
            }
            
            // Validate file size (max 5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                return Response::badRequest('Image size must be less than 5MB');
            }
            
            // Create upload directory if it doesn't exist
            $uploadDir = __DIR__ . '/../uploads/plant-diagnosis/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'diagnosis_' . uniqid() . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                return Response::error('Failed to upload image');
            }
            
            // Get additional parameters
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $symptoms = $_POST['symptoms'] ?? '';
            $plantType = $_POST['plant_type'] ?? '';
            $environment = $_POST['environment'] ?? '';
            
            // Analyze the image and symptoms
            $diagnosis = $this->analyzeImage($filepath, $symptoms, $plantType, $environment);
            
            // Add image path to diagnosis
            $diagnosis['image_path'] = 'uploads/plant-diagnosis/' . $filename;
            
            return Response::success('Plant diagnosis completed', $diagnosis);
            
        } catch (Exception $e) {
            return Response::error('Diagnosis failed: ' . $e->getMessage());
        }
    }
    
    private function analyzeImage($imagePath, $symptoms, $plantType, $environment) {
        // Rule-based analysis system
        $diagnosis = [
            'confidence' => 0,
            'primary_issue' => '',
            'secondary_issues' => [],
            'severity' => 'mild',
            'treatments' => [],
            'prevention_tips' => [],
            'care_instructions' => []
        ];
        
        // Convert symptoms to lowercase for analysis
        $symptoms = strtolower($symptoms);
        $plantType = strtolower($plantType);
        $environment = strtolower($environment);
        
        // Analyze image properties (basic analysis)
        $imageAnalysis = $this->basicImageAnalysis($imagePath);
        
        // Rule-based diagnosis
        $this->applyDiagnosisRules($diagnosis, $symptoms, $plantType, $environment, $imageAnalysis);
        
        return $diagnosis;
    }
    
    private function basicImageAnalysis($imagePath) {
        $analysis = [
            'dominant_colors' => [],
            'brightness' => 0,
            'green_percentage' => 0
        ];
        
        try {
            // Get image info
            $imageInfo = getimagesize($imagePath);
            if (!$imageInfo) return $analysis;
            
            // Create image resource based on type
            switch ($imageInfo['mime']) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($imagePath);
                    break;
                case 'image/png':
                    $image = imagecreatefrompng($imagePath);
                    break;
                case 'image/webp':
                    $image = imagecreatefromwebp($imagePath);
                    break;
                default:
                    return $analysis;
            }
            
            if (!$image) return $analysis;
            
            // Resize for faster processing
            $width = imagesx($image);
            $height = imagesy($image);
            $newWidth = min(200, $width);
            $newHeight = min(200, $height);
            
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            
            // Analyze colors
            $colorCounts = [];
            $totalPixels = $newWidth * $newHeight;
            $greenPixels = 0;
            $totalBrightness = 0;
            
            for ($x = 0; $x < $newWidth; $x++) {
                for ($y = 0; $y < $newHeight; $y++) {
                    $rgb = imagecolorat($resized, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    
                    // Calculate brightness
                    $brightness = ($r + $g + $b) / 3;
                    $totalBrightness += $brightness;
                    
                    // Check if pixel is green-ish (healthy plant indicator)
                    if ($g > $r && $g > $b && $g > 100) {
                        $greenPixels++;
                    }
                    
                    // Categorize colors
                    if ($brightness < 85) {
                        $colorCounts['dark'] = ($colorCounts['dark'] ?? 0) + 1;
                    } elseif ($brightness > 170) {
                        $colorCounts['light'] = ($colorCounts['light'] ?? 0) + 1;
                    } else {
                        $colorCounts['medium'] = ($colorCounts['medium'] ?? 0) + 1;
                    }
                }
            }
            
            $analysis['brightness'] = $totalBrightness / $totalPixels;
            $analysis['green_percentage'] = ($greenPixels / $totalPixels) * 100;
            $analysis['dominant_colors'] = $colorCounts;
            
            // Clean up
            imagedestroy($image);
            imagedestroy($resized);
            
        } catch (Exception $e) {
            // Return default analysis if image processing fails
        }
        
        return $analysis;
    }
    
    private function applyDiagnosisRules(&$diagnosis, $symptoms, $plantType, $environment, $imageAnalysis) {
        $confidence = 0;
        $issues = [];
        $treatments = [];
        $prevention = [];
        $care = [];
        
        // Rule 1: Yellow leaves analysis
        if (strpos($symptoms, 'yellow') !== false || strpos($symptoms, 'yellowing') !== false) {
            if (strpos($symptoms, 'bottom') !== false || strpos($symptoms, 'lower') !== false) {
                $issues[] = 'Natural aging (lower leaves)';
                $treatments[] = 'Remove yellow leaves to redirect energy to healthy growth';
                $confidence += 20;
            } else {
                $issues[] = 'Overwatering or nutrient deficiency';
                $treatments[] = 'Reduce watering frequency and check soil drainage';
                $treatments[] = 'Consider adding balanced fertilizer';
                $confidence += 30;
            }
        }
        
        // Rule 2: Brown spots/leaves
        if (strpos($symptoms, 'brown') !== false || strpos($symptoms, 'spot') !== false) {
            if (strpos($symptoms, 'crispy') !== false || strpos($symptoms, 'dry') !== false) {
                $issues[] = 'Underwatering or low humidity';
                $treatments[] = 'Increase watering frequency gradually';
                $treatments[] = 'Increase humidity around the plant';
                $confidence += 35;
            } else {
                $issues[] = 'Fungal infection or overwatering';
                $treatments[] = 'Improve air circulation around the plant';
                $treatments[] = 'Remove affected leaves and reduce watering';
                $treatments[] = 'Apply fungicide if infection spreads';
                $confidence += 40;
            }
        }
        
        // Rule 3: Wilting analysis
        if (strpos($symptoms, 'wilt') !== false || strpos($symptoms, 'droop') !== false) {
            if (strpos($symptoms, 'soil') !== false && strpos($symptoms, 'dry') !== false) {
                $issues[] = 'Severe underwatering';
                $treatments[] = 'Water thoroughly until water drains from bottom';
                $treatments[] = 'Check soil moisture regularly';
                $confidence += 45;
            } else {
                $issues[] = 'Root rot from overwatering';
                $treatments[] = 'Check roots for black/mushy areas';
                $treatments[] = 'Repot in fresh, well-draining soil if needed';
                $confidence += 40;
            }
        }
        
        // Rule 4: Pest analysis
        if (strpos($symptoms, 'bug') !== false || strpos($symptoms, 'pest') !== false || 
            strpos($symptoms, 'hole') !== false || strpos($symptoms, 'eaten') !== false) {
            $issues[] = 'Pest infestation';
            $treatments[] = 'Inspect plant thoroughly for insects';
            $treatments[] = 'Spray with neem oil or insecticidal soap';
            $treatments[] = 'Isolate plant to prevent spread';
            $confidence += 50;
        }
        
        // Rule 5: Growth issues
        if (strpos($symptoms, 'slow') !== false || strpos($symptoms, 'not growing') !== false) {
            $issues[] = 'Insufficient light or nutrients';
            $treatments[] = 'Move to brighter location (indirect sunlight)';
            $treatments[] = 'Feed with balanced fertilizer during growing season';
            $confidence += 25;
        }
        
        // Rule 6: Image analysis integration
        if ($imageAnalysis['green_percentage'] < 30) {
            $issues[] = 'Low chlorophyll content (unhealthy plant)';
            $treatments[] = 'Ensure adequate light and nutrition';
            $confidence += 20;
        }
        
        if ($imageAnalysis['brightness'] < 50) {
            $issues[] = 'Possible lighting issues';
            $treatments[] = 'Increase light exposure gradually';
            $confidence += 15;
        }
        
        // Environment-based rules
        if (strpos($environment, 'indoor') !== false) {
            $prevention[] = 'Ensure adequate humidity (40-60%)';
            $prevention[] = 'Rotate plant weekly for even growth';
            $care[] = 'Check soil moisture before watering';
        }
        
        if (strpos($environment, 'outdoor') !== false) {
            $prevention[] = 'Protect from extreme weather';
            $prevention[] = 'Monitor for pests regularly';
            $care[] = 'Adjust watering based on season';
        }
        
        // Plant-specific care
        $this->addPlantSpecificCare($plantType, $care, $prevention);
        
        // Default diagnosis if no specific issues found
        if (empty($issues)) {
            $issues[] = 'General plant health check';
            $treatments[] = 'Continue current care routine';
            $treatments[] = 'Monitor for any changes';
            $confidence = 60;
        }
        
        // Determine severity
        $severity = 'mild';
        if ($confidence > 70 || count($issues) > 2) {
            $severity = 'severe';
        } elseif ($confidence > 40 || count($issues) > 1) {
            $severity = 'moderate';
        }
        
        // Update diagnosis
        $diagnosis['confidence'] = min($confidence, 95); // Cap at 95%
        $diagnosis['primary_issue'] = $issues[0] ?? 'No specific issues detected';
        $diagnosis['secondary_issues'] = array_slice($issues, 1);
        $diagnosis['severity'] = $severity;
        $diagnosis['treatments'] = array_unique($treatments);
        $diagnosis['prevention_tips'] = array_unique($prevention);
        $diagnosis['care_instructions'] = array_unique($care);
    }
    
    private function addPlantSpecificCare($plantType, &$care, &$prevention) {
        $plantCareGuide = [
            'succulent' => [
                'care' => ['Water only when soil is completely dry', 'Provide bright, indirect light'],
                'prevention' => ['Avoid overwatering', 'Ensure good drainage']
            ],
            'fern' => [
                'care' => ['Keep soil consistently moist', 'Provide high humidity'],
                'prevention' => ['Avoid direct sunlight', 'Mist regularly']
            ],
            'rose' => [
                'care' => ['Water at soil level, not leaves', 'Prune dead flowers regularly'],
                'prevention' => ['Ensure good air circulation', 'Apply mulch around base']
            ],
            'tomato' => [
                'care' => ['Water deeply but infrequently', 'Support with stakes or cages'],
                'prevention' => ['Rotate crops annually', 'Remove lower leaves touching soil']
            ]
        ];
        
        foreach ($plantCareGuide as $type => $guide) {
            if (strpos($plantType, $type) !== false) {
                $care = array_merge($care, $guide['care']);
                $prevention = array_merge($prevention, $guide['prevention']);
                break;
            }
        }
        
        // General care tips
        $care[] = 'Check plant weekly for changes';
        $care[] = 'Clean leaves gently to remove dust';
        $prevention[] = 'Quarantine new plants for 2 weeks';
        $prevention[] = 'Use clean tools when pruning';
    }
    
    public function saveDiagnosis() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                return Response::badRequest('Invalid input data');
            }
            
            $userId = AuthMiddleware::getCurrentUserId();
            
            $stmt = $this->conn->prepare("
                INSERT INTO plant_diagnoses (
                    user_id, image_path, symptoms, plant_type, environment,
                    primary_issue, secondary_issues, severity, confidence,
                    treatments, prevention_tips, care_instructions, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $userId,
                $input['image_path'] ?? '',
                $input['symptoms'] ?? '',
                $input['plant_type'] ?? '',
                $input['environment'] ?? '',
                $input['primary_issue'] ?? '',
                json_encode($input['secondary_issues'] ?? []),
                $input['severity'] ?? 'mild',
                $input['confidence'] ?? 0,
                json_encode($input['treatments'] ?? []),
                json_encode($input['prevention_tips'] ?? []),
                json_encode($input['care_instructions'] ?? [])
            ]);
            
            return Response::success('Diagnosis saved successfully');
            
        } catch (Exception $e) {
            return Response::error('Failed to save diagnosis: ' . $e->getMessage());
        }
    }
    
    public function getDiagnosisHistory() {
        try {
            $userId = AuthMiddleware::getCurrentUserId();
            
            $stmt = $this->conn->prepare("
                SELECT * FROM plant_diagnoses 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 20
            ");
            $stmt->execute([$userId]);
            $diagnoses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Parse JSON fields
            foreach ($diagnoses as &$diagnosis) {
                $diagnosis['secondary_issues'] = json_decode($diagnosis['secondary_issues'], true) ?: [];
                $diagnosis['treatments'] = json_decode($diagnosis['treatments'], true) ?: [];
                $diagnosis['prevention_tips'] = json_decode($diagnosis['prevention_tips'], true) ?: [];
                $diagnosis['care_instructions'] = json_decode($diagnosis['care_instructions'], true) ?: [];
            }
            
            return Response::success('Diagnosis history retrieved', $diagnoses);
            
        } catch (Exception $e) {
            return Response::error('Failed to get diagnosis history: ' . $e->getMessage());
        }
    }
    
    public function getPlantCareTips() {
        $tips = [
            'watering' => [
                'Check soil moisture before watering',
                'Water thoroughly until it drains from the bottom',
                'Most plants prefer to dry out slightly between waterings',
                'Use room temperature water',
                'Water in the morning for best absorption'
            ],
            'lighting' => [
                'Most houseplants prefer bright, indirect light',
                'Rotate plants weekly for even growth',
                'Move plants closer to windows in winter',
                'Use grow lights if natural light is insufficient',
                'Watch for signs of too much light (scorched leaves)'
            ],
            'humidity' => [
                'Most plants prefer 40-60% humidity',
                'Group plants together to increase humidity',
                'Use a humidifier in dry environments',
                'Place plants on pebble trays with water',
                'Mist plants that enjoy high humidity'
            ],
            'fertilizing' => [
                'Feed during growing season (spring/summer)',
                'Use diluted fertilizer to avoid burning roots',
                'Reduce or stop fertilizing in winter',
                'Choose fertilizer based on plant type',
                'Flush soil occasionally to prevent salt buildup'
            ],
            'general' => [
                'Inspect plants weekly for pests and diseases',
                'Clean leaves regularly to remove dust',
                'Prune dead or yellowing leaves promptly',
                'Repot when roots outgrow the container',
                'Quarantine new plants before introducing to collection'
            ]
        ];
        
        return Response::success('Plant care tips retrieved', $tips);
    }
}