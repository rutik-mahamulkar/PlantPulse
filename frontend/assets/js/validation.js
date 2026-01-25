/**
 * PlantPulse Form Validation Utility
 */

const Validator = {
    // Regex patterns
    patterns: {
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        phone: /^[6-9]\d{9}$/,
        pincode: /^[1-9][0-9]{5}$/,
        utr: /^[0-9]{12}$/,
        password: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]{8,}$/,
        username: /^[a-zA-Z0-9_]{3,30}$/,
        upiId: /^[\w.-]+@[\w]+$/,
        lettersOnly: /^[a-zA-Z\s]+$/,
        alphanumeric: /^[a-zA-Z0-9\s]+$/
    },

    // Validate email
    isValidEmail(email) {
        return this.patterns.email.test(email);
    },

    // Validate Indian phone number
    isValidPhone(phone) {
        return this.patterns.phone.test(phone);
    },

    // Validate Indian PIN code
    isValidPincode(pincode) {
        return this.patterns.pincode.test(pincode);
    },

    // Validate UTR number
    isValidUTR(utr) {
        return this.patterns.utr.test(utr);
    },

    // Validate strong password
    isStrongPassword(password) {
        return this.patterns.password.test(password);
    },

    // Validate username
    isValidUsername(username) {
        return this.patterns.username.test(username);
    },

    // Validate UPI ID
    isValidUpiId(upiId) {
        return this.patterns.upiId.test(upiId);
    },

    // Validate letters only
    isLettersOnly(text) {
        return this.patterns.lettersOnly.test(text);
    },

    // Check min length
    minLength(text, min) {
        return text && text.length >= min;
    },

    // Check max length
    maxLength(text, max) {
        return !text || text.length <= max;
    },

    // Check if empty
    isEmpty(value) {
        return !value || value.trim() === '';
    },

    // Check number range
    isInRange(num, min, max) {
        const n = parseFloat(num);
        return !isNaN(n) && n >= min && n <= max;
    },

    // Show error message
    showError(inputId, message) {
        const input = document.getElementById(inputId);
        if (!input) return;
        
        input.style.borderColor = '#f44336';
        
        // Remove existing error
        const existingError = input.parentElement.querySelector('.validation-error');
        if (existingError) existingError.remove();
        
        // Add error message
        const errorDiv = document.createElement('div');
        errorDiv.className = 'validation-error';
        errorDiv.style.cssText = 'color: #f44336; font-size: 12px; margin-top: 4px;';
        errorDiv.textContent = message;
        input.parentElement.appendChild(errorDiv);
    },

    // Clear error
    clearError(inputId) {
        const input = document.getElementById(inputId);
        if (!input) return;
        
        input.style.borderColor = '';
        const existingError = input.parentElement.querySelector('.validation-error');
        if (existingError) existingError.remove();
    },

    // Clear all errors in form
    clearAllErrors(formId) {
        const form = document.getElementById(formId);
        if (!form) return;
        
        form.querySelectorAll('.validation-error').forEach(e => e.remove());
        form.querySelectorAll('input, textarea, select').forEach(i => i.style.borderColor = '');
    },

    // Validate login form
    validateLogin(email, password) {
        let isValid = true;
        
        if (this.isEmpty(email)) {
            this.showError('email', 'Email is required');
            isValid = false;
        } else if (!this.isValidEmail(email)) {
            this.showError('email', 'Please enter a valid email');
            isValid = false;
        }
        
        if (this.isEmpty(password)) {
            this.showError('password', 'Password is required');
            isValid = false;
        } else if (!this.minLength(password, 6)) {
            this.showError('password', 'Password must be at least 6 characters');
            isValid = false;
        }
        
        return isValid;
    },

    // Validate registration form
    validateRegister(username, email, password, confirmPassword) {
        let isValid = true;
        
        if (this.isEmpty(username)) {
            this.showError('username', 'Username is required');
            isValid = false;
        } else if (!this.isValidUsername(username)) {
            this.showError('username', 'Username must be 3-30 characters (letters, numbers, underscore)');
            isValid = false;
        }
        
        if (this.isEmpty(email)) {
            this.showError('email', 'Email is required');
            isValid = false;
        } else if (!this.isValidEmail(email)) {
            this.showError('email', 'Please enter a valid email');
            isValid = false;
        }
        
        if (this.isEmpty(password)) {
            this.showError('password', 'Password is required');
            isValid = false;
        } else if (!this.isStrongPassword(password)) {
            this.showError('password', 'Password must be 8+ chars with uppercase, lowercase, number & special char');
            isValid = false;
        }
        
        if (this.isEmpty(confirmPassword)) {
            this.showError('confirmPassword', 'Please confirm your password');
            isValid = false;
        } else if (password !== confirmPassword) {
            this.showError('confirmPassword', 'Passwords do not match');
            isValid = false;
        }
        
        return isValid;
    },

    // Validate profile form
    validateProfile(data) {
        let isValid = true;
        
        if (this.isEmpty(data.firstName)) {
            this.showError('firstName', 'First name is required');
            isValid = false;
        } else if (!this.minLength(data.firstName, 2) || !this.maxLength(data.firstName, 50)) {
            this.showError('firstName', 'First name must be 2-50 characters');
            isValid = false;
        } else if (!this.isLettersOnly(data.firstName)) {
            this.showError('firstName', 'First name should contain only letters');
            isValid = false;
        }
        
        if (this.isEmpty(data.lastName)) {
            this.showError('lastName', 'Last name is required');
            isValid = false;
        } else if (!this.minLength(data.lastName, 2) || !this.maxLength(data.lastName, 50)) {
            this.showError('lastName', 'Last name must be 2-50 characters');
            isValid = false;
        } else if (!this.isLettersOnly(data.lastName)) {
            this.showError('lastName', 'Last name should contain only letters');
            isValid = false;
        }
        
        if (this.isEmpty(data.phone)) {
            this.showError('phone', 'Phone number is required');
            isValid = false;
        } else if (!this.isValidPhone(data.phone)) {
            this.showError('phone', 'Enter valid 10-digit phone (starting with 6-9)');
            isValid = false;
        }
        
        if (!this.isEmpty(data.address) && !this.maxLength(data.address, 200)) {
            this.showError('address', 'Address must be less than 200 characters');
            isValid = false;
        }
        
        if (!this.isEmpty(data.city) && !this.isLettersOnly(data.city)) {
            this.showError('city', 'City should contain only letters');
            isValid = false;
        }
        
        if (!this.isEmpty(data.state) && !this.isLettersOnly(data.state)) {
            this.showError('state', 'State should contain only letters');
            isValid = false;
        }
        
        if (!this.isEmpty(data.postalCode) && !this.isValidPincode(data.postalCode)) {
            this.showError('postalCode', 'Enter valid 6-digit PIN code');
            isValid = false;
        }
        
        return isValid;
    },

    // Validate checkout form
    validateCheckout(data) {
        let isValid = true;
        
        if (this.isEmpty(data.fullName)) {
            this.showError('fullName', 'Full name is required');
            isValid = false;
        } else if (!this.minLength(data.fullName, 3) || !this.maxLength(data.fullName, 100)) {
            this.showError('fullName', 'Name must be 3-100 characters');
            isValid = false;
        }
        
        if (this.isEmpty(data.phone)) {
            this.showError('phone', 'Phone number is required');
            isValid = false;
        } else if (!this.isValidPhone(data.phone)) {
            this.showError('phone', 'Enter valid 10-digit phone (starting with 6-9)');
            isValid = false;
        }
        
        if (this.isEmpty(data.address)) {
            this.showError('address', 'Address is required');
            isValid = false;
        } else if (!this.minLength(data.address, 10) || !this.maxLength(data.address, 200)) {
            this.showError('address', 'Address must be 10-200 characters');
            isValid = false;
        }
        
        if (this.isEmpty(data.city)) {
            this.showError('city', 'City is required');
            isValid = false;
        } else if (!this.minLength(data.city, 2) || !this.maxLength(data.city, 50)) {
            this.showError('city', 'City must be 2-50 characters');
            isValid = false;
        }
        
        if (this.isEmpty(data.state)) {
            this.showError('state', 'State is required');
            isValid = false;
        } else if (!this.minLength(data.state, 2) || !this.maxLength(data.state, 50)) {
            this.showError('state', 'State must be 2-50 characters');
            isValid = false;
        }
        
        if (this.isEmpty(data.postalCode)) {
            this.showError('postalCode', 'PIN code is required');
            isValid = false;
        } else if (!this.isValidPincode(data.postalCode)) {
            this.showError('postalCode', 'Enter valid 6-digit PIN code');
            isValid = false;
        }
        
        if (data.paymentMethod === 'upi' && !this.isEmpty(data.utrNumber)) {
            if (!this.isValidUTR(data.utrNumber)) {
                this.showError('utrNumber', 'UTR must be exactly 12 digits');
                isValid = false;
            }
        }
        
        return isValid;
    },

    // Validate plant form (admin)
    validatePlant(data) {
        let isValid = true;
        
        if (this.isEmpty(data.plantName)) {
            this.showError('plantName', 'Plant name is required');
            isValid = false;
        } else if (!this.minLength(data.plantName, 2) || !this.maxLength(data.plantName, 100)) {
            this.showError('plantName', 'Plant name must be 2-100 characters');
            isValid = false;
        }
        
        if (!this.isEmpty(data.scientificName) && !this.maxLength(data.scientificName, 100)) {
            this.showError('scientificName', 'Scientific name must be less than 100 characters');
            isValid = false;
        }
        
        if (this.isEmpty(data.categoryId)) {
            this.showError('categoryId', 'Please select a category');
            isValid = false;
        }
        
        if (this.isEmpty(data.price)) {
            this.showError('price', 'Price is required');
            isValid = false;
        } else if (!this.isInRange(data.price, 1, 99999)) {
            this.showError('price', 'Price must be between ₹1 and ₹99,999');
            isValid = false;
        }
        
        if (this.isEmpty(data.quantity)) {
            this.showError('quantity', 'Quantity is required');
            isValid = false;
        } else if (!this.isInRange(data.quantity, 0, 9999)) {
            this.showError('quantity', 'Quantity must be between 0 and 9,999');
            isValid = false;
        }
        
        if (!this.isEmpty(data.description) && !this.maxLength(data.description, 1000)) {
            this.showError('description', 'Description must be less than 1000 characters');
            isValid = false;
        }
        
        return isValid;
    },

    // Validate category form (admin)
    validateCategory(data) {
        let isValid = true;
        
        if (this.isEmpty(data.name)) {
            this.showError('categoryName', 'Category name is required');
            isValid = false;
        } else if (!this.minLength(data.name, 2) || !this.maxLength(data.name, 50)) {
            this.showError('categoryName', 'Category name must be 2-50 characters');
            isValid = false;
        }
        
        if (!this.isEmpty(data.description) && !this.maxLength(data.description, 500)) {
            this.showError('categoryDescription', 'Description must be less than 500 characters');
            isValid = false;
        }
        
        return isValid;
    },

    // Validate settings form (admin)
    validateSettings(data) {
        let isValid = true;
        
        if (!this.isInRange(data.lowStockThreshold, 1, 100)) {
            this.showError('lowStockThreshold', 'Threshold must be between 1 and 100');
            isValid = false;
        }
        
        if (!this.isEmpty(data.upiId) && !this.isValidUpiId(data.upiId)) {
            this.showError('upiId', 'Enter valid UPI ID (e.g., name@bank)');
            isValid = false;
        }
        
        if (!this.isEmpty(data.adminEmail) && !this.isValidEmail(data.adminEmail)) {
            this.showError('adminEmail', 'Enter valid email address');
            isValid = false;
        }
        
        return isValid;
    }
};

// Make available globally
window.Validator = Validator;
