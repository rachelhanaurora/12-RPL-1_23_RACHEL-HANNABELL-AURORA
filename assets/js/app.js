document.addEventListener('DOMContentLoaded', function() {
    initApp();
});

function initApp() {
    autoHideAlerts();
    
    initFormValidations();
    
    initMobileMenu();
    
    initTooltips();
}

function autoHideAlerts() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
}

function initFormValidations() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'Field ini harus diisi');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });
    
    // Custom validations
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            showFieldError(field, 'Format email tidak valid');
            isValid = false;
        }
    });
    
    return isValid;
}

function showFieldError(field, message) {
    clearFieldError(field);
    field.style.borderColor = '#dc3545';
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.color = '#dc3545';
    errorDiv.style.fontSize = '12px';
    errorDiv.style.marginTop = '5px';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
}

function clearFieldError(field) {
    field.style.borderColor = '';
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Mobile menu functionality
function initMobileMenu() {
    const sidebar = document.querySelector('.sidebar');
    const menuToggle = document.getElementById('menu-toggle');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
        });
    }
    
    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768 && 
            !sidebar.contains(e.target) && 
            !e.target.closest('.menu-toggle')) {
            sidebar.classList.remove('open');
        }
    });
}

// Tooltips and interactions
function initTooltips() {
    // Add hover effects to cards
    const cards = document.querySelectorAll('.stats-card, .card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

// Status badge colors
function getStatusBadgeClass(status) {
    switch(status.toLowerCase()) {
        case 'menunggu approval':
            return 'status-waiting';
        case 'approved':
            return 'status-approved';
        case 'on progress':
            return 'status-progress';
        case 'done':
            return 'status-done';
        default:
            return 'status-waiting';
    }
}

// Confirm actions
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

function confirmDelete(ticketId) {
    confirmAction(
        `Yakin ingin menghapus tiket #${ticketId}?\n\nAksi ini tidak dapat dibatalkan!`,
        function() {
            document.getElementById('deleteTicketId').value = ticketId;
            document.getElementById('deleteForm').submit();
        }
    );
}

// Loading states
function showLoading(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
    button.disabled = true;
    
    // Store original text for restoration
    button.dataset.originalText = originalText;
}

function hideLoading(button) {
    if (button.dataset.originalText) {
        button.innerHTML = button.dataset.originalText;
        button.disabled = false;
    }
}

// Auto-refresh functionality
function initAutoRefresh(interval = 30000) {
    // Only auto-refresh on status pages
    if (window.location.pathname.includes('status.php')) {
        setInterval(function() {
            if (!document.hidden) {
                window.location.reload();
            }
        }, interval);
    }
}

// Real-time notifications (simplified)
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    notification.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Search functionality
function initSearch() {
    const searchInputs = document.querySelectorAll('input[name="search"]');
    searchInputs.forEach(input => {
        let timeout;
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                // Auto-submit search form after 500ms of no typing
                const form = this.closest('form');
                if (form && this.value.length >= 2) {
                    form.submit();
                }
            }, 500);
        });
    });
}

// Table enhancements
function initTableEnhancements() {
    const tables = document.querySelectorAll('.table');
    tables.forEach(table => {
        // Add hover effects
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.backgroundColor = '#f8f9fa';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
        
        // Add click to select functionality
        rows.forEach(row => {
            row.addEventListener('click', function() {
                // Remove previous selections
                rows.forEach(r => r.classList.remove('selected'));
                // Add selection to current row
                this.classList.add('selected');
            });
        });
    });
}

// Form enhancements
function initFormEnhancements() {
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        // Auto-resize textareas
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        
        // Character counter
        const maxLength = textarea.getAttribute('maxlength');
        if (maxLength) {
            const counter = document.createElement('div');
            counter.style.fontSize = '12px';
            counter.style.color = '#666';
            counter.style.textAlign = 'right';
            counter.style.marginTop = '5px';
            
            textarea.parentNode.appendChild(counter);
            
            function updateCounter() {
                const remaining = maxLength - textarea.value.length;
                counter.textContent = `${textarea.value.length}/${maxLength} karakter`;
                counter.style.color = remaining < 50 ? '#dc3545' : '#666';
            }
            
            textarea.addEventListener('input', updateCounter);
            updateCounter();
        }
    });
}

// Initialize all enhancements
document.addEventListener('DOMContentLoaded', function() {
    initAutoRefresh();
    initSearch();
    initTableEnhancements();
    initFormEnhancements();
});

// Export functions for global use
window.TicketingApp = {
    showNotification,
    confirmAction,
    confirmDelete,
    showLoading,
    hideLoading,
    getStatusBadgeClass
};
