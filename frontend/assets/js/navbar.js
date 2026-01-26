/**
 * Navbar Component
 * Reusable navigation bar for PlantPulse
 */

class Navbar {
    constructor(options = {}) {
        this.basePath = options.basePath || '../../';
        this.currentPage = options.currentPage || '';
        this.init();
    }

    init() {
        this.render();
        this.updateAuthState();
        this.loadCategories();
        this.attachEventListeners();
    }

    render() {
        var navbarHTML = '<nav class="navbar">' +
            '<div class="nav-container">' +
                '<a href="' + this.basePath + 'index.html" class="logo"><span>PlantPulse</span></a>' +
                '<div class="nav-center">' +
                    '<a href="' + this.basePath + 'frontend/user/about.html">About</a>' +
                    '<div class="nav-item nav-dropdown">' +
                        '<a href="' + this.basePath + 'frontend/user/plants.html" class="nav-dropdown-toggle">Plants ▾</a>' +
                        '<div class="dropdown" id="categoriesDropdown">' +
                            '<a href="' + this.basePath + 'frontend/user/plants.html">All Plants</a>' +
                        '</div>' +
                    '</div>' +
                    '<a href="' + this.basePath + 'frontend/user/plant-doctor-basic.html">Plant Doctor</a>' +
                    '<a href="' + this.basePath + 'frontend/user/cart.html">Cart</a>' +
                    '<a href="' + this.basePath + 'frontend/user/orders.html">Orders</a>' +
                '</div>' +
                '<div class="nav-right" id="navRight">' +
                    '<a href="' + this.basePath + 'frontend/user/login.html" class="btn-nav btn-login">Login</a>' +
                    '<a href="' + this.basePath + 'frontend/user/register.html" class="btn-nav btn-signup">Sign Up</a>' +
                '</div>' +
            '</div>' +
        '</nav>';

        // Insert navbar at the beginning of body
        document.body.insertAdjacentHTML('afterbegin', navbarHTML);
    }

    updateAuthState() {
        const navRight = document.getElementById('navRight');
        if (!navRight) return;

        // Check if Auth is available
        if (typeof Auth === 'undefined') {
            console.warn('Auth module not loaded');
            return;
        }

        const user = Auth.getUser();

        if (user) {
            var profileMenu = user.role === 'admin' 
                ? '<a href="' + this.basePath + 'frontend/user/profile.html">Profile</a>' +
                  '<a href="' + this.basePath + 'frontend/admin/dashboard.html">Administration</a>' +
                  '<a href="' + this.basePath + 'frontend/user/orders.html">My Orders</a>' +
                  '<a href="#" onclick="Navbar.logout()">Logout</a>'
                : '<a href="' + this.basePath + 'frontend/user/profile.html">Profile</a>' +
                  '<a href="' + this.basePath + 'frontend/user/orders.html">My Orders</a>' +
                  '<a href="#" onclick="Navbar.logout()">Logout</a>';
            
            navRight.innerHTML = '<div class="profile-dropdown nav-item">' +
                '<div class="profile-icon">' +
                    '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">' +
                        '<path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>' +
                    '</svg>' +
                '</div>' +
                '<div class="dropdown">' +
                    profileMenu +
                '</div>' +
            '</div>';
        }
    }

    async loadCategories() {
        try {
            // Check if API is available
            if (typeof API === 'undefined') return;
            
            const response = await API.get('plants/categories');
            const categories = response.data || [];
            
            const dropdown = document.getElementById('categoriesDropdown');
            if (dropdown && categories.length > 0) {
                dropdown.innerHTML = '<a href="' + this.basePath + 'frontend/user/plants.html">All Plants</a>' +
                    categories.map(function(cat) {
                        return '<a href="' + this.basePath + 'frontend/user/plants.html?category=' + cat.category_id + '">' + cat.name + '</a>';
                    }.bind(this)).join('');
            }
        } catch (error) {
            console.log('Could not load categories for navbar');
        }
    }

    attachEventListeners() {
        // Add hover effect for dropdown
        document.addEventListener('DOMContentLoaded', () => {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (profileDropdown) {
                profileDropdown.addEventListener('mouseenter', function() {
                    const dropdown = this.querySelector('.dropdown');
                    if (dropdown) {
                        dropdown.style.opacity = '1';
                        dropdown.style.visibility = 'visible';
                        dropdown.style.transform = 'translateY(0)';
                    }
                });

                profileDropdown.addEventListener('mouseleave', function() {
                    const dropdown = this.querySelector('.dropdown');
                    if (dropdown) {
                        dropdown.style.opacity = '0';
                        dropdown.style.visibility = 'hidden';
                        dropdown.style.transform = 'translateY(-10px)';
                    }
                });
            }
        });
    }

    static logout() {
        if (typeof Auth !== 'undefined' && Auth.logout) {
            Auth.logout();
        } else {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = window.location.origin + '/PlantPulse/index.html';
        }
    }
}

// Auto-initialize navbar when script loads
document.addEventListener('DOMContentLoaded', () => {
    // Determine base path based on current location
    const path = window.location.pathname;
    let basePath = '../../';
    
    if (path.includes('/frontend/user/')) {
        basePath = '../../';
    } else if (path.includes('/frontend/admin/')) {
        basePath = '../../';
    } else {
        basePath = './';
    }

    // Initialize navbar
    window.navbarInstance = new Navbar({ basePath });
});
