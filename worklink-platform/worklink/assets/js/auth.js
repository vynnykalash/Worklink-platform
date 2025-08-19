// WorkLink Platform - Authentication JavaScript

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', function() {
    setupAuthForms();
});

// Setup Authentication Forms
function setupAuthForms() {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
    }
}

// Handle Login Form Submission
async function handleLogin(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    
    // Validate form
    if (!validateLoginForm(form)) {
        return;
    }
    
    // Show loading state
    showLoading(submitBtn);
    
    const loginData = {
        email: formData.get('email'),
        password: formData.get('password')
    };
    
    try {
        const response = await fetch('/backend/api/auth/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(loginData)
        });
        
        const data = await response.json();
        
        if (response.ok) {
            // Login successful
            localStorage.setItem('worklink_token', data.token);
            localStorage.setItem('worklink_user', JSON.stringify(data.user));
            
            // Update global state
            currentUser = data.user;
            isLoggedIn = true;
            
            // Close modal and show success
            closeModal('loginModal');
            showNotification('Login successful! Welcome back.', 'success');
            
            // Update UI
            updateUIForLoggedInUser();
            
            // Redirect based on user type
            setTimeout(() => {
                redirectAfterLogin(data.user.user_type);
            }, 1000);
            
        } else {
            // Login failed
            showNotification(data.error || 'Login failed. Please try again.', 'error');
        }
        
    } catch (error) {
        console.error('Login error:', error);
        showNotification('Network error. Please check your connection.', 'error');
    } finally {
        hideLoading(submitBtn);
    }
}

// Handle Register Form Submission
async function handleRegister(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    
    // Validate form
    if (!validateRegisterForm(form)) {
        return;
    }
    
    // Show loading state
    showLoading(submitBtn);
    
    const registerData = {
        email: formData.get('email'),
        password: formData.get('password'),
        first_name: formData.get('first_name'),
        last_name: formData.get('last_name'),
        phone: formData.get('phone'),
        location: formData.get('location'),
        user_type: formData.get('user_type')
    };
    
    try {
        const response = await fetch('/backend/api/auth/register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(registerData)
        });
        
        const data = await response.json();
        
        if (response.ok) {
            // Registration successful
            localStorage.setItem('worklink_token', data.token);
            localStorage.setItem('worklink_user', JSON.stringify(data.user));
            
            // Update global state
            currentUser = data.user;
            isLoggedIn = true;
            
            // Close modal and show success
            closeModal('registerModal');
            showNotification('Account created successfully! Welcome to WorkLink.', 'success');
            
            // Update UI
            updateUIForLoggedInUser();
            
            // Redirect based on user type
            setTimeout(() => {
                redirectAfterLogin(data.user.user_type);
            }, 1000);
            
        } else {
            // Registration failed
            showNotification(data.error || 'Registration failed. Please try again.', 'error');
        }
        
    } catch (error) {
        console.error('Registration error:', error);
        showNotification('Network error. Please check your connection.', 'error');
    } finally {
        hideLoading(submitBtn);
    }
}

// Validate Login Form
function validateLoginForm(form) {
    const email = form.querySelector('input[name="email"]');
    const password = form.querySelector('input[name="password"]');
    
    let isValid = true;
    
    // Clear previous errors
    clearFormErrors(form);
    
    // Validate email
    if (!email.value.trim()) {
        showFieldError(email, 'Email is required');
        isValid = false;
    } else if (!isValidEmail(email.value)) {
        showFieldError(email, 'Please enter a valid email address');
        isValid = false;
    }
    
    // Validate password
    if (!password.value.trim()) {
        showFieldError(password, 'Password is required');
        isValid = false;
    }
    
    return isValid;
}

