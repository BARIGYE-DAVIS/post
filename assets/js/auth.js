// Authentication JavaScript

document.addEventListener('DOMContentLoaded', function() {
    initializePasswordToggle();
    initializePasswordStrength();
    initializePasswordMatch();
    initializeFormValidation();
    initializeEmailValidation();
});

// Password visibility toggle
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const eyeIcon = document.getElementById(inputId + '-eye');
    
    if (input.type === 'password') {
        input.type = 'text';
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
    }
}

// Initialize password toggle functionality
function initializePasswordToggle() {
    const toggleButtons = document.querySelectorAll('.password-toggle');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.setAttribute('aria-label', 'Show password');
            }
        });
    });
}

// Password strength checker
function initializePasswordStrength() {
    const passwordInput = document.getElementById('password');
    const strengthIndicator = document.getElementById('password-strength');
    
    if (passwordInput && strengthIndicator) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = calculatePasswordStrength(password);
            
            strengthIndicator.className = 'password-strength';
            
            if (password.length > 0) {
                if (strength < 3) {
                    strengthIndicator.classList.add('weak');
                } else if (strength < 5) {
                    strengthIndicator.classList.add('medium');
                } else {
                    strengthIndicator.classList.add('strong');
                }
            }
        });
    }
}

// Calculate password strength
function calculatePasswordStrength(password) {
    let strength = 0;
    
    // Length check
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    
    // Character variety checks
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    return strength;
}

// Password match checker
function initializePasswordMatch() {
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    const matchIndicator = document.getElementById('password-match');
    
    if (passwordInput && confirmInput && matchIndicator) {
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            
            matchIndicator.className = 'password-match';
            
            if (confirm.length > 0) {
                if (password === confirm) {
                    matchIndicator.classList.add('match');
                    matchIndicator.innerHTML = '<i class="fas fa-check"></i> Passwords match';
                    confirmInput.classList.remove('invalid');
                    confirmInput.classList.add('valid');
                } else {
                    matchIndicator.classList.add('no-match');
                    matchIndicator.innerHTML = '<i class="fas fa-times"></i> Passwords do not match';
                    confirmInput.classList.remove('valid');
                    confirmInput.classList.add('invalid');
                }
            } else {
                matchIndicator.innerHTML = '';
                confirmInput.classList.remove('valid', 'invalid');
            }
        }
        
        passwordInput.addEventListener('input', checkPasswordMatch);
        confirmInput.addEventListener('input', checkPasswordMatch);
    }
}

// Form validation
function initializeFormValidation() {
    const form = document.getElementById('registerForm');
    const submitBtn = document.getElementById('submitBtn');
    
    if (form && submitBtn) {
        form.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin loading"></i> Creating Account...';
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input[required]');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('invalid')) {
                    validateField(this);
                }
            });
        });
    }
}

// Validate entire form
function validateForm() {
    const form = document.getElementById('registerForm');
    let isValid = true;
    
    // Validate all required fields
    const inputs = form.querySelectorAll('input[required]');
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    // Check password strength
    const password = document.getElementById('password').value;
    if (calculatePasswordStrength(password) < 3) {
        showFieldError('password', 'Password is too weak');
        isValid = false;
    }
    
    // Check password match
    const confirmPassword = document.getElementById('confirm_password').value;
    if (password !== confirmPassword) {
        showFieldError('confirm_password', 'Passwords do not match');
        isValid = false;
    }
    
    // Check terms agreement
    const agreeTerms = document.getElementById('agree_terms');
    if (!agreeTerms.checked) {
        showError('Please agree to the Terms of Service and Privacy Policy');
        isValid = false;
    }
    
    return isValid;
}

// Validate individual field
function validateField(field) {
    const value = field.value.trim();
    let isValid = true;
    
    // Clear previous validation states
    field.classList.remove('valid', 'invalid');
    hideFieldError(field.id);
    
    // Required field check
    if (field.hasAttribute('required') && !value) {
        showFieldError(field.id, 'This field is required');
        isValid = false;
    }
    
    // Email validation
    if (field.type === 'email' && value) {
        if (!isValidEmail(value)) {
            showFieldError(field.id, 'Please enter a valid email address');
            isValid = false;
        }
    }
    
    // Password validation
    if (field.id === 'password' && value) {
        if (value.length < 8) {
            showFieldError(field.id, 'Password must be at least 8 characters');
            isValid = false;
        } else if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/.test(value)) {
            showFieldError(field.id, 'Password must contain uppercase, lowercase, and number');
            isValid = false;
        }
    }
    
    // Name validation
    if ((field.id === 'first_name' || field.id === 'last_name') && value) {
        if (!/^[a-zA-Z\s'-]+$/.test(value)) {
            showFieldError(field.id, 'Please enter a valid name');
            isValid = false;
        }
    }
    
    if (isValid && value) {
        field.classList.add('valid');
    } else if (!isValid) {
        field.classList.add('invalid');
    }
    
    return isValid;
}

// Email validation
function initializeEmailValidation() {
    const emailInput = document.getElementById('email');
    
    if (emailInput) {
        let emailTimeout;
        
        emailInput.addEventListener('input', function() {
            clearTimeout(emailTimeout);
            const email = this.value.trim();
            
            if (email && isValidEmail(email)) {
                emailTimeout = setTimeout(() => {
                    checkEmailAvailability(email);
                }, 500);
            }
        });
    }
}

// Check email availability
async function checkEmailAvailability(email) {
    const emailInput = document.getElementById('email');
    
    try {
        const response = await fetch('api/check_email.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ email: email })
        });
        
        const data = await response.json();
        
        if (data.exists) {
            showFieldError('email', 'This email is already registered');
            emailInput.classList.add('invalid');
        } else {
            hideFieldError('email');
            emailInput.classList.remove('invalid');
            emailInput.classList.add('valid');
        }
    } catch (error) {
        console.error('Error checking email:', error);
    }
}

// Utility functions
function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    const existingError = field.parentElement.querySelector('.field-error');
    
    if (existingError) {
        existingError.textContent = message;
    } else {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        field.parentElement.appendChild(errorDiv);
    }
}

function hideFieldError(fieldId) {
    const field = document.getElementById(fieldId);
    const existingError = field.parentElement.querySelector('.field-error');
    
    if (existingError) {
        existingError.remove();
    }
}

function showError(message) {
    // Create or update error message
    let errorDiv = document.querySelector('.error-message');
    
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        
        const form = document.querySelector('.auth-form');
        form.parentElement.insertBefore(errorDiv, form);
    }
    
    errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
}

// Google Sign-In handling
function handleGoogleSignIn() {
    // Show loading state
    const googleBtn = document.querySelector('.google-btn');
    if (googleBtn) {
        googleBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connecting to Google...';
    }
}

// Add field error styles
const fieldErrorCSS = `
.field-error {
    color: #dc3545;
    font-size: 0.85rem;
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    animation: slideIn 0.3s ease;
}
`;

// Inject field error CSS
const style = document.createElement('style');
style.textContent = fieldErrorCSS;
document.head.appendChild(style);

// Handle form submission errors
window.addEventListener('load', function() {
    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn && submitBtn.disabled) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-user-plus"></i> Create Account';
    }
});

// Auto-focus first empty field
window.addEventListener('load', function() {
    const firstEmptyField = document.querySelector('input[required]:not([value])');
    if (firstEmptyField && !firstEmptyField.value) {
        firstEmptyField.focus();
    }
});