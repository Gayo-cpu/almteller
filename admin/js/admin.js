/**
 * Admin Dashboard - Main Application
 * Modern, modular JavaScript without external dependencies
 */

// ========================================
// Application Initialization
// ========================================

class AdminApp {
    constructor() {
        this.sidebar = null;
        this.mainContent = null;
        this.isMobile = window.innerWidth < 768;
    }

    init() {
        this.cacheDOM();
        this.attachEventListeners();
        this.initModules();
    }

    cacheDOM() {
        this.sidebar = document.getElementById('adminSidebar');
        this.mainContent = document.querySelector('.main-content');
        this.sidebarToggler = document.querySelector('.sidebar-toggle');
        this.sidebarClose = document.querySelector('.sidebar-close');
    }

    attachEventListeners() {
        // Sidebar toggle for mobile
        if (this.sidebarToggler) {
            this.sidebarToggler.addEventListener('click', () => this.toggleSidebar());
        }

        if (this.sidebarClose) {
            this.sidebarClose.addEventListener('click', () => this.closeSidebar());
        }

        // Close sidebar when link clicked on mobile
        document.querySelectorAll('.sidebar-nav a').forEach(link => {
            link.addEventListener('click', () => {
                if (this.isMobile) {
                    this.closeSidebar();
                }
            });
        });

        // Handle window resize
        window.addEventListener('resize', () => {
            this.isMobile = window.innerWidth < 768;
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (this.isMobile && this.sidebar?.classList.contains('open')) {
                if (!this.sidebar.contains(e.target) && !this.sidebarToggler.contains(e.target)) {
                    this.closeSidebar();
                }
            }
        });
    }

    toggleSidebar() {
        if (this.sidebar) {
            this.sidebar.classList.toggle('open');
        }
    }

    closeSidebar() {
        if (this.sidebar) {
            this.sidebar.classList.remove('open');
        }
    }

    initModules() {
        FormValidator.init();
        Navigation.init();
        DeleteHandler.init();
    }
}

// ========================================
// Toast Notification System
// ========================================

class Toast {
    static show(message, type = 'info', duration = 4000) {
        const toast = document.createElement('div');
        const id = 'toast-' + Date.now();
        
        toast.id = id;
        toast.className = `alert alert-${type}`;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
            animation: slideInRight 0.3s ease;
        `;
        
        toast.innerHTML = `
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-${this.getIcon(type)}"></i>
                <span>${message}</span>
                <button style="background: none; border: none; color: inherit; cursor: pointer; margin-left: auto;" onclick="document.getElementById('${id}').remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(toast);

        if (duration > 0) {
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => toast.remove(), 300);
                }
            }, duration);
        }
    }

    static getIcon(type) {
        const icons = {
            success: 'check-circle',
            danger: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || icons.info;
    }

    static success(message, duration = 3000) {
        this.show(message, 'success', duration);
    }

    static error(message, duration = 5000) {
        this.show(message, 'danger', duration);
    }

    static warning(message, duration = 4000) {
        this.show(message, 'warning', duration);
    }

    static info(message, duration = 3000) {
        this.show(message, 'info', duration);
    }
}

// Add animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// ========================================
// Modal Dialog System
// ========================================

class Modal {
    constructor(id, title = '') {
        this.id = id;
        this.modal = document.getElementById(id);
        this.title = title;
    }

    open() {
        if (!this.modal) return;
        this.modal.style.display = 'flex';
        this.modal.classList.add('active');
    }

    close() {
        if (!this.modal) return;
        this.modal.style.display = 'none';
        this.modal.classList.remove('active');
    }

    setContent(content) {
        const body = this.modal?.querySelector('.modal-body');
        if (body) {
            body.innerHTML = content;
        }
    }

    setTitle(title) {
        const titleElem = this.modal?.querySelector('.modal-header h3');
        if (titleElem) {
            titleElem.textContent = title;
        }
    }