// Validate Register Form
function validateRegisterForm(form) {
    const email = form.querySelector('input[name="email"]');
    const password = form.querySelector('input[name="password"]');
    const firstName = form.querySelector('input[name="first_name"]');
    const lastName = form.querySelector('input[name="last_name"]');
    const phone = form.querySelector('input[name="phone"]');
    const userType = form.querySelector('input[name="user_type"]:checked');
    
    let isValid = true;
    
    // Clear previous errors
    clearFormErrors(form);
    
    // Validate first name
    if (!firstName.value.trim()) {
        showFieldError(firstName, 'First name is required');
        isValid = false;
    } else if (firstName.value.trim().length < 2) {
        showFieldError(firstName, 'First name must be at least 2 characters');
        isValid = false;
    }
    
    // Validate last name
    if (!lastName.value.trim()) {
        showFieldError(lastName, 'Last name is required');
        isValid = false;
    } else if (lastName.value.trim().length < 2) {
        showFieldError(lastName, 'Last name must be at least 2 characters');
        isValid = false;
    }
    
    // Validate email
    if (!email.value.trim()) {
        showFieldError(email, 'Email is required');
        isValid = false;
    } else if (!isValidEmail(email.value)) {
        showFieldError(email, 'Please enter a valid email address');
        isValid = false;
    }
    
    // Validate password
    if (!password.value.trim()) {
        showFieldError(password, 'Password is required');
        isValid = false;
    } else if (password.value.length < 6) {
        showFieldError(password, 'Password must be at least 6 characters');
        isValid = false;
    } else if (!isStrongPassword(password.value)) {
        showFieldError(password, 'Password should contain letters and numbers');
        isValid = false;
    }
    
    // Validate phone (optional but if provided, should be valid)
    if (phone.value.trim() && !isValidPhone(phone.value)) {
        showFieldError(phone, 'Please enter a valid phone number');
        isValid = false;
    }
    
    // Validate user type
    if (!userType) {
        showNotification('Please select whether you need services or provide services', 'error');
        isValid = false;
    }
    
    return isValid;
}

// Email validation
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Phone validation
function isValidPhone(phone) {
    const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
    const cleanPhone = phone.replace(/[\s\-\(\)]/g, '');
    return phoneRegex.test(cleanPhone) && cleanPhone.length >= 10;
}

// Strong password validation
function isStrongPassword(password) {
    // At least one letter and one number
    const hasLetter = /[a-zA-Z]/.test(password);
    const hasNumber = /\d/.test(password);
    return hasLetter && hasNumber;
}

// Redirect after login based on user type
function redirectAfterLogin(userType) {
    switch (userType) {
        case 'admin':
            window.location.href = 'admin-dashboard.html';
            break;
        case 'worker':
            window.location.href = 'worker-dashboard.html';
            break;
        case 'client':
            window.location.href = 'client-dashboard.html';
            break;
        default:
            // Stay on current page
            break;
    }
}

// Social Login Functions (for future implementation)
function loginWithGoogle() {
    showNotification('Google login will be available soon!', 'info');
}

function loginWithFacebook() {
    showNotification('Facebook login will be available soon!', 'info');
}

