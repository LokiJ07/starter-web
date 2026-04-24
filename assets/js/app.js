// ============================================================
// assets/js/app.js — SecureStart Main JavaScript
// Handles: toasts, OTP, password strength, username check,
//          scroll effects, dark mode, animations, counters
// ============================================================

'use strict';

// ============================================================
// Toast Notification System
// ============================================================
const Toast = {
    container: null,

    init() {
        this.container = document.getElementById('toast-container');
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'toast-container';
            document.body.appendChild(this.container);
        }
    },

    show(message, type = 'info', duration = 4000) {
        if (!this.container) this.init();

        const icons = {
            success: '✓',
            error:   '✕',
            warning: '⚠',
            info:    'ℹ'
        };

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <span style="font-size:1.1rem;font-weight:700">${icons[type] || icons.info}</span>
            <span>${message}</span>
        `;

        toast.addEventListener('click', () => this._remove(toast));
        this.container.appendChild(toast);

        setTimeout(() => this._remove(toast), duration);
        return toast;
    },

    _remove(toast) {
        toast.classList.add('removing');
        setTimeout(() => toast.remove(), 250);
    },

    success(msg, dur) { return this.show(msg, 'success', dur); },
    error(msg, dur)   { return this.show(msg, 'error',   dur); },
    warning(msg, dur) { return this.show(msg, 'warning', dur); },
    info(msg, dur)    { return this.show(msg, 'info',    dur); },
};

// ============================================================
// Password Strength Meter
// ============================================================
function initPasswordStrength() {
    const inputs = document.querySelectorAll('input[data-strength]');
    inputs.forEach(input => {
        const meterId = input.dataset.strength;
        const bar     = document.getElementById(meterId + '-bar');
        const label   = document.getElementById(meterId + '-label');

        if (!bar) return;

        input.addEventListener('input', () => {
            const val   = input.value;
            const score = _calcPasswordStrength(val);
            const labels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
            const colors = ['', '#ef4444', '#f97316', '#f59e0b', '#10b981', '#34d399'];

            bar.className = 'strength-bar strength-' + score;
            if (label) {
                label.textContent = val.length ? labels[score] : '';
                label.style.color = colors[score];
            }
        });
    });
}

function _calcPasswordStrength(pw) {
    if (!pw) return 0;
    let score = 0;
    if (pw.length >= 8)                         score++;
    if (pw.length >= 12)                        score++;
    if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
    if (/[0-9]/.test(pw))                       score++;
    if (/[^A-Za-z0-9]/.test(pw))               score++;
    return Math.min(score, 5);
}

// ============================================================
// Show / Hide Password Toggle
// ============================================================
function initPasswordToggles() {
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const input    = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type       = isPassword ? 'text' : 'password';
            btn.textContent  = isPassword ? '🙈' : '👁️';
        });
    });
}

// ============================================================
// OTP Input Auto-Advance
// ============================================================
function initOTPInputs() {
    const boxes = document.querySelectorAll('.otp-box');
    if (!boxes.length) return;

    boxes.forEach((box, i) => {
        box.addEventListener('input', e => {
            // Allow only digits
            box.value = box.value.replace(/\D/, '').slice(-1);

            if (box.value) {
                box.classList.add('filled');
                if (i < boxes.length - 1) boxes[i + 1].focus();
            } else {
                box.classList.remove('filled');
            }

            // Combine all OTP digits into hidden field
            _syncOTPHidden(boxes);
        });

        box.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !box.value && i > 0) {
                boxes[i - 1].focus();
                boxes[i - 1].value = '';
                boxes[i - 1].classList.remove('filled');
                _syncOTPHidden(boxes);
            }
            // Allow paste
            if (e.key === 'v' && (e.ctrlKey || e.metaKey)) return;
        });

        box.addEventListener('paste', e => {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
            [...pasted].slice(0, boxes.length - i).forEach((char, j) => {
                if (boxes[i + j]) {
                    boxes[i + j].value = char;
                    boxes[i + j].classList.add('filled');
                }
            });
            _syncOTPHidden(boxes);
            const next = Math.min(i + pasted.length, boxes.length - 1);
            boxes[next].focus();
        });
    });
}

function _syncOTPHidden(boxes) {
    const hidden = document.getElementById('otp_code');
    if (hidden) {
        hidden.value = [...boxes].map(b => b.value).join('');
    }
}

// ============================================================
// Live Username Availability Checker
// ============================================================
function initUsernameChecker() {
    const input = document.getElementById('username');
    const badge = document.getElementById('username-availability');
    if (!input || !badge) return;

    let debounceTimer;

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const val = input.value.trim();

        if (val.length < 3) {
            badge.innerHTML = '';
            return;
        }

        badge.className = 'availability-badge checking';
        badge.innerHTML = '<span class="spinner" style="width:12px;height:12px;border-width:1.5px;"></span> Checking...';

        debounceTimer = setTimeout(() => {
            fetch(`check-username.php?username=${encodeURIComponent(val)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.available) {
                        badge.className = 'availability-badge available';
                        badge.innerHTML = '✓ Available';
                    } else {
                        badge.className = 'availability-badge taken';
                        badge.innerHTML = '✕ Already taken';
                    }
                })
                .catch(() => { badge.innerHTML = ''; });
        }, 500);
    });
}

