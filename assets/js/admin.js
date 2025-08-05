// Admin Dashboard JavaScript

// Show/Hide Add Admin Modal
function showAddUserModal() {
    document.getElementById('addAdminModal').style.display = 'block';
}

function closeAddUserModal() {
    document.getElementById('addAdminModal').style.display = 'none';
    document.getElementById('addAdminForm').reset();
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('addAdminModal');
    if (event.target == modal) {
        closeAddUserModal();
    }
}

// View User Details (placeholder function)
function viewUserDetails(userId) {
    // You can implement a detailed view modal here
    alert('View details for user ID: ' + userId);
}

// Export Users (placeholder function)
function exportUsers() {
    // Implement CSV export functionality
    window.location.href = 'export_users.php';
}

// Real-time search functionality
function initializeSearch() {
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Search users...';
    searchInput.className = 'search-input';
    
    const sectionHeader = document.querySelector('.admin-section .section-header');
    const searchContainer = document.createElement('div');
    searchContainer.className = 'search-container';
    searchContainer.appendChild(searchInput);
    
    sectionHeader.appendChild(searchContainer);
    
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const tableRows = document.querySelectorAll('.admin-table tbody tr');
        
        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
}

// Auto-refresh statistics
function refreshStats() {
    fetch('get_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.querySelector('.stat-card:nth-child(1) h3').textContent = data.total_users;
                document.querySelector('.stat-card:nth-child(2) h3').textContent = data.active_users;
                document.querySelector('.stat-card:nth-child(3) h3').textContent = data.total_posts;
                document.querySelector('.stat-card:nth-child(4) h3').textContent = data.posts_today;
            }
        })
        .catch(error => console.error('Error refreshing stats:', error));
}

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    // Initialize search functionality
    initializeSearch();
    
    // Refresh stats every 30 seconds
    setInterval(refreshStats, 30000);
    
    // Add form validation
    const addAdminForm = document.getElementById('addAdminForm');
    if (addAdminForm) {
        addAdminForm.addEventListener('submit', function(e) {
            const email = document.getElementById('admin_email').value;
            const password = document.getElementById('admin_password').value;
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long');
                return;
            }
        });
    }
    
    // Webhook form auto-save
    const webhookForms = document.querySelectorAll('.webhook-form');
    webhookForms.forEach(form => {
        const input = form.querySelector('input[name="webhook_url"]');
        let timeout;
        
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                if (this.value.trim() === '' || isValidUrl(this.value)) {
                    form.submit();
                }
            }, 1000);
        });
    });
});

// Utility functions
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function isValidUrl(string) {
    try {
        new URL(string);
        return true;
    } catch (_) {
        return false;
    }
}

// Toast notification system
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

// Add toast CSS
const toastCSS = `
.toast {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 2rem;
    border-radius: 8px;
    color: white;
    font-weight: 500;
    transform: translateX(100%);
    transition: transform 0.3s ease;
    z-index: 9999;
}

.toast.show {
    transform: translateX(0);
}

.toast-success {
    background: #28a745;
}

.toast-error {
    background: #dc3545;
}

.search-container {
    display: flex;
    align-items: center;
}

.search-input {
    padding: 0.5rem 1rem;
    border: 2px solid #e0e0e0;
    border-radius: 25px;
    font-size: 0.9rem;
    outline: none;
    transition: border-color 0.3s ease;
    min-width: 200px;
}

.search-input:focus {
    border-color: #667eea;
}
`;

// Inject toast CSS
const style = document.createElement('style');
style.textContent = toastCSS;
document.head.appendChild(style);