// Password Reset Functions
function showForgotPasswordModal() {
    closeAllModals();
    
    // Create forgot password modal dynamically
    const modal = document.createElement('div');
    modal.id = 'forgotPasswordModal';
    modal.className = 'modal';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Reset Password</h3>
                <span class="close" onclick="closeModal('forgotPasswordModal')">&times;</span>
            </div>
            <form id="forgotPasswordForm" class="auth-form">
                <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">
                    Enter your email address and we'll send you a link to reset your password.
                </p>
                <div class="form-group">
                    <label for="resetEmail">Email Address</label>
                    <input type="email" id="resetEmail" name="email" required>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Send Reset Link</button>
                <p class="auth-switch">
                    Remember your password? 
                    <a href="#" onclick="closeModal('forgotPasswordModal'); showLoginModal();">Back to Login</a>
                </p>
            </form>
        </div>
    `;
    
    document.body.appendChild(modal);
    showModal('forgotPasswordModal');
    
    // Setup form handler
    const form = document.getElementById('forgotPasswordForm');
    form.addEventListener('submit', handleForgotPassword);
}

async function handleForgotPassword(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const email = form.querySelector('input[name="email"]').value;
    
    if (!email || !isValidEmail(email)) {
        showNotification('Please enter a valid email address', 'error');
        return;
    }
    
    showLoading(submitBtn);
    
    try {
        // Simulate API call (implement actual password reset later)
        await new Promise(resolve => setTimeout(resolve, 2000));
        
        closeModal('forgotPasswordModal');
        showNotification('Password reset link sent to your email!', 'success');
        
        // Remove the modal from DOM
        const modal = document.getElementById('forgotPasswordModal');
        if (modal) {
            modal.remove();
        }
        
    } catch (error) {
        showNotification('Failed to send reset link. Please try again.', 'error');
    } finally {
        hideLoading(submitBtn);
    }
}

// Check if user is already logged in on page load
function checkExistingAuth() {
    const token = localStorage.getItem('worklink_token');
    const user = localStorage.getItem('worklink_user');
    
    if (token && user) {
        try {
            currentUser = JSON.parse(user);
            isLoggedIn = true;
            updateUIForLoggedInUser();
        } catch (error) {
            // Invalid user data, clear storage
            localStorage.removeItem('worklink_token');
            localStorage.removeItem('worklink_user');
        }
    }
}

// Auto-login check on page load
document.addEventListener('DOMContentLoaded', function() {
    checkExistingAuth();
});

// Add forgot password link to login form
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        const authSwitch = loginForm.querySelector('.auth-switch');
        if (authSwitch) {
            authSwitch.innerHTML += `<br><a href="#" onclick="showForgotPasswordModal()" style="font-size: 0.875rem;">Forgot your password?</a>`;
        }
    }
});

// Real-time password strength indicator
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('registerPassword');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            showPasswordStrength(this);
        });
    }
});

function showPasswordStrength(input) {
    const password = input.value;
    const container = input.parentNode;
    
    // Remove existing strength indicator
    const existingIndicator = container.querySelector('.password-strength');
    if (existingIndicator) {
        existingIndicator.remove();
    }
    
    if (password.length === 0) return;
    
    // Calculate strength
    let strength = 0;
    let feedback = [];
    
    if (password.length >= 6) strength++;
    else feedback.push('At least 6 characters');
    
    if (/[a-z]/.test(password)) strength++;
    else feedback.push('Lowercase letter');
    
    if (/[A-Z]/.test(password)) strength++;
    else feedback.push('Uppercase letter');
    
    if (/\d/.test(password)) strength++;
    else feedback.push('Number');
    
    if (/[^a-zA-Z\d]/.test(password)) strength++;
    else feedback.push('Special character');
    
    // Create strength indicator
    const indicator = document.createElement('div');
    indicator.className = 'password-strength';
    
    const strengthLevels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
    const strengthColors = ['#ef4444', '#f59e0b', '#eab308', '#22c55e', '#10b981'];
    
    const level = Math.min(strength, 4);
    const strengthText = strengthLevels[level];
    const strengthColor = strengthColors[level];
    
    indicator.innerHTML = `
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem;">
            <div style="flex: 1; height: 4px; background: #e5e7eb; border-radius: 2px; overflow: hidden;">
                <div style="width: ${(level + 1) * 20}%; height: 100%; background: ${strengthColor}; transition: all 0.3s;"></div>
            </div>
            <span style="font-size: 0.75rem; color: ${strengthColor}; font-weight: 500;">${strengthText}</span>
        </div>
    `;
    
    if (feedback.length > 0 && strength < 3) {
        indicator.innerHTML += `
            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                Missing: ${feedback.join(', ')}
            </div>
        `;
    }
    
    container.appendChild(indicator);
}

// Export auth functions
window.AuthModule = {
    handleLogin,
    handleRegister,
    showForgotPasswordModal,
    loginWithGoogle,
    loginWithFacebook,
    isValidEmail,
    isValidPhone,
    isStrongPassword
};

