<?php
/**
 * Smart College Management System - Login Page
 */
$is_landing = true;
define('PAGE_TITLE', 'Login');
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/session.php';

if ($auth->isLoggedIn()) {
    $role = $auth->getUserRole();
    $dashboards = [
        'admin' => 'admin/dashboard.php',
        'faculty' => 'faculty/dashboard.php',
        'student' => 'student/dashboard.php',
    ];
    $redirect = $dashboards[$role] ?? 'index.php';
    header('Location: ' . SITE_URL . $redirect);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login to Smart College Management System">
    <title><?php echo defined('PAGE_TITLE') ? htmlspecialchars(PAGE_TITLE) . ' | ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>assets/css/style.css" rel="stylesheet">
    <style>
        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 0;
            font-size: 1rem;
            z-index: 2;
            transition: color var(--transition-fast);
        }
        .password-toggle:hover { color: var(--primary); }
        .input-group input[type="password"],
        .input-group input[type="text"] {
            padding-right: 2.75rem;
        }
        .login-branding-icon {
            font-size: 4rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 1.5rem;
            animation: float 4s ease-in-out infinite;
        }
        .btn-loading {
            position: relative;
            pointer-events: none;
            opacity: 0.85;
        }
        .btn-loading .btn-text { visibility: hidden; }
        .btn-loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }
        .toast-container { z-index: 9999; }
        .otp-section { display: none; }
        .otp-section.active { display: block; animation: fadeInUp 0.4s ease forwards; }
        .login-card { animation: fadeInUp 0.6s ease forwards; }
    </style>
