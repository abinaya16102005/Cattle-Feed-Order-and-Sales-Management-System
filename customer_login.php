<?php
// FILE: feedms/customer_login.php
// Customer Login Page - Enhanced with fixed redirect logic

session_start();

// If customer is already logged in, redirect to dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'customer') {
    header("Location: customer_home.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - SENGAM FEEDS</title>
    <meta name="description" content="Login to your SENGAM FEEDS account to manage orders and track deliveries">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        :root {
            --customer-primary: #27ae60;
            --customer-dark: #229954;
            --customer-accent: #2ecc71;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            /* ✅ UPDATED: Soft pastel green background */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            overflow: hidden;
        }

        /* Animated Background */
        .background-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .particle {
            position: absolute;
            width: 6px;
            height: 6px;
            /* ✅ UPDATED: Soft white particles that blend with pastel green */
            background: rgba(255, 255, 255, 0.7);
            border-radius: 50%;
            animation: float 15s infinite ease-in-out;
            opacity: 0.5;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); opacity: 0; }
            10%, 90% { opacity: 0.5; }
            50% { transform: translate(-100px, 100px); }
        }

        /* Login Container */
        .login-container {
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 1;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Login Card */
        .login-card {
            /* ✅ UPDATED: White card with green-tinted shadow to complement pastel bg */
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            padding: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 20px 60px rgba(39, 174, 96, 0.18);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--customer-primary), var(--customer-accent));
        }

        /* Brand Header */
        .brand-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .brand-logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, var(--customer-primary), var(--customer-dark));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(39, 174, 96, 0.4);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .brand-logo i {
            font-size: 2.5rem;
            color: white;
        }

        .brand-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.8rem;
            font-weight: 900;
            /* ✅ UPDATED: Dark green text to suit the light pastel card */
            color: #1e5631;
            margin-bottom: 0.5rem;
            letter-spacing: 2px;
        }

        .brand-subtitle {
            color: var(--customer-dark);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 3px;
            font-size: 0.9rem;
        }

        /* Alert Messages */
        .alert {
            border-radius: 15px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-danger {
            background: rgba(231, 76, 60, 0.12);
            color: #c0392b;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .alert-warning {
            background: rgba(243, 156, 18, 0.12);
            color: #d68910;
            border: 1px solid rgba(243, 156, 18, 0.3);
        }

        .alert-success {
            background: rgba(39, 174, 96, 0.12);
            color: #229954;
            border: 1px solid rgba(39, 174, 96, 0.3);
        }

        /* Form Elements */
        .form-label {
            /* ✅ UPDATED: Dark text for readability on white card */
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.75rem;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-control {
            /* ✅ UPDATED: Light input fields matching the clean card design */
            background: #f4faf6;
            border: 2px solid #c8e6c9;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            color: #2c3e50;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            background: #ffffff;
            border-color: var(--customer-accent);
            box-shadow: 0 0 20px rgba(46, 204, 113, 0.2);
            color: #2c3e50;
        }

        .form-control::placeholder {
            color: #a0b8a8;
        }

        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--customer-accent);
            z-index: 10;
        }

        .form-control.with-icon {
            padding-left: 3.5rem;
        }

        /* Password Toggle */
        .password-toggle {
            position: absolute;
            right: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #a0b8a8;
            cursor: pointer;
            transition: var(--transition);
            z-index: 10;
        }

        .password-toggle:hover {
            color: var(--customer-accent);
        }

        /* Remember Me */
        .form-check {
            margin: 1.5rem 0;
        }

        .form-check-input {
            width: 1.25rem;
            height: 1.25rem;
            border: 2px solid #c8e6c9;
            background-color: #f4faf6;
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: var(--customer-accent);
            border-color: var(--customer-accent);
        }

        .form-check-label {
            color: #5a7a6a;
            margin-left: 0.5rem;
            cursor: pointer;
        }

        /* Submit Button */
        .btn-login {
            width: 100%;
            padding: 1.25rem;
            background: linear-gradient(135deg, var(--customer-primary), var(--customer-dark));
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(39, 174, 96, 0.35);
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-login:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(39, 174, 96, 0.5);
        }

        .btn-login:active {
            transform: translateY(-1px);
        }

        /* Links */
        .login-links {
            margin-top: 2rem;
            text-align: center;
        }

        .login-links p {
            color: #7a9a8a !important;
        }

        .login-links a {
            color: var(--customer-dark);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            position: relative;
        }

        .login-links a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--customer-dark);
            transition: width 0.3s ease;
        }

        .login-links a:hover::after {
            width: 100%;
        }

        .login-links a:hover {
            color: #1e5631;
        }

        /* Back Button */
        .back-btn {
            position: absolute;
            top: 2rem;
            left: 2rem;
            /* ✅ UPDATED: White semi-transparent to suit pastel green bg */
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            color: #2c5f2e;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            z-index: 10;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.15);
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.95);
            color: #1e5631;
            transform: translateX(-5px);
        }

        /* Loading State */
        .btn-login.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .btn-login.loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            right: 1.5rem;
            top: 50%;
            transform: translateY(-50%);
        }

        @keyframes spin {
            to { transform: translateY(-50%) rotate(360deg); }
        }

        /* Responsive */
        @media (max-width: 576px) {
            .login-card {
                padding: 2rem 1.5rem;
            }

            .brand-title {
                font-size: 1.5rem;
            }

            .back-btn {
                top: 1rem;
                left: 1rem;
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>

    <!-- Background Animation -->
    <div class="background-animation" id="particles"></div>

    <!-- Back Button -->
    <a href="login.php" class="back-btn">
        <i class="fas fa-arrow-left me-2"></i> Back
    </a>

    <!-- Login Container -->
    <div class="login-container">
        <div class="login-card">
            <!-- Brand Header -->
            <div class="brand-header">
                <div class="brand-logo">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h1 class="brand-title">CUSTOMER LOGIN</h1>
                <p class="brand-subtitle">Sengam Feeds</p>
            </div>

            <!-- Error/Success Messages -->
            <?php
            if (isset($_GET['error'])) {
                $error_message = '';
                switch ($_GET['error']) {
                    case 'invalid_credentials':
                        $error_message = '<i class="fas fa-exclamation-circle me-2"></i><strong>Login Failed!</strong> Invalid username or password.';
                        $error_class = 'alert-danger';
                        break;
                    case 'unauthorized':
                        $error_message = '<i class="fas fa-lock me-2"></i><strong>Access Denied!</strong> Please log in to continue.';
                        $error_class = 'alert-warning';
                        break;
                    case 'session_expired':
                        $error_message = '<i class="fas fa-clock me-2"></i><strong>Session Expired!</strong> Please log in again.';
                        $error_class = 'alert-warning';
                        break;
                    default:
                        $error_message = '<i class="fas fa-exclamation-triangle me-2"></i><strong>Error!</strong> Something went wrong.';
                        $error_class = 'alert-danger';
                }
                
                if ($error_message) {
                    echo '<div class="alert ' . $error_class . '" role="alert">' . $error_message . '</div>';
                }
            }
            
            if (isset($_GET['success']) && $_GET['success'] == 'registered') {
                echo '<div class="alert alert-success" role="alert">
                        <i class="fas fa-check-circle me-2"></i><strong>Success!</strong> Account created. Please log in.
                      </div>';
            }
            ?>

            <!-- Login Form -->
            <form action="customer_login_process.php" method="POST" id="loginForm">
                <div class="mb-4">
                    <label for="Email id" class="form-label">
                        <i class="fas fa-user me-2"></i>Email id
                    </label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" 
                               class="form-control with-icon" 
                               id="username" 
                               name="username" 
                               placeholder="Enter your email id"
                               required
                               autocomplete="Email id"
                               autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock me-2"></i>Password
                    </label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" 
                               class="form-control with-icon" 
                               id="password" 
                               name="password" 
                               placeholder="Enter your password"
                               required
                               autocomplete="current-password">
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-check">
                    <input class="form-check-input" 
                           type="checkbox" 
                           id="remember" 
                           name="remember">
                    <label class="form-check-label" for="remember">
                        Remember me for 30 days
                    </label>
                </div>

                <button type="submit" class="btn btn-login" id="loginBtn">
                    <span>Login to Account</span>
                </button>
            </form>

            <!-- Links -->
            <div class="login-links">
                <p style="color: rgba(255,255,255,0.6); margin-bottom: 0.5rem;">
                    Don't have an account?
                </p>
                <a href="signup.php">
                    <i class="fas fa-user-plus me-1"></i> Register Now
                </a>
                <span style="color: #b0ccb8; margin: 0 1rem;">|</span>
                <a href="admin_login.php">
                    <i class="fas fa-shield-halved me-1"></i> Admin Login
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Generate Background Particles
        function createParticles() {
            const container = document.getElementById('particles');
            for (let i = 0; i < 50; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.top = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 15 + 's';
                container.appendChild(particle);
            }
        }
        createParticles();

        // Toggle Password Visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Form Submission with Loading State
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            btn.classList.add('loading');
            btn.querySelector('span').textContent = 'Logging in...';
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Prevent multiple form submissions
        let isSubmitting = false;
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            isSubmitting = true;
        });
    </script>
</body>
</html>