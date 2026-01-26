// Plant Doctor JavaScript

class PlantDoctor {
    constructor() {
        this.currentDiagnosis = null;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadPlantCareTips();
        this.loadDiagnosisHistory();
        this.setupDragAndDrop();
    }

    setupEventListeners() {
        // Form submission
        const form = document.getElementById('diagnosis-form');
        if (form) {
            form.addEventListener('submit', (e) => this.handleDiagnosis(e));
        }

        // File input change
        const fileInput = document.getElementById('plant-image');
        if (fileInput) {
            fileInput.addEventListener('change', (e) => this.handleImageSelect(e));
        }

        // Upload area click
        const uploadArea = document.getElementById('upload-area');
        if (uploadArea) {
            uploadArea.addEventListener('click', () => {
                if (!document.getElementById('image-preview').style.display || 
                    document.getElementById('image-preview').style.display === 'none') {
                    fileInput.click();
                }
            });
        }
    }

    setupDragAndDrop() {
        const uploadArea = document.getElementById('upload-area');
        if (!uploadArea) return;

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, this.preventDefaults, false);
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea.addEventListener(eventName, () => {
                uploadArea.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, () => {
                uploadArea.classList.remove('dragover');
            }, false);
        });

        uploadArea.addEventListener('drop', (e) => this.handleDrop(e), false);
    }

    preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;

        if (files.length > 0) {
            const fileInput = document.getElementById('plant-image');
            fileInput.files = files;
            this.handleImageSelect({ target: fileInput });
        }
    }

    handleImageSelect(e) {
        const file = e.target.files[0];
        if (!file) return;

        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showNotification('Please select a valid image file (JPG, PNG, WebP)', 'error');
            return;
        }

        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            showNotification('Image size must be less than 5MB', 'error');
            return;
        }

        // Show preview
        const reader = new FileReader();
        reader.onload = (e) => {
            const previewImg = document.getElementById('preview-img');
            const imagePreview = document.getElementById('image-preview');
            const uploadContent = document.querySelector('.upload-content');

            previewImg.src = e.target.result;
            imagePreview.style.display = 'block';
            uploadContent.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }

    async handleDiagnosis(e) {
        e.preventDefault();

        const formData = new FormData();
        const fileInput = document.getElementById('plant-image');
        const symptoms = document.getElementById('symptoms').value;
        const plantType = document.getElementById('plant-type').value;
        const environment = document.getElementById('environment').value;

        // Validate required fields
        if (!fileInput.files[0]) {
            showNotification('Please upload a plant image', 'error');
            return;
        }

        // Add form data
        formData.append('plant_image', fileInput.files[0]);
        formData.append('symptoms', symptoms);
        formData.append('plant_type', plantType);
        formData.append('environment', environment);

        try {
            this.showLoading(true);
            this.setDiagnoseButtonState(true);

            const response = await fetch('/backend/index.php/plant-doctor/diagnose', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                },
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.currentDiagnosis = result.data;
                this.displayDiagnosisResults(result.data);
                this.scrollToResults();
                showNotification('Plant diagnosis completed successfully!', 'success');
            } else {
                throw new Error(result.message || 'Diagnosis failed');
            }

        } catch (error) {
            console.error('Diagnosis error:', error);
            showNotification(error.message || 'Failed to diagnose plant. Please try again.', 'error');
        } finally {
            this.showLoading(false);
            this.setDiagnoseButtonState(false);
        }
    }

    displayDiagnosisResults(diagnosis) {
        // Show results section
        const resultsSection = document.getElementById('results-section');
        resultsSection.style.display = 'block';

        // Update confidence
        const confidenceValue = document.getElementById('confidence-value');
        const confidenceBadge = document.getElementById('confidence-badge');
        confidenceValue.textContent = Math.round(diagnosis.confidence);
        
        // Color code confidence
        if (diagnosis.confidence >= 70) {
            confidenceBadge.style.background = 'linear-gradient(135deg, #27ae60 0%, #2ecc71 100%)';
        } else if (diagnosis.confidence >= 40) {
            confidenceBadge.style.background = 'linear-gradient(135deg, #f39c12 0%, #e67e22 100%)';
        } else {
            confidenceBadge.style.background = 'linear-gradient(135deg, #e74c3c 0%, #c0392b 100%)';
        }

        // Update primary issue
        const primaryIssueText = document.getElementById('primary-issue-text');
        const severityBadge = document.getElementById('severity-badge');
        
        primaryIssueText.textContent = diagnosis.primary_issue;
        severityBadge.textContent = diagnosis.severity;
        severityBadge.className = `severity-badge ${diagnosis.severity}`;

        // Update secondary issues
        const secondaryIssues = document.getElementById('secondary-issues');
        const secondaryIssuesList = document.getElementById('secondary-issues-list');
        
        if (diagnosis.secondary_issues && diagnosis.secondary_issues.length > 0) {
            secondaryIssues.style.display = 'block';
            secondaryIssuesList.innerHTML = diagnosis.secondary_issues
                .map(issue => `<li><i class="fas fa-exclamation-triangle"></i> ${issue}</li>`)
                .join('');
        } else {
            secondaryIssues.style.display = 'none';
        }

        // Update treatments
        this.displayList('treatment-list', diagnosis.treatments, 'fas fa-prescription-bottle-alt', 'treatment-item');

        // Update prevention tips
        this.displayList('prevention-list', diagnosis.prevention_tips, 'fas fa-shield-alt', 'prevention-item');

        // Update care instructions
        this.displayList('care-list', diagnosis.care_instructions, 'fas fa-heart', 'care-item');
    }

    displayList(containerId, items, iconClass, itemClass) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (items && items.length > 0) {
            container.innerHTML = items
                .map(item => `
                    <div class="${itemClass}">
                        <i class="${iconClass}"></i>
                        <span>${item}</span>
                    </div>
                `).join('');
        } else {
            container.innerHTML = `
                <div class="${itemClass}">
                    <i class="fas fa-info-circle"></i>
                    <span>No specific recommendations at this time</span>
                </div>
            `;
        }
    }

    scrollToResults() {
        const resultsSection = document.getElementById('results-section');
        if (resultsSection) {
            resultsSection.scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
        }
    }

    async saveDiagnosis() {
        if (!this.currentDiagnosis) {
            showNotification('No diagnosis to save', 'error');
            return;
        }

        try {
            const token = localStorage.getItem('token');
            if (!token) {
                showNotification('Please login to save diagnosis', 'error');
                return;
            }

            const response = await fetch('/backend/index.php/api/plant-doctor/save-diagnosis', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(this.currentDiagnosis)
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const result = await response.json();
            
            if (result.success) {
                showNotification('Diagnosis saved successfully!', 'success');
                this.loadDiagnosisHistory(); // Refresh history
            } else {
                throw new Error(result.message || 'Failed to save diagnosis');
            }
        } catch (error) {
            console.error('Save diagnosis error:', error);
            showNotification('Failed to save diagnosis', 'error');
        }
    }

    newDiagnosis() {
        // Reset form
        document.getElementById('diagnosis-form').reset();
        this.removeImage();
        
        // Hide results
        document.getElementById('results-section').style.display = 'none';
        
        // Scroll to top
        window.scrollTo({ top: 0, behavior: 'smooth' });
        
        this.currentDiagnosis = null;
    }

    async loadDiagnosisHistory() {
        try {
            const token = localStorage.getItem('token');
            if (!token) {
                this.displayDiagnosisHistory([]);
                return;
            }

            const response = await fetch('/backend/index.php/api/plant-doctor/history', {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const result = await response.json();
            
            if (result.success) {
                this.displayDiagnosisHistory(result.data);
            } else {
                console.log('Failed to load history:', result.message);
                this.displayDiagnosisHistory([]);
            }
        } catch (error) {
            console.error('Load history error:', error);
            this.displayDiagnosisHistory([]);
        }
    }

    displayDiagnosisHistory(diagnoses) {
        const historyList = document.getElementById('history-list');
        if (!historyList) return;

        if (!diagnoses || diagnoses.length === 0) {
            historyList.innerHTML = `
                <div class="no-history">
                    <i class="fas fa-clipboard"></i>
                    <p>No previous diagnoses found</p>
                </div>
            `;
            return;
        }

        historyList.innerHTML = diagnoses.map(diagnosis => `
            <div class="history-item">
                <div class="history-item-header">
                    <div class="history-item-info">
                        <h4>${diagnosis.primary_issue}</h4>
                        <p><i class="fas fa-calendar"></i> ${this.formatDate(diagnosis.created_at)}</p>
                        <p><i class="fas fa-seedling"></i> ${diagnosis.plant_type || 'Unknown plant'}</p>
                        <p><i class="fas fa-percentage"></i> ${diagnosis.confidence}% confidence</p>
                    </div>
                    ${diagnosis.image_path ? `
                        <img src="/backend/${diagnosis.image_path}" alt="Plant diagnosis" class="history-item-image">
                    ` : ''}
                </div>
                <div class="history-item-details">
                    <span class="severity-badge ${diagnosis.severity}">${diagnosis.severity}</span>
                    ${diagnosis.symptoms ? `<p><strong>Symptoms:</strong> ${diagnosis.symptoms}</p>` : ''}
                </div>
            </div>
        `).join('');
    }

    async loadPlantCareTips() {
        try {
            // Use a simple fetch instead of apiRequest if it's not available
            const token = localStorage.getItem('token');
            const response = await fetch('/backend/index.php/api/plant-doctor/tips', {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const result = await response.json();
            
            if (result.success) {
                this.displayPlantCareTips(result.data);
            } else {
                console.log('Failed to load tips:', result.message);
                // Show default tips if API fails
                this.displayDefaultTips();
            }
        } catch (error) {
            console.error('Load tips error:', error);
            // Show default tips if API fails
            this.displayDefaultTips();
        }
    }

    displayDefaultTips() {
        const defaultTips = {
            watering: [
                'Check soil moisture before watering',
                'Water thoroughly until it drains from the bottom',
                'Most plants prefer to dry out slightly between waterings'
            ],
            lighting: [
                'Most houseplants prefer bright, indirect light',
                'Rotate plants weekly for even growth',
                'Move plants closer to windows in winter'
            ],
            general: [
                'Inspect plants weekly for pests and diseases',
                'Clean leaves regularly to remove dust',
                'Prune dead or yellowing leaves promptly'
            ]
        };
        this.displayPlantCareTips(defaultTips);
    }

    displayPlantCareTips(tips) {
        const tipsGrid = document.getElementById('tips-grid');
        if (!tipsGrid) return;

        const tipCategories = [
            { key: 'watering', title: 'Watering', icon: 'fas fa-tint' },
            { key: 'lighting', title: 'Lighting', icon: 'fas fa-sun' },
            { key: 'humidity', title: 'Humidity', icon: 'fas fa-cloud' },
            { key: 'fertilizing', title: 'Fertilizing', icon: 'fas fa-seedling' },
            { key: 'general', title: 'General Care', icon: 'fas fa-heart' }
        ];

        tipsGrid.innerHTML = tipCategories.map(category => `
            <div class="tip-category">
                <h3><i class="${category.icon}"></i> ${category.title}</h3>
                <ul>
                    ${(tips[category.key] || []).map(tip => `
                        <li><i class="fas fa-check"></i> ${tip}</li>
                    `).join('')}
                </ul>
            </div>
        `).join('');
    }

    removeImage() {
        const imagePreview = document.getElementById('image-preview');
        const uploadContent = document.querySelector('.upload-content');
        const fileInput = document.getElementById('plant-image');

        imagePreview.style.display = 'none';
        uploadContent.style.display = 'block';
        fileInput.value = '';
    }

    showLoading(show) {
        const loadingOverlay = document.getElementById('loading-overlay');
        if (loadingOverlay) {
            loadingOverlay.style.display = show ? 'flex' : 'none';
        }
    }

    setDiagnoseButtonState(disabled) {
        const button = document.getElementById('diagnose-btn');
        if (button) {
            button.disabled = disabled;
            if (disabled) {
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Analyzing...';
            } else {
                button.innerHTML = '<i class="fas fa-search"></i> Diagnose Plant';
            }
        }
    }

    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
}

// Global functions
function removeImage() {
    if (window.plantDoctor) {
        window.plantDoctor.removeImage();
    }
}

function saveDiagnosis() {
    if (window.plantDoctor) {
        window.plantDoctor.saveDiagnosis();
    }
}

function newDiagnosis() {
    if (window.plantDoctor) {
        window.plantDoctor.newDiagnosis();
    }
}

function loadDiagnosisHistory() {
    if (window.plantDoctor) {
        window.plantDoctor.loadDiagnosisHistory();
    }
}

// Simple authentication check
function isAuthenticated() {
    const token = localStorage.getItem('token');
    return token && token.length > 0;
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Hide loading overlay initially
    const loadingOverlay = document.getElementById('loading-overlay');
    if (loadingOverlay) {
        loadingOverlay.style.display = 'none';
    }

    // Check authentication - but don't redirect immediately, let user see the page
    const token = localStorage.getItem('token');
    if (!token) {
        console.log('No token found, user needs to login');
        // Show a message instead of redirecting
        showNotification('Please login to use the Plant Doctor feature', 'info');
        // Optionally redirect after a delay
        setTimeout(() => {
            window.location.href = '../pages/login.html';
        }, 3000);
        return;
    }

    // Initialize Plant Doctor
    try {
        window.plantDoctor = new PlantDoctor();
        console.log('Plant Doctor initialized successfully');
    } catch (error) {
        console.error('Failed to initialize Plant Doctor:', error);
        showNotification('Failed to initialize Plant Doctor', 'error');
    }

    // Update navigation if functions exist
    try {
        if (typeof updateNavigation === 'function') {
            updateNavigation();
        }
        if (typeof updateCartCount === 'function') {
            updateCartCount();
        }
    } catch (error) {
        console.log('Navigation functions not available:', error.message);
    }
});

// Notification function (if not already defined)
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;

    // Add to page
    document.body.appendChild(notification);

    // Show notification
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);

    // Remove notification
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 5000);
}

// Add notification styles if not already present
if (!document.querySelector('#notification-styles')) {
    const style = document.createElement('style');
    style.id = 'notification-styles';
    style.textContent = `
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            padding: 1rem 1.5rem;
            z-index: 10000;
            transform: translateX(400px);
            transition: all 0.3s ease;
            border-left: 4px solid #3498db;
            max-width: 400px;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification-success {
            border-left-color: #27ae60;
        }

        .notification-error {
            border-left-color: #e74c3c;
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .notification-content i {
            font-size: 1.2rem;
        }

        .notification-success i {
            color: #27ae60;
        }

        .notification-error i {
            color: #e74c3c;
        }

        .notification-info i {
            color: #3498db;
        }

        @media (max-width: 480px) {
            .notification {
                right: 10px;
                left: 10px;
                max-width: none;
                transform: translateY(-100px);
            }

            .notification.show {
                transform: translateY(0);
            }
        }
    `;
    document.head.appendChild(style);
}