    static createConfirmDialog(title, message, onConfirm, onCancel = null) {
        const id = 'confirm-modal-' + Date.now();
        const html = `
            <div class="modal" id="${id}" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
                <div class="card" style="width: 100%; max-width: 400px;">
                    <div class="card-header">
                        <h3>${title}</h3>
                        <button style="background: none; border: none; font-size: 1.5rem; cursor: pointer;" onclick="document.getElementById('${id}').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="card-body">
                        <p>${message}</p>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-secondary" onclick="document.getElementById('${id}').remove()">Cancel</button>
                        <button class="btn btn-danger" onclick="this.dispatchEvent(new CustomEvent('confirm'))">Confirm</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', html);
        const modal = document.getElementById(id);
        const confirmBtn = modal.querySelector('.btn-danger');

        confirmBtn.addEventListener('click', () => {
            onConfirm();
            modal.remove();
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                onCancel?.();
                modal.remove();
            }
        });

        modal.style.display = 'flex';
    }
}

// ========================================
// Form Validation
// ========================================

class FormValidator {
    static init() {
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', (e) => this.validate(e));
        });
    }

    static validate(e) {
        const form = e.target;
        const fields = form.querySelectorAll('[required]');
        let isValid = true;

        fields.forEach(field => {
            const error = this.validateField(field);
            if (error) {
                isValid = false;
                this.showFieldError(field, error);
            } else {
                this.clearFieldError(field);
            }
        });

        if (!isValid) {
            e.preventDefault();
            Toast.error('Please fix the errors in the form');
        }
    }

    static validateField(field) {
        const value = field.value.trim();

        if (!value && field.hasAttribute('required')) {
            return 'This field is required';
        }

        if (field.type === 'email' && value && !this.isValidEmail(value)) {
            return 'Please enter a valid email address';
        }

        if (field.type === 'number' && value) {
            const min = field.getAttribute('min');
            if (min && parseFloat(value) < parseFloat(min)) {
                return `Minimum value is ${min}`;
            }
        }

        if (field.type === 'password' && value && value.length < 6) {
            return 'Password must be at least 6 characters';
        }

        return null;
    }

    static showFieldError(field, message) {
        field.classList.add('is-invalid');
        const errorElem = document.createElement('small');
        errorElem.className = 'text-danger d-block mt-1';
        errorElem.textContent = message;
        
        const existingError = field.parentElement.querySelector('small.text-danger');
        if (existingError) existingError.remove();
        
        field.parentElement.appendChild(errorElem);
    }

    static clearFieldError(field) {
        field.classList.remove('is-invalid');
        const error = field.parentElement.querySelector('small.text-danger');
        if (error) error.remove();
    }

    static isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
}

// ========================================
// Navigation & Active Link
// ========================================

class Navigation {
    static init() {
        const currentPage = window.location.pathname.split('/').pop() || 'index.php';
        document.querySelectorAll('.sidebar-nav a').forEach(link => {
            const href = link.getAttribute('href');
            if (href === currentPage || (currentPage === '' && href === 'index.php')) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
    }
}

// ========================================
// Delete Action Handler
// ========================================

class DeleteHandler {
    static init() {
        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-delete]')) {
                e.preventDefault();
                this.handleDelete(e.target.closest('[data-delete]'));
            }
        });
    }

    static handleDelete(element) {
        const id = element.dataset.delete;
        const name = element.dataset.name || 'this item';
        const url = element.dataset.url || element.href;

        Modal.createConfirmDialog(
            'Confirm Delete',
            `Are you sure you want to delete "${name}"? This action cannot be undone.`,
            () => {
                window.location.href = url;
            }
        );
    }
}

// ========================================
// API Helper
// ========================================

class API {
    static async post(url, data = {}) {
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            Toast.error('An error occurred. Please try again.');
            throw error;
        }
    }

    static async get(url) {
        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }
}

// ========================================
// Utility Functions
// ========================================

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function formatDateTime(dateString) {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function truncate(str, length = 100) {
    return str.length > length ? str.substring(0, length) + '...' : str;
}

// ========================================
// Initialize Application
// ========================================

document.addEventListener('DOMContentLoaded', () => {
    const app = new AdminApp();
    app.init();

    // Make Toast and Modal globally available
    window.Toast = Toast;
    window.Modal = Modal;
    window.API = API;
});