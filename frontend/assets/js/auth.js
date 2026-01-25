/**
 * Authentication Helper Functions
 */

const Auth = {
    /**
     * Check if user is authenticated
     */
    isAuthenticated() {
        return API.isAuthenticated();
    },

    /**
     * Check if user is admin
     */
    isAdmin() {
        return API.isAdmin();
    },

    /**
     * Get current user
     */
    getUser() {
        return API.getUser();
    },

    /**
     * Redirect to login if not authenticated
     */
    requireAuth() {
        if (!this.isAuthenticated()) {
            // Redirect to home page where they can login
            window.location.href = '/PlantPulse/index.html';
            return false;
        }
        return true;
    },

    /**
     * Redirect to admin dashboard if not admin
     */
    requireAdmin() {
        if (!this.requireAuth()) return false;
        
        if (!this.isAdmin()) {
            // Redirect non-admin users to home page
            window.location.href = '/PlantPulse/index.html';
            return false;
        }
        return true;
    },

    /**
     * Logout user
     */
    async logout() {
        try {
            await API.logout();
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            // Always redirect to the root index page after logout
            window.location.href = '/PlantPulse/index.html';
        }
    },

    /**
     * Update navbar based on auth status
     */
    updateNavbar() {
        const authLinks = document.getElementById('auth-links');
        const userLinks = document.getElementById('user-links');
        
        if (!authLinks || !userLinks) return;

        if (this.isAuthenticated()) {
            authLinks.style.display = 'none';
            userLinks.style.display = 'flex';
            
            const user = this.getUser();
            const usernameEl = document.getElementById('username');
            if (usernameEl && user) {
                usernameEl.textContent = user.username;
            }
        } else {
            authLinks.style.display = 'flex';
            userLinks.style.display = 'none';
        }
    },

    /**
     * Handle login form submission
     */
    async handleLogin(email, password) {
        try {
            const response = await API.login({ email, password });
            
            if (response.success) {
                const user = response.data.user;
                
                // Redirect all users to home page after login
                window.location.href = '/PlantPulse/index.html';
            }
            
            return response;
        } catch (error) {
            throw error;
        }
    },

    /**
     * Handle registration form submission
     */
    async handleRegister(username, email, password) {
        try {
            const response = await API.register({ username, email, password });
            
            if (response.success) {
                const user = response.data.user;
                
                // Dynamic redirect based on role (new users are always 'user' role)
                // Redirect to home page after registration
                window.location.href = '/PlantPulse/index.html';
            }
            
            return response;
        } catch (error) {
            throw error;
        }
    },

    /**
     * Get base path dynamically
     */
    getBasePath() {
        const currentPath = window.location.pathname;
        const pathParts = currentPath.split('/');
        const frontendIndex = pathParts.findIndex(part => part === 'frontend');
        
        if (frontendIndex > 0) {
            return pathParts.slice(0, frontendIndex + 1).join('/');
        }
        
        return '/frontend';
    }
};

// Export for use in other files
window.Auth = Auth;

// Update navbar on page load
document.addEventListener('DOMContentLoaded', () => {
    Auth.updateNavbar();
});
