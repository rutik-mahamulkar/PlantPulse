/**
 * API Client for PlantPulse
 */

// Dynamic API base URL - automatically detects the correct path
const API_BASE_URL = (() => {
    const currentPath = window.location.pathname;
    const baseUrl = window.location.origin;
    
    // Extract project folder from path
    const pathParts = currentPath.split('/');
    const projectIndex = pathParts.findIndex(part => part === 'frontend');
    
    if (projectIndex > 0) {
        const projectPath = pathParts.slice(0, projectIndex).join('/');
        const apiUrl = `${baseUrl}${projectPath}/backend`;
        console.log('API Base URL:', apiUrl);
        return apiUrl;
    }
    
    // Fallback
    const apiUrl = `${baseUrl}/backend`;
    console.log('API Base URL (fallback):', apiUrl);
    return apiUrl;
})();

class API {
    /**
     * Get base URL for API
     */
    static get baseURL() {
        return API_BASE_URL + '/api';
    }

    /**
     * Get backend URL (without /api)
     */
    static get backendURL() {
        return API_BASE_URL;
    }

    /**
     * Get authentication token from localStorage
     */
    static getToken() {
        return localStorage.getItem('token');
    }

    /**
     * Set authentication token
     */
    static setToken(token) {
        localStorage.setItem('token', token);
    }

    /**
     * Remove authentication token
     */
    static removeToken() {
        localStorage.removeItem('token');
    }

    /**
     * Get user data from localStorage
     */
    static getUser() {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    }

    /**
     * Set user data
     */
    static setUser(user) {
        localStorage.setItem('user', JSON.stringify(user));
    }

    /**
     * Remove user data
     */
    static removeUser() {
        localStorage.removeItem('user');
    }

    /**
     * Check if user is authenticated
     */
    static isAuthenticated() {
        return !!this.getToken();
    }

    /**
     * Check if user is admin
     */
    static isAdmin() {
        const user = this.getUser();
        return user && user.role === 'admin';
    }

    /**
     * Make API request
     */
    static async request(endpoint, options = {}) {
        const url = `${API_BASE_URL}/api/${endpoint}`;
        console.log('API Request URL:', url);
        const token = this.getToken();

        const config = {
            method: options.method || 'GET',
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        };

        // Add authorization header if token exists
        if (token) {
            config.headers['Authorization'] = `Bearer ${token}`;
        }

        // Add body if present
        if (options.body) {
            config.body = JSON.stringify(options.body);
        }

        try {
            const response = await fetch(url, config);
            
            // Get response text first
            const text = await response.text();
            
            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text);
                throw new Error('Server returned invalid response. Check console for details.');
            }

