/**
 * Toast Notification System for ONECINEHUB
 * Provides user-friendly, secure notifications with auto-dismiss functionality
 */

const ToastNotification = {
    // Default configuration
    config: {
        duration: 5000, // 5 seconds auto-dismiss
        position: 'top-right',
        maxToasts: 5
    },
    
    // Container reference
    container: null,
    
    /**
     * Initialize the toast notification system
     */
    init: function(options = {}) {
        this.config = { ...this.config, ...options };
        this.createContainer();
        this.showSessionNotifications();
    },
    
    /**
     * Create the toast container element
     */
    createContainer: function() {
        if (this.container) return;
        
        this.container = document.createElement('div');
        this.container.className = 'notification-container';
        this.container.id = 'notification-container';
        document.body.appendChild(this.container);
    },
    
    /**
     * Show session-based notifications (from server-side redirects)
     */
    showSessionNotifications: function() {
        // Check for session notifications in DOM (PHP-rendered)
        const sessionNotifs = document.querySelectorAll('.session-notification');
        sessionNotifs.forEach(notif => {
            const type = notif.classList.contains('success') ? 'success' :
                        notif.classList.contains('error') ? 'error' :
                        notif.classList.contains('warning') ? 'warning' : 'info';
            const message = notif.textContent.trim();
            this.show(message, type);
            notif.remove();
        });
        
        // Check for session storage (for AJAX responses)
        const stored = sessionStorage.getItem('toast_notifications');
        if (stored) {
            try {
                const notifications = JSON.parse(stored);
                notifications.forEach(n => {
                    this.show(n.message, n.type, n.duration);
                });
            } catch (e) {}
            sessionStorage.removeItem('toast_notifications');
        }
    },
    
    /**
     * Display a toast notification
     * @param {string} message - The notification message
     * @param {string} type - Type: 'success', 'error', 'warning', 'info'
     * @param {number} duration - Auto-dismiss duration in ms
     */
    show: function(message, type = 'info', duration = null) {
        // Limit number of toasts
        const existingToasts = this.container.querySelectorAll('.toast:not(.removing)');
        if (existingToasts.length >= this.config.maxToasts) {
            existingToasts[0].classList.add('removing');
            setTimeout(() => existingToasts[0].remove(), 300);
        }
        
        const toast = this.createToastElement(message, type);
        this.container.appendChild(toast);
        
        // Auto-dismiss
        const dismissTime = duration !== null ? duration : this.config.duration;
        if (dismissTime > 0) {
            const progressBar = toast.querySelector('.toast-progress');
            if (progressBar) {
                progressBar.style.transition = `width ${dismissTime}ms linear`;
                setTimeout(() => {
                    progressBar.style.width = '0%';
                }, 50);
            }
            
            setTimeout(() => {
                this.dismiss(toast);
            }, dismissTime);
        }
        
        return toast;
    },
    
    /**
     * Create a toast element
     */
    createToastElement: function(message, type) {
        const icons = {
            success: '<i class="fas fa-check-circle"></i>',
            error: '<i class="fas fa-times-circle"></i>',
            warning: '<i class="fas fa-exclamation-triangle"></i>',
            info: '<i class="fas fa-info-circle"></i>'
        };
        
        const titles = {
            success: 'Success',
            error: 'Error',
            warning: 'Warning',
            info: 'Information'
        };
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-icon">${icons[type]}</div>
            <div class="toast-content">
                <div class="toast-title">${titles[type]}</div>
                <div class="toast-message">${this.escapeHtml(message)}</div>
            </div>
            <button class="toast-close" aria-label="Close notification">&times;</button>
            <div class="toast-progress"></div>
        `;
        
        // Close button handler
        toast.querySelector('.toast-close').addEventListener('click', () => {
            this.dismiss(toast);
        });
        
        return toast;
    },
    
    /**
     * Dismiss a toast notification
     */
    dismiss: function(toast) {
        if (toast.classList.contains('removing')) return;
        
        toast.classList.add('removing');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    },
    
    /**
     * Show success notification
     */
    success: function(message, duration) {
        return this.show(message, 'success', duration);
    },
    
    /**
     * Show error notification
     */
    error: function(message, duration) {
        return this.show(message, 'error', duration);
    },
    
    /**
     * Show warning notification
     */
    warning: function(message, duration) {
        return this.show(message, 'warning', duration);
    },
    
    /**
     * Show info notification
     */
    info: function(message, duration) {
        return this.show(message, 'info', duration);
    },
    
    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml: function(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },
    
    /**
     * Store notification for session (for redirects)
     */
    storeForSession: function(message, type = 'info') {
        let stored = sessionStorage.getItem('toast_notifications');
        let notifications = stored ? JSON.parse(stored) : [];
        notifications.push({ message, type });
        sessionStorage.setItem('toast_notifications', JSON.stringify(notifications));
    },
    
    /**
     * Clear all notifications
     */
    clearAll: function() {
        const toasts = this.container.querySelectorAll('.toast');
        toasts.forEach(toast => this.dismiss(toast));
    }
};

// Form validation utilities
const FormValidator = {
    /**
     * Validate email format
     */
    isValidEmail: function(email) {
        const re = /^[a-zA-Z0-9._%+-]+@gmail\.com$/i;
        return re.test(email);
    },
    
    /**
     * Validate password strength
     */
    isStrongPassword: function(password) {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
        const minLength = 8;
        const hasUppercase = /[A-Z]/.test(password);
        const hasLowercase = /[a-z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        
        return password.length >= minLength && hasUppercase && hasLowercase && hasNumber;
    },
    
    /**
     * Get password strength feedback
     */
    getPasswordStrength: function(password) {
        const feedback = [];
        
        if (password.length < 8) {
            feedback.push('At least 8 characters');
        }
        if (!/[A-Z]/.test(password)) {
            feedback.push('One uppercase letter');
        }
        if (!/[a-z]/.test(password)) {
            feedback.push('One lowercase letter');
        }
        if (!/[0-9]/.test(password)) {
            feedback.push('One number');
        }
        
        return feedback;
    },
    
    /**
     * Validate required fields
     */
    isNotEmpty: function(value) {
        return value && value.trim().length > 0;
    },
    
    /**
     * Show field error
     */
    showFieldError: function(input, message) {
        const formGroup = input.closest('.mb-4, .mb-5, .mb-6');
        if (!formGroup) return;
        
        input.classList.add('form-input-error');
        
        let errorEl = formGroup.querySelector('.form-error-message');
        if (!errorEl) {
            errorEl = document.createElement('div');
            errorEl.className = 'form-error-message';
            formGroup.appendChild(errorEl);
        }
        
        errorEl.textContent = message;
        errorEl.classList.add('visible');
        
        // Remove error on input
        input.addEventListener('input', function() {
            input.classList.remove('form-input-error');
            errorEl.classList.remove('visible');
        }, { once: true });
    },
    
    /**
     * Clear field error
     */
    clearFieldError: function(input) {
        const formGroup = input.closest('.mb-4, .mb-5, .mb-6');
        if (!formGroup) return;
        
        input.classList.remove('form-input-error');
        const errorEl = formGroup.querySelector('.form-error-message');
        if (errorEl) {
            errorEl.classList.remove('visible');
        }
    },
    
    /**
     * Validate entire form
     */
    validateForm: function(formId, rules) {
        const form = document.getElementById(formId);
        if (!form) return false;
        
        let isValid = true;
        
        // Clear previous errors
        form.querySelectorAll('.form-input-error').forEach(el => {
            el.classList.remove('form-input-error');
        });
        form.querySelectorAll('.form-error-message.visible').forEach(el => {
            el.classList.remove('visible');
        });
        
        // Validate each field
        for (const [fieldName, rule] of Object.entries(rules)) {
            const input = form.querySelector(`[name="${fieldName}"]`);
            if (!input) continue;
            
            const value = input.value.trim();
            let error = null;
            
            // Check required
            if (rule.required && !this.isNotEmpty(value)) {
                error = rule.messages?.required || 'This field is required';
            }
            // Check email
            else if (rule.email && value && !this.isValidEmail(value)) {
                error = rule.messages?.email || 'Please enter a valid Gmail address';
            }
            // Check password
            else if (rule.password && value) {
                const strength = this.getPasswordStrength(value);
                if (strength.length > 0) {
                    error = rule.messages?.password || 'Password must contain: ' + strength.join(', ');
                }
            }
            // Check min length
            else if (rule.minLength && value && value.length < rule.minLength) {
                error = rule.messages?.minLength || `Must be at least ${rule.minLength} characters`;
            }
            // Check match
            else if (rule.match && value !== form.querySelector(`[name="${rule.match}"]`)?.value) {
                error = rule.messages?.match || 'Fields do not match';
            }
            // Custom validator
            else if (rule.custom && !rule.custom(value)) {
                error = rule.messages?.custom || 'Invalid value';
            }
            
            if (error) {
                this.showFieldError(input, error);
                isValid = false;
            }
        }
        
        return isValid;
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    ToastNotification.init();
});

// Export for global use
window.ToastNotification = ToastNotification;
window.FormValidator = FormValidator;
