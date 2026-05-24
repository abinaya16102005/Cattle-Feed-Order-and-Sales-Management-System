<?php
// FILE: feedms/login.php
// Login Role Selector: Directs users to either the Customer or Admin login form.

session_start(); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SENGAM FEEDS - Select Login Type</title>
    <meta name="description" content="Login to SENGAM FEEDS - Choose between Customer and Admin access">
    
    <!-- Inter Font Import -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        :root {
            --primary-green: #155724;
            --primary-green-dark: #0c3e1b;
            --secondary-gold: #FFD700;
            --light-bg: #f8f9fa;
            --transition-smooth: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }
        
        /* Enhanced Login Container with Parallax Background */
        .login-selector-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(21, 87, 36, 0.95) 0%, rgba(0, 0, 0, 0.8) 100%), 
                        url('images/bg-feed.jpg') no-repeat center center fixed;
            background-size: cover;
            position: relative;
            padding: 2rem;
        }
        
        /* Animated background particles */
        .login-selector-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(255, 215, 0, 0.1) 0%, transparent 50%);
            animation: pulse 15s ease-in-out infinite;
            pointer-events: none;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }
        
        /* Enhanced Card Design */
        .selector-card {
            width: 90%;
            max-width: 800px;
            padding: 3rem;
            border-radius: 25px;
            background: rgba(255, 255, 255, 0.98) !important;
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            position: relative;
            z-index: 1;
            animation: slideUp 0.8s ease-out;
            border: 2px solid rgba(255, 215, 0, 0.3);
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
        
        /* Brand Logo Enhancement */
        .navbar-brand {
            font-size: 2rem;
            font-weight: 900;
            color: var(--primary-green) !important;
            text-decoration: none;
            display: inline-block;
            transition: var(--transition-smooth);
            letter-spacing: -0.5px;
        }
        
        .navbar-brand:hover {
            transform: scale(1.05);
        }
        
        .navbar-brand i {
            animation: rotate 3s ease-in-out infinite;
            display: inline-block;
        }
        
        @keyframes rotate {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(10deg); }
        }
        
        /* Title Styling */
        .card-body h2 {
            color: var(--primary-green);
            font-weight: 800;
            margin-top: 1.5rem;
            margin-bottom: 0.5rem;
            font-size: 2.2rem;
        }
        
        .card-body .text-muted {
            font-size: 1.1rem;
            margin-bottom: 2.5rem;
            color: #6c757d;
        }
        
        /* Enhanced Alert Messages */
        .alert {
            border-radius: 15px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            animation: slideDown 0.5s ease-out;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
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
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
        }
        
        .alert-warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #000;
        }
        
        .alert i {
            margin-right: 0.5rem;
            font-size: 1.2rem;
        }
        
        /* Enhanced Role Option Cards */
        .role-option {
            transition: var(--transition-smooth);
            cursor: pointer;
            border-radius: 20px;
            border: 3px solid transparent;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 3rem 2rem !important;
            position: relative;
            overflow: hidden;
            height: 100%;
        }
        
        .role-option::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--secondary-gold));
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }
        
        .role-option:hover::before {
            transform: scaleX(1);
        }
        
        .role-option:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            border-color: rgba(255, 215, 0, 0.5);
        }
        
        /* Customer Option Styling */
        .role-option.customer-option:hover {
            background: linear-gradient(135deg, #e6f7eb 0%, #d4f1dd 100%);
        }
        
        .role-option.customer-option i {
            color: #157347 !important;
            font-size: 5rem;
            margin-bottom: 1.5rem;
            transition: var(--transition-smooth);
        }
        
        .role-option.customer-option:hover i {
            transform: scale(1.2) rotate(5deg);
            color: var(--primary-green) !important;
        }
        
        /* Admin Option Styling */
        .role-option.admin-option:hover {
            background: linear-gradient(135deg, #ffe6e6 0%, #ffd4d4 100%);
        }
        
        .role-option.admin-option i {
            color: #dc3545 !important;
            font-size: 5rem;
            margin-bottom: 1.5rem;
            transition: var(--transition-smooth);
        }
        
        .role-option.admin-option:hover i {
            transform: scale(1.2) rotate(-5deg);
            color: #b02a37 !important;
        }
        
        /* Role Option Text */
        .role-option h4 {
            font-weight: 800;
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: #212529;
        }
        
        .role-option p {
            font-size: 1.05rem;
            color: #6c757d;
            margin-bottom: 0;
        }
        
        /* Link Styling */
        a {
            text-decoration: none !important;
            color: inherit;
        }
        
        /* Register Link Enhancement */
        .register-link {
            margin-top: 2.5rem;
            padding: 1.5rem;
            background: linear-gradient(135deg, rgba(21, 87, 36, 0.05) 0%, rgba(255, 215, 0, 0.05) 100%);
            border-radius: 15px;
            border: 2px dashed rgba(21, 87, 36, 0.3);
        }
        
        .register-link p {
            margin: 0;
            font-size: 1.1rem;
            color: #495057;
        }
        
        .register-link a {
            color: var(--primary-green);
            font-weight: 700;
            transition: var(--transition-smooth);
            position: relative;
        }
        
        .register-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary-gold);
            transition: width 0.3s ease;
        }
        
        .register-link a:hover::after {
            width: 100%;
        }
        
        .register-link a:hover {
            color: var(--primary-green-dark);
            transform: translateX(5px);
        }
        
        /* Back to Home Button */
        .back-home {
            position: absolute;
            top: 2rem;
            left: 2rem;
            z-index: 10;
        }
        
        .btn-back {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            transition: var(--transition-smooth);
        }
        
        .btn-back:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: var(--secondary-gold);
            color: white;
            transform: translateX(-5px);
        }
        
        /* Floating Elements Animation */
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        @keyframes floating {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .selector-card {
                padding: 2rem 1.5rem;
            }
            
            .card-body h2 {
                font-size: 1.8rem;
            }
            
            .role-option {
                padding: 2rem 1.5rem !important;
                margin-bottom: 1.5rem;
            }
            
            .role-option i {
                font-size: 4rem !important;
            }
            
            .role-option h4 {
                font-size: 1.5rem;
            }
            
            .back-home {
                top: 1rem;
                left: 1rem;
            }
            
            .btn-back {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }
        }
        
        /* Loading animation */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--primary-green);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.5s ease;
        }
        
        .loading-overlay.hidden {
            opacity: 0;
            pointer-events: none;
        }
        
        .loader {
            width: 50px;
            height: 50px;
            border: 5px solid rgba(255, 255, 255, 0.3);
            border-top-color: var(--secondary-gold);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loader"></div>
    </div>

    <!-- Back to Home Button -->
    <div class="back-home">
        <a href="index.php" class="btn btn-back">
            <i class="fas fa-arrow-left me-2"></i> Back to Home
        </a>
    </div>

    <div class="login-selector-container">
        <div class="card selector-card">
            <div class="card-body text-center">
                <!-- Enhanced Brand Logo -->
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-seedling fa-2x me-2"></i>
                    <span class="floating">SENGAM FEEDS</span>
                </a>
                
                <h2>Select Your Role</h2>
                <p class="text-muted">Choose your access type to continue</p>

                <!-- PHP: Display Error Messages -->
                <?php
                    if (isset($_GET['error'])) {
                        $error_type = $_GET['error'];
                        
                        if ($error_type == 'invalid_credentials') {
                            echo '<div class="alert alert-danger" role="alert">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <strong>Login Failed!</strong> Invalid username or password. Please try again.
                                  </div>';
                        } elseif ($error_type == 'unauthorized') {
                            echo '<div class="alert alert-warning" role="alert">
                                    <i class="fas fa-lock"></i>
                                    <strong>Access Denied!</strong> You must log in to access that page.
                                  </div>';
                        } elseif ($error_type == 'session_expired') {
                            echo '<div class="alert alert-warning" role="alert">
                                    <i class="fas fa-clock"></i>
                                    <strong>Session Expired!</strong> Please log in again to continue.
                                  </div>';
                        }
                    }
                    
                    if (isset($_GET['message']) && $_GET['message'] == 'logout_success') {
                        echo '<div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle"></i>
                                <strong>Logged Out Successfully!</strong> Come back soon.
                              </div>';
                    }
                ?>
                
                <div class="row g-4">
                    
                    <!-- Customer Login Option -->
                    <div class="col-md-6">
                        <a href="customer_login.php">
                            <div class="role-option customer-option">
                                <i class="fas fa-user-alt"></i>
                                <h4>Customer Login</h4>
                                <p>Access your feed orders, order history, and manage your account</p>
                            </div>
                        </a>
                    </div>

                    <!-- Admin Login Option -->
                    <div class="col-md-6">
                        <a href="admin_login.php">
                            <div class="role-option admin-option">
                                <i class="fas fa-user-shield"></i>
                                <h4>Admin Login</h4>
                                <p>Manage products, users, orders, and system settings</p>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Register Link -->
                <div class="register-link text-center">
                    <p>
                        <i class="fas fa-user-plus me-2"></i>
                        Don't have an account? 
                        <a href="signup.php">
                            Register Here <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Loading overlay
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loadingOverlay').classList.add('hidden');
            }, 500);
        });

        // Add click animation to role options
        const roleOptions = document.querySelectorAll('.role-option');
        roleOptions.forEach(option => {
            option.addEventListener('click', function(e) {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 200);
            });
        });

        // Add hover sound effect (optional - can be enabled if you add sound files)
        roleOptions.forEach(option => {
            option.addEventListener('mouseenter', function() {
                // Optional: Add hover sound here
                // new Audio('hover-sound.mp3').play();
            });
        });

        // Prevent double-click
        let clickTimeout;
        document.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function(e) {
                if (clickTimeout) {
                    e.preventDefault();
                    return false;
                }
                clickTimeout = setTimeout(() => {
                    clickTimeout = null;
                }, 1000);
            });
        });

        // Add keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === '1') {
                window.location.href = 'customer_login.php';
            } else if (e.key === '2') {
                window.location.href = 'admin_login.php';
            } else if (e.key === 'Escape') {
                window.location.href = 'index.php';
            }
        });

        // Alert auto-dismiss after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>