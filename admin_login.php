<?php
// FILE: feedms/admin_login.php
session_start();

if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: admin_home.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - SENGAM FEEDS</title>
    <meta name="description" content="Secure admin login portal for SENGAM FEEDS management system">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Orbitron:wght@700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --admin-primary: #e74c3c;
            --admin-dark:    #c0392b;
            --admin-accent:  #f39c12;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            /* ✅ Pastel green background — matches all other pages */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            overflow: hidden;
        }

        /* Floating particles */
        .background-animation {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            pointer-events: none;
            z-index: 0;
        }

        .particle {
            position: absolute;
            width: 6px; height: 6px;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 50%;
            animation: float 15s infinite ease-in-out;
            opacity: 0.5;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); opacity: 0; }
            10%, 90%  { opacity: 0.5; }
            50%       { transform: translate(80px, -120px); }
        }

        /* Login container */
        .login-container {
            width: 100%;
            max-width: 460px;
            position: relative;
            z-index: 1;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ✅ Card — white with red-accent top stripe */
        .login-card {
            background: rgba(255, 255, 255, 0.93);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            padding: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 20px 60px rgba(231, 76, 60, 0.15);
            position: relative;
            overflow: hidden;
        }

        /* Red top stripe — keeps the admin identity distinct */
        .login-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--admin-primary), var(--admin-accent));
        }

        /* Brand */
        .brand-header { text-align: center; margin-bottom: 2.5rem; }

        .brand-logo {
            width: 80px; height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, var(--admin-primary), var(--admin-dark));
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 30px rgba(231, 76, 60, 0.35);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50%       { transform: scale(1.05); }
        }

        .brand-logo i { font-size: 2.5rem; color: white; }

        .brand-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.8rem; font-weight: 900;
            /* ✅ Dark text for readability on white card */
            color: #2c1810;
            margin-bottom: 0.5rem; letter-spacing: 2px;
        }

        .brand-subtitle {
            color: var(--admin-primary);
            font-weight: 600; text-transform: uppercase;
            letter-spacing: 3px; font-size: 0.9rem;
        }

        /* Alerts */
        .alert {
            border-radius: 14px; border: none;
            padding: 1rem 1.5rem; margin-bottom: 1.5rem;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-15px); }
            to   { opacity: 1; transform: translateY(0); }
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

        /* Form labels — dark for white card */
        .form-label {
            color: #2c3e50;
            font-weight: 600; margin-bottom: 0.75rem;
            font-size: 0.95rem; text-transform: uppercase; letter-spacing: 1px;
        }

        /* ✅ Inputs — light green tint to subtly blend with page bg */
        .form-control {
            background: #f4faf6;
            border: 2px solid #c8e6c9;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            color: #2c3e50; font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            background: #ffffff;
            border-color: var(--admin-accent);
            box-shadow: 0 0 0 4px rgba(243, 156, 18, 0.15);
            color: #2c3e50;
        }

        .form-control::placeholder { color: #a0b8a8; }

        .input-group { position: relative; }

        .input-icon {
            position: absolute;
            left: 1.25rem; top: 50%;
            transform: translateY(-50%);
            color: var(--admin-accent);
            z-index: 10;
        }

        .form-control.with-icon { padding-left: 3.5rem; }

        /* Password toggle */
        .password-toggle {
            position: absolute; right: 1.25rem; top: 50%;
            transform: translateY(-50%);
            background: none; border: none;
            color: #a0b8a8; cursor: pointer;
            transition: var(--transition); z-index: 10;
        }

        .password-toggle:hover { color: var(--admin-accent); }

        /* Remember me */
        .form-check { margin: 1.5rem 0; }

        .form-check-input {
            width: 1.25rem; height: 1.25rem;
            border: 2px solid #c8e6c9;
            background-color: #f4faf6; cursor: pointer;
        }

        .form-check-input:checked {
            background-color: var(--admin-accent);
            border-color: var(--admin-accent);
        }

        .form-check-label { color: #5a6a7a; margin-left: 0.5rem; cursor: pointer; }

        /* Login button — keeps red/admin identity */
        .btn-login {
            width: 100%; padding: 1.25rem;
            background: linear-gradient(135deg, var(--admin-primary), var(--admin-dark));
            border: none; border-radius: 12px;
            color: white; font-weight: 700;
            font-size: 1.1rem; text-transform: uppercase;
            letter-spacing: 2px; transition: var(--transition);
            position: relative; overflow: hidden;
            box-shadow: 0 10px 30px rgba(231, 76, 60, 0.35);
            font-family: 'Poppins', sans-serif;
        }

        .btn-login::before {
            content: '';
            position: absolute; top: 50%; left: 50%;
            width: 0; height: 0; border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-login:hover::before { width: 300px; height: 300px; }
        .btn-login:hover { transform: translateY(-3px); box-shadow: 0 15px 40px rgba(231, 76, 60, 0.5); }
        .btn-login:active { transform: translateY(-1px); }

        /* Loading */
        .btn-login.loading { pointer-events: none; opacity: 0.7; }

        .btn-login.loading::after {
            content: '';
            position: absolute;
            width: 20px; height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top-color: white; border-radius: 50%;
            animation: spin 1s linear infinite;
            right: 1.5rem; top: 50%;
            transform: translateY(-50%);
        }

        @keyframes spin { to { transform: translateY(-50%) rotate(360deg); } }

        /* Links */
        .login-links { margin-top: 2rem; text-align: center; }

        .login-links a {
            color: var(--admin-primary);
            text-decoration: none; font-weight: 600;
            transition: var(--transition); position: relative;
        }

        .login-links a::after {
            content: '';
            position: absolute; bottom: -2px; left: 0;
            width: 0; height: 2px;
            background: var(--admin-primary);
            transition: width 0.3s ease;
        }

        .login-links a:hover::after { width: 100%; }
        .login-links a:hover { color: var(--admin-dark); }

        /* Back button — white semi-transparent to suit pastel green bg */
        .back-btn {
            position: absolute;
            top: 1.5rem; left: 1.5rem;
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            color: #2c5f2e;
            padding: 0.6rem 1.25rem;
            border-radius: 12px; text-decoration: none;
            font-weight: 600; font-size: 0.9rem;
            transition: var(--transition); z-index: 10;
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.12);
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.95);
            color: #1e5631; transform: translateX(-4px);
        }

        /* Responsive */
        @media (max-width: 576px) {
            .login-card { padding: 2rem 1.5rem; }
            .brand-title { font-size: 1.5rem; }
            .back-btn { top: 1rem; left: 1rem; }
        }
    </style>
</head>
<body>

    <div class="background-animation" id="particles"></div>

    <a href="login.php" class="back-btn">
        <i class="fas fa-arrow-left me-2"></i>Back
    </a>

    <div class="login-container">
        <div class="login-card">

            <!-- Brand Header -->
            <div class="brand-header">
                <div class="brand-logo">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <h1 class="brand-title">ADMIN LOGIN</h1>
                <p class="brand-subtitle">Command Center</p>
            </div>

            <!-- Error Messages -->
            <?php
            if (isset($_GET['error'])) {
                switch ($_GET['error']) {
                    case 'invalid_credentials':
                        echo '<div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <strong>Login Failed!</strong> Invalid username or password.
                              </div>';
                        break;
                    case 'unauthorized':
                        echo '<div class="alert alert-warning" role="alert">
                                <i class="fas fa-lock me-2"></i>
                                <strong>Access Denied!</strong> Please log in to continue.
                              </div>';
                        break;
                    case 'session_expired':
                        echo '<div class="alert alert-warning" role="alert">
                                <i class="fas fa-clock me-2"></i>
                                <strong>Session Expired!</strong> Please log in again.
                              </div>';
                        break;
                    default:
                        echo '<div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Error!</strong> Something went wrong.
                              </div>';
                }
            }
            ?>

            <!-- Login Form -->
            <form action="admin_login_process.php" method="POST" id="loginForm" autocomplete="off">

                <div class="mb-4">
                    <label for="username" class="form-label">
                        <i class="fas fa-user me-2"></i>Email ID
                    </label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text"
                               class="form-control with-icon"
                               id="username"
                               name="username"
                               placeholder="Enter your email ID"
                               required
                               autocomplete="username"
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
                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                    <label class="form-check-label" for="remember">
                        Remember me for 30 days
                    </label>
                </div>

                <button type="submit" class="btn btn-login" id="loginBtn">
                    <span>Login to Dashboard</span>
                </button>
            </form>

            <!-- Links -->
            <div class="login-links">
                <p style="color:#7a9a8a; margin-bottom:0.5rem;">Not an admin?</p>
                <a href="customer_login.php">
                    <i class="fas fa-user me-1"></i> Customer Login
                </a>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Generate floating particles
        (function createParticles() {
            const container = document.getElementById('particles');
            for (let i = 0; i < 40; i++) {
                const p = document.createElement('div');
                p.className = 'particle';
                p.style.left  = Math.random() * 100 + '%';
                p.style.top   = Math.random() * 100 + '%';
                p.style.animationDelay    = (Math.random() * 15) + 's';
                p.style.animationDuration = (12 + Math.random() * 8) + 's';
                container.appendChild(p);
            }
        })();

        // Toggle password visibility
        function togglePassword() {
            const input = document.getElementById('password');
            const icon  = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Loading state on submit
        let submitting = false;
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (submitting) { e.preventDefault(); return; }
            submitting = true;
            const btn = document.getElementById('loginBtn');
            btn.classList.add('loading');
            btn.querySelector('span').textContent = 'Logging in...';
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(a => {
                a.style.transition = 'opacity 0.5s';
                a.style.opacity = '0';
                setTimeout(() => a.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>