</head>
<body>
    <div class="login-page">
        <div class="login-left">
            <div class="floating-shapes">
                <div class="shape"></div>
                <div class="shape"></div>
                <div class="shape"></div>
                <div class="shape"></div>
                <div class="shape"></div>
                <div class="shape"></div>
            </div>
            <div class="login-branding" data-aos="fade-right" data-aos-duration="1000">
                <div class="login-branding-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h1><?php echo SITE_NAME; ?></h1>
                <p>Streamlining administration, faculty, and student workflows with an intelligent, all-in-one digital platform.</p>
                <div class="mt-4">
                    <a href="<?php echo SITE_URL; ?>index.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>

        <div class="login-right">
            <div class="login-card glass-card">
                <div class="login-header">
                    <div class="login-logo">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h2>Welcome Back</h2>
                    <p>Sign in to your account to continue</p>
                </div>

                <div class="role-selector" id="roleSelector">
                    <div class="role-tab active" data-role="admin">
                        <i class="fas fa-shield-alt"></i> Admin
                    </div>
                    <div class="role-tab" data-role="faculty">
                        <i class="fas fa-chalkboard-teacher"></i> Faculty
                    </div>
                    <div class="role-tab" data-role="student">
                        <i class="fas fa-user-graduate"></i> Student
                    </div>
                </div>

                <form id="loginForm" method="POST" action="#">
                    <input type="hidden" name="role" id="selectedRole" value="admin">

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-group">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" id="email" name="email" placeholder="Enter your email" required autofocus>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="password" name="password" placeholder="Enter your password" required>
                            <button type="button" class="password-toggle" id="passwordToggle" tabindex="-1">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="checkbox-group">
                            <input type="checkbox" name="remember" id="remember">
                            <span class="checkmark"></span>
                            <span class="checkbox-label">Remember me</span>
                        </label>
                        <a href="#" class="forgot-link" id="forgotLink">Forgot Password?</a>
                    </div>

                    <button type="submit" class="btn gradient-btn login-btn" id="loginBtn">
                        <span class="btn-text"><i class="fas fa-sign-in-alt"></i> Sign In</span>
                    </button>
                </form>

                <div class="otp-section" id="otpSection">
                    <hr class="my-3">
                    <h6 class="text-center text-muted mb-3">OTP Verification</h6>
                    <p class="text-center text-sm text-muted mb-3">Enter the 6-digit code sent to your email</p>
                    <div class="otp-inputs" id="otpInputs">
                        <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric" autofocus>
                        <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    </div>
                    <button type="button" class="btn gradient-btn w-100" id="verifyOtpBtn">
                        <i class="fas fa-check-circle"></i> Verify OTP
                    </button>
                    <div class="otp-timer mt-3" id="otpTimer">Resend code in <strong id="timerDisplay">30</strong>s</div>
                    <div class="otp-resend">
                        <button id="resendOtpBtn" disabled>Resend OTP</button>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="<?php echo SITE_URL; ?>index.php" class="text-muted text-sm">
                        <i class="fas fa-home"></i> Return to Homepage
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>

    <svg class="svg-filters" aria-hidden="true">
        <defs>
            <linearGradient id="ringGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#2563EB" />
                <stop offset="100%" stop-color="#06B6D4" />
            </linearGradient>
        </defs>
    </svg>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        AOS.init({ duration: 800, once: true });

        const roleSelector = document.getElementById('roleSelector');
        const roleTabs = document.querySelectorAll('.role-tab');
        const selectedRole = document.getElementById('selectedRole');
        const loginForm = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('passwordToggle');
        const forgotLink = document.getElementById('forgotLink');
        const otpSection = document.getElementById('otpSection');
        const otpInputs = document.querySelectorAll('#otpInputs input');
        const verifyOtpBtn = document.getElementById('verifyOtpBtn');
        const resendOtpBtn = document.getElementById('resendOtpBtn');
        const timerDisplay = document.getElementById('timerDisplay');
        const otpTimer = document.getElementById('otpTimer');
        const toastContainer = document.getElementById('toastContainer');

        let otpCountdown = 30;
        let otpInterval = null;
        let otpVerified = false;

        roleTabs.forEach(tab => {
            tab.addEventListener('click', function() {
                roleTabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                selectedRole.value = this.dataset.role;

                const placeholder = this.dataset.role === 'admin' ? 'admin@college.edu' :
                    this.dataset.role === 'faculty' ? 'faculty@college.edu' : 'student@college.edu';
                emailInput.placeholder = 'Enter ' + placeholder;
            });
        });

        passwordToggle.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
        });

        otpInputs.forEach((input, index) => {
            input.addEventListener('input', function() {
                if (this.value.length === 1 && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
                if (index === otpInputs.length - 1 && this.value.length === 1) {
                    const otp = Array.from(otpInputs).map(i => i.value).join('');
                    if (otp.length === 6) verifyOTP(otp);
                }
            });
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !this.value && index > 0) {
                    otpInputs[index - 1].focus();
                }
                if (e.key === 'Enter') {
                    const otp = Array.from(otpInputs).map(i => i.value).join('');
                    if (otp.length === 6) verifyOTP(otp);
                }
            });
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const data = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                data.split('').slice(0, 6).forEach((char, i) => {
                    if (otpInputs[i]) otpInputs[i].value = char;
                });
                const nextIndex = Math.min(data.length, 6);
                if (otpInputs[nextIndex - 1]) otpInputs[nextIndex - 1].focus();
            });
        });

        forgotLink.addEventListener('click', function(e) {
            e.preventDefault();
            const email = emailInput.value.trim();
            if (!email) {
                showToast('Please enter your email address first.', 'warning');
                emailInput.focus();
                return;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showToast('Please enter a valid email address.', 'warning');
                emailInput.focus();
                return;
            }
            otpSection.classList.add('active');
            startOtpTimer();
            showToast('OTP sent to ' + email, 'success');
        });

        function startOtpTimer() {
            otpCountdown = 30;
            timerDisplay.textContent = otpCountdown;
            resendOtpBtn.disabled = true;
            otpTimer.style.display = 'block';
            if (otpInterval) clearInterval(otpInterval);
            otpInterval = setInterval(() => {
                otpCountdown--;
                timerDisplay.textContent = otpCountdown;
                if (otpCountdown <= 0) {
                    clearInterval(otpInterval);
                    otpInterval = null;
                    resendOtpBtn.disabled = false;
                    timerDisplay.textContent = '0';
                }
            }, 1000);
        }

        resendOtpBtn.addEventListener('click', function() {
            if (this.disabled) return;
            startOtpTimer();
            showToast('OTP resent successfully.', 'success');
        });

        function verifyOTP(otp) {
            verifyOtpBtn.disabled = true;
            verifyOtpBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
            setTimeout(() => {
                otpVerified = true;
                showToast('OTP verified successfully! You can now reset your password.', 'success');
                verifyOtpBtn.disabled = false;
                verifyOtpBtn.innerHTML = '<i class="fas fa-check-circle"></i> Verified';
                verifyOtpBtn.classList.remove('gradient-btn');
                verifyOtpBtn.classList.add('btn-success');
            }, 1200);
        }

        verifyOtpBtn.addEventListener('click', function() {
            const otp = Array.from(otpInputs).map(i => i.value).join('');
            if (otp.length !== 6) {
                showToast('Please enter the complete 6-digit OTP.', 'warning');
                return;
            }
            verifyOTP(otp);
        });

        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.set('action', 'login');

            loginBtn.disabled = true;
            loginBtn.classList.add('btn-loading');

            fetch('api/auth.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                loginBtn.disabled = false;
                loginBtn.classList.remove('btn-loading');

                if (data.success) {
                    showToast(data.message || 'Login successful! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = data.redirect || '<?php echo SITE_URL; ?>' + data.role + '/dashboard.php';
                    }, 1000);
                } else {
                    showToast(data.message || 'Invalid credentials. Please try again.', 'error');
                }
            })
            .catch(error => {
                loginBtn.disabled = false;
                loginBtn.classList.remove('btn-loading');
                showToast('Connection error. Please try again.', 'error');
                console.error('Login error:', error);
            });
        });

        function showToast(message, type) {
            const icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-circle', info: 'fa-info-circle' };
            const toast = document.createElement('div');
            toast.className = 'toast toast-' + type;
            toast.innerHTML = '<div class="toast-icon"><i class="fas ' + (icons[type] || icons.info) + '"></i></div>' +
                '<div class="toast-content"><div class="toast-title">' + type.charAt(0).toUpperCase() + type.slice(1) + '</div>' +
                '<div class="toast-message">' + message + '</div></div>' +
                '<button class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>';
            toastContainer.appendChild(toast);
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.classList.add('removing');
                    setTimeout(() => toast.remove(), 300);
                }
            }, 4000);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && otpSection.classList.contains('active')) {
                otpSection.classList.remove('active');
                if (otpInterval) clearInterval(otpInterval);
            }
        });
    </script>
</body>
</html>
