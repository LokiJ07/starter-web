// assets/js/app.js - Eye-Friendly Interactive UI

// Dark Mode Toggle with smooth transition
const darkModeToggle = document.getElementById('darkModeToggle');
if (darkModeToggle) {
    // Check localStorage for theme preference
    if (localStorage.getItem('darkMode') === 'enabled') {
        document.body.classList.add('dark-mode');
        darkModeToggle.innerHTML = '<i class="fas fa-sun"></i>';
    }
    
    darkModeToggle.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
        
        if (document.body.classList.contains('dark-mode')) {
            localStorage.setItem('darkMode', 'enabled');
            darkModeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            showToastNotification('Dark mode enabled', 'info');
        } else {
            localStorage.setItem('darkMode', 'disabled');
            darkModeToggle.innerHTML = '<i class="fas fa-moon"></i>';
            showToastNotification('Light mode enabled', 'info');
        }
    });
}

// Toast notification system
function showToastNotification(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.setAttribute('data-type', type);
    
    const icon = type === 'success' ? 'fa-check-circle' :
                 type === 'error' ? 'fa-exclamation-circle' :
                 type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
    
    toast.innerHTML = `<i class="fas ${icon} me-2"></i>${message}`;
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
    
    // Allow clicking to dismiss
    toast.addEventListener('click', () => {
        toast.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    });
}

// Add slideOutRight animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Password Strength Meter - visual feedback
function checkPasswordStrength(password) {
    let strength = 0;
    const checks = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
    };
    
    strength = Object.values(checks).filter(Boolean).length;
    const percentage = (strength / 5) * 100;
    
    const colors = {
        0: '#ef4444',
        20: '#ef4444',
        40: '#f59e0b',
        60: '#fbbf24',
        80: '#10b981',
        100: '#059669'
    };
    
    const labels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Excellent'];
    const index = Math.floor(percentage / 20);
    
    return {
        percentage,
        color: colors[Math.floor(percentage / 20) * 20],
        label: labels[index],
        checks
    };
}

// Apply password strength meter
const passwordInput = document.getElementById('password') || document.getElementById('new_password');
if (passwordInput) {
    passwordInput.addEventListener('input', function() {
        const strength = checkPasswordStrength(this.value);
        const progressBar = this.closest('.mb-3')?.querySelector('.progress-bar');
        
        if (progressBar) {
            progressBar.style.width = strength.percentage + '%';
            progressBar.style.backgroundColor = strength.color;
        }
    });
}

// Password confirmation check
const confirmPassword = document.getElementById('confirm_password');
if (confirmPassword && passwordInput) {
    function checkPasswordMatch() {
        const matchFeedback = document.querySelector('.password-match-feedback');
        if (passwordInput.value === confirmPassword.value && passwordInput.value !== '') {
            if (matchFeedback) {
                matchFeedback.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i>Passwords match';
                matchFeedback.style.color = '#10b981';
            }
        } else if (confirmPassword.value !== '') {
            if (matchFeedback) {
                matchFeedback.innerHTML = '<i class="fas fa-times-circle text-danger me-1"></i>Passwords do not match';
                matchFeedback.style.color = '#ef4444';
            }
        } else if (matchFeedback) {
            matchFeedback.innerHTML = '';
        }
    }
    
    passwordInput.addEventListener('input', checkPasswordMatch);
    confirmPassword.addEventListener('input', checkPasswordMatch);
}

// Toggle password visibility
document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        const icon = this.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});