// ============================================================
// OTP Resend Countdown Timer
// ============================================================
function initResendTimer(seconds = 60) {
    const btn = document.getElementById('resend-btn');
    const countdown = document.getElementById('resend-countdown');
    if (!btn) return;

    let remaining = seconds;
    btn.disabled = true;

    const tick = () => {
        if (countdown) countdown.textContent = ` (${remaining}s)`;
        if (remaining <= 0) {
            btn.disabled = false;
            if (countdown) countdown.textContent = '';
            return;
        }
        remaining--;
        setTimeout(tick, 1000);
    };

    tick();
}

// ============================================================
// OTP Expiry Countdown (5 min)
// ============================================================
function initOTPExpiry(expiresInSeconds) {
    const el = document.getElementById('otp-timer');
    if (!el || !expiresInSeconds) return;

    let remaining = parseInt(expiresInSeconds);

    const tick = () => {
        if (remaining <= 0) {
            el.textContent = 'OTP expired';
            el.style.color = '#ef4444';
            return;
        }
        const m = Math.floor(remaining / 60).toString().padStart(2, '0');
        const s = (remaining % 60).toString().padStart(2, '0');
        el.textContent = `${m}:${s}`;
        remaining--;
        setTimeout(tick, 1000);
    };

    tick();
}

// ============================================================
// Animated Number Counters
// ============================================================
function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    if (!counters.length) return;

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);

            const el      = entry.target;
            const target  = parseInt(el.dataset.counter);
            const suffix  = el.dataset.suffix || '';
            const duration = 1800;
            const step     = target / (duration / 16);
            let current    = 0;

            const update = () => {
                current = Math.min(current + step, target);
                el.textContent = Math.floor(current).toLocaleString() + suffix;
                if (current < target) requestAnimationFrame(update);
            };

            requestAnimationFrame(update);
        });
    }, { threshold: 0.3 });

    counters.forEach(c => observer.observe(c));
}

// ============================================================
// Scroll Animations (Fade Up)
// ============================================================
function initScrollAnimations() {
    const els = document.querySelectorAll('.fade-up');
    if (!els.length) return;

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    els.forEach(el => observer.observe(el));
}

// ============================================================
// Navbar Scroll Effect
// ============================================================
function initNavbarScroll() {
    const navbar = document.querySelector('.navbar');
    if (!navbar) return;

    const update = () => {
        navbar.classList.toggle('scrolled', window.scrollY > 30);
    };

    window.addEventListener('scroll', update, { passive: true });
    update();
}

// ============================================================
// Dark Mode Toggle
// ============================================================
function initDarkMode() {
    const btn = document.getElementById('dark-toggle');
    if (!btn) return;

    const saved = localStorage.getItem('securestart-theme');
    if (saved === 'light') {
        document.body.classList.add('light-mode');
        btn.classList.add('light');
    }

    btn.addEventListener('click', () => {
        document.body.classList.toggle('light-mode');
        btn.classList.toggle('light');
        localStorage.setItem(
            'securestart-theme',
            document.body.classList.contains('light-mode') ? 'light' : 'dark'
        );
    });
}

// ============================================================
// Confirm Password Real-time Match
// ============================================================
function initPasswordConfirm() {
    const pass    = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    const hint    = document.getElementById('confirm-hint');
    if (!pass || !confirm || !hint) return;

    const check = () => {
        if (!confirm.value) { hint.textContent = ''; return; }
        if (pass.value === confirm.value) {
            hint.textContent = '✓ Passwords match';
            hint.style.color = '#6ee7b7';
            confirm.classList.remove('error');
        } else {
            hint.textContent = '✕ Passwords do not match';
            hint.style.color = '#fca5a5';
            confirm.classList.add('error');
        }
    };

    pass.addEventListener('input', check);
    confirm.addEventListener('input', check);
}

// ============================================================
// Mobile Sidebar Toggle
// ============================================================
function initMobileSidebar() {
    const hamburger = document.getElementById('sidebar-toggle');
    const sidebar   = document.querySelector('.sidebar');
    if (!hamburger || !sidebar) return;

    hamburger.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });

    // Close sidebar when clicking outside
    document.addEventListener('click', e => {
        if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });
}

// ============================================================
// Show PHP flash messages via Toast
// ============================================================
function showFlashToast() {
    const el = document.getElementById('flash-data');
    if (!el) return;
    const type = el.dataset.type;
    const msg  = el.dataset.message;
    if (type && msg) {
        setTimeout(() => Toast[type] ? Toast[type](msg) : Toast.info(msg), 300);
    }
}

// ============================================================
// Form Submit Loading State
// ============================================================
function initFormLoading() {
    document.querySelectorAll('form[data-loading]').forEach(form => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (!btn) return;
            btn.disabled = true;
            const original = btn.innerHTML;
            btn.innerHTML = `<span class="spinner"></span> ${btn.dataset.loadingText || 'Processing...'}`;
            // Restore after 10s fallback
            setTimeout(() => {
                btn.disabled = false;
                btn.innerHTML = original;
            }, 10000);
        });
    });
}

// ============================================================
// Initialize everything on DOM ready
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    Toast.init();
    initPasswordStrength();
    initPasswordToggles();
    initOTPInputs();
    initUsernameChecker();
    initScrollAnimations();
    initNavbarScroll();
    initDarkMode();
    initCounters();
    initPasswordConfirm();
    initMobileSidebar();
    showFlashToast();
    initFormLoading();
});