-- Create plant_diagnoses table for AI Plant Doctor feature
CREATE TABLE IF NOT EXISTS plant_diagnoses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    image_path VARCHAR(255),
    symptoms TEXT,
    plant_type VARCHAR(100),
    environment VARCHAR(50),
    primary_issue VARCHAR(255),
    secondary_issues JSON,
    severity ENUM('mild', 'moderate', 'severe') DEFAULT 'mild',
    confidence DECIMAL(5,2) DEFAULT 0.00,
    treatments JSON,
    prevention_tips JSON,
    care_instructions JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
);

-- Add some sample plant care data
INSERT INTO plant_diagnoses (user_id, plant_type, primary_issue, severity, confidence, treatments, prevention_tips, care_instructions, created_at) 
VALUES 
(1, 'Rose', 'Fungal infection (Black Spot)', 'moderate', 75.50, 
 '["Remove affected leaves immediately", "Apply fungicide spray", "Improve air circulation"]',
 '["Water at soil level, not on leaves", "Ensure good spacing between plants", "Apply preventive fungicide in spring"]',
 '["Water deeply but less frequently", "Mulch around base to retain moisture", "Prune regularly for air circulation"]',
 DATE_SUB(NOW(), INTERVAL 2 DAY)),

(1, 'Tomato', 'Blossom End Rot', 'mild', 85.00,
 '["Maintain consistent watering", "Add calcium to soil", "Mulch to retain moisture"]',
 '["Test soil pH (should be 6.0-6.8)", "Avoid over-fertilizing with nitrogen", "Use drip irrigation if possible"]',
 '["Water deeply 1-2 times per week", "Support plants with stakes or cages", "Remove suckers regularly"]',
 DATE_SUB(NOW(), INTERVAL 5 DAY)),

(1, 'Succulent', 'Overwatering symptoms', 'severe', 90.00,
 '["Stop watering immediately", "Remove from wet soil", "Check roots for rot", "Repot in well-draining soil"]',
 '["Use cactus/succulent soil mix", "Ensure pots have drainage holes", "Water only when soil is completely dry"]',
 '["Place in bright, indirect light", "Water sparingly in winter", "Allow soil to dry between waterings"]',
 DATE_SUB(NOW(), INTERVAL 1 WEEK));