// Username availability checker with debounce
const usernameInput = document.querySelector('input[name="username"]');
if (usernameInput) {
    let typingTimer;
    const doneTypingInterval = 500;
    
    usernameInput.addEventListener('keyup', function() {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(checkUsernameAvailability, doneTypingInterval);
    });
    
    async function checkUsernameAvailability() {
        const username = usernameInput.value;
        const statusDiv = document.querySelector('.username-status');
        
        if (username.length < 3) {
            if (statusDiv) statusDiv.innerHTML = '';
            return;
        }
        
        try {
            const response = await fetch('check-username.php?username=' + encodeURIComponent(username));
            const data = await response.json();
            
            if (statusDiv) {
                if (data.available) {
                    statusDiv.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i>Username available';
                    statusDiv.style.color = '#10b981';
                } else {
                    statusDiv.innerHTML = '<i class="fas fa-times-circle text-danger me-1"></i>Username already taken';
                    statusDiv.style.color = '#ef4444';
                }
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
}

// Counter animation for stats
function animateCounters() {
    const counters = document.querySelectorAll('.counter');
    
    counters.forEach(counter => {
        const target = parseFloat(counter.getAttribute('data-target'));
        const duration = 2000;
        const step = target / (duration / 16);
        let current = 0;
        
        const updateCounter = () => {
            current += step;
            if (current < target) {
                counter.textContent = Math.floor(current);
                requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target;
            }
        };
        
        updateCounter();
    });
}

// Intersection Observer for counter animation
const observerOptions = {
    threshold: 0.3,
    rootMargin: '0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            animateCounters();
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.stats-container, .counter').forEach(el => {
    observer.observe(el);
});

// Form submission with loading state
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn && !submitBtn.disabled) {
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.classList.add('btn-loading');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            
            // Store original content to restore if needed
            submitBtn.setAttribute('data-original-text', originalText);
            
            // Restore after 5 seconds in case of error
            setTimeout(() => {
                if (submitBtn.disabled) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('btn-loading');
                    submitBtn.innerHTML = originalText;
                }
            }, 5000);
        }
    });
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href !== '#') {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});

// Tooltip system
const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Add hover effects to cards
document.querySelectorAll('.card, .feature-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
    });
});

// Form validation feedback
document.querySelectorAll('.form-control').forEach(input => {
    input.addEventListener('blur', function() {
        if (this.checkValidity && !this.checkValidity()) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        }
    });
});

// Resend OTP cooldown with visual feedback
const resendBtn = document.getElementById('resendBtn');
if (resendBtn) {
    let cooldown = 60;
    const timer = setInterval(() => {
        if (cooldown <= 0) {
            resendBtn.disabled = false;
            resendBtn.innerHTML = '<i class="fas fa-redo-alt me-1"></i>Resend OTP';
            clearInterval(timer);
        } else {
            resendBtn.disabled = true;
            resendBtn.innerHTML = `<i class="fas fa-clock me-1"></i>Resend in ${cooldown}s`;
            cooldown--;
        }
    }, 1000);
}

// Navbar scroll effect
let lastScroll = 0;
window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.glass-navbar');
    const currentScroll = window.pageYOffset;
    
    if (currentScroll > 50) {
        navbar.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1)';
    } else {
        navbar.style.boxShadow = 'none';
    }
    
    lastScroll = currentScroll;
});

// Console greeting (developer friendly)
console.log('%c✨ SecureStart v2.0 | Eye-Friendly Authentication System ✨', 
            'color: #6366f1; font-size: 14px; font-weight: bold;');
console.log('%c🎨 UI designed for comfort and accessibility', 
            'color: #10b981; font-size: 12px;');
console.log('%c💡 Tip: Toggle dark mode for a different experience', 
            'color: #8b5cf6; font-size: 12px;');

// Keyboard shortcuts
document.addEventListener('keydown', (e) => {
    // Alt + D for dark mode
    if (e.altKey && e.key === 'd') {
        e.preventDefault();
        darkModeToggle?.click();
    }
    // Alt + H for home
    if (e.altKey && e.key === 'h') {
        e.preventDefault();
        window.location.href = 'index.php';
    }
    // Alt + L for login
    if (e.altKey && e.key === 'l') {
        e.preventDefault();
        if (!document.querySelector('.nav-link[href="login.php"]')) {
            window.location.href = 'login.php';
        }
    }
});

// Lazy load images
const imageObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const img = entry.target;
            img.src = img.dataset.src;
            img.classList.remove('lazy');
            observer.unobserve(img);
        }
    });
});

document.querySelectorAll('img[data-src]').forEach(img => {
    imageObserver.observe(img);
});