            if (!response.ok) {
                throw new Error(data.message || 'Request failed');
            }

            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    /**
     * GET request
     */
    static async get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    }

    /**
     * POST request
     */
    static async post(endpoint, body) {
        return this.request(endpoint, { method: 'POST', body });
    }

    /**
     * PUT request
     */
    static async put(endpoint, body) {
        return this.request(endpoint, { method: 'PUT', body });
    }

    /**
     * DELETE request
     */
    static async delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }

    /**
     * Upload file
     */
    static async uploadFile(endpoint, file, fieldName = 'file') {
        const url = `${API_BASE_URL}/${endpoint}`;
        const token = this.getToken();

        const formData = new FormData();
        formData.append(fieldName, file);

        const config = {
            method: 'POST',
            headers: {}
        };

        if (token) {
            config.headers['Authorization'] = `Bearer ${token}`;
        }

        config.body = formData;

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Upload failed');
            }

            return data;
        } catch (error) {
            console.error('Upload Error:', error);
            throw error;
        }
    }

    // Authentication APIs
    static async register(userData) {
        const response = await this.post('auth/register', userData);
        if (response.success && response.data) {
            this.setToken(response.data.token);
            this.setUser(response.data.user);
        }
        return response;
    }

    static async login(credentials) {
        const response = await this.post('auth/login', credentials);
        if (response.success && response.data) {
            this.setToken(response.data.token);
            this.setUser(response.data.user);
        }
        return response;
    }

    static async logout() {
        const response = await this.post('auth/logout');
        this.removeToken();
        this.removeUser();
        return response;
    }

    static async getCurrentUser() {
        return this.get('auth/me');
    }

    static async forgotPassword(email) {
        return this.post('auth/forgot-password', { email });
    }

    static async resetPassword(token, password) {
        return this.post('auth/reset-password', { token, password });
    }

    // Plant APIs
    static async getPlants(params = {}) {
        const queryString = new URLSearchParams(params).toString();
        return this.get(`plants${queryString ? '?' + queryString : ''}`);
    }

    static async getPlant(id) {
        return this.get(`plants/${id}`);
    }

    static async createPlant(plantData) {
        return this.post('plants', plantData);
    }

    static async updatePlant(id, plantData) {
        return this.put(`plants/${id}`, plantData);
    }

    static async deletePlant(id) {
        return this.delete(`plants/${id}`);
    }

    static async searchPlants(query) {
        return this.get(`plants/search?q=${encodeURIComponent(query)}`);
    }

    // Cart APIs
    static async getCart() {
        return this.get('cart');
    }

    static async addToCart(plantId, quantity, size) {
        return this.post('cart', { plant_id: plantId, quantity, size });
    }

    static async updateCartItem(cartId, quantity) {
        return this.put(`cart/${cartId}`, { quantity });
    }

    static async removeFromCart(cartId) {
        return this.delete(`cart/${cartId}`);
    }

    static async clearCart() {
        return this.delete('cart/clear');
    }

    // Wishlist APIs
    static async getWishlist() {
        return this.get('wishlist');
    }

    static async addToWishlist(plantId) {
        return this.post('wishlist', { plant_id: plantId });
    }

    static async removeFromWishlist(wishlistId) {
        return this.delete(`wishlist/${wishlistId}`);
    }

    // Order APIs
    static async getOrders() {
        return this.get('orders');
    }

    static async getOrder(id) {
        return this.get(`orders/${id}`);
    }

    static async createOrder(orderData) {
        return this.post('orders', orderData);
    }

    static async cancelOrder(id) {
        return this.put(`orders/${id}/cancel`);
    }

    // Review APIs
    static async getPlantReviews(plantId) {
        return this.get(`reviews/plant/${plantId}`);
    }

    static async addReview(reviewData) {
        return this.post('reviews', reviewData);
    }

    static async updateReview(id, reviewData) {
        return this.put(`reviews/${id}`, reviewData);
    }

    static async deleteReview(id) {
        return this.delete(`reviews/${id}`);
    }

    // Profile APIs
    static async getProfile() {
        return this.get('profile');
    }

    static async updateProfile(profileData) {
        return this.put('profile', profileData);
    }

    static async uploadAvatar(file) {
        return this.uploadFile('profile/avatar', file, 'avatar');
    }

    // Admin APIs
    static async getDashboardStats() {
        return this.get('admin/dashboard');
    }

    static async getUsers() {
        return this.get('admin/users');
    }

    static async updateUserRole(userId, role) {
        return this.put(`admin/users/${userId}/role`, { role });
    }

    static async deleteUser(userId) {
        return this.delete(`admin/users/${userId}`);
    }

    static async getAnalytics() {
        return this.get('admin/analytics');
    }

    static async getAllOrders() {
        return this.get('admin/orders');
    }

    static async updateOrderStatus(orderId, status, paymentStatus) {
        return this.put(`orders/${orderId}/status`, { status, payment_status: paymentStatus });
    }

    // Consultation APIs
    static async bookConsultation(consultationData) {
        return this.post('consultations', consultationData);
    }

    static async getConsultations() {
        return this.get('consultations');
    }

    static async getAllConsultations() {
        return this.get('consultations/admin/all');
    }

    static async updateConsultationStatus(id, status) {
        return this.put(`consultations/${id}/status`, { status });
    }
}

// Export for use in other files
window.API = API;
