<?php
session_start();

$role = $_GET['role'] ?? 'customer';

if (!in_array($role, ['customer','staff','manager'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($role); ?> Signup - SENGAM FEEDS</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            <?php
            // Role-specific colors
            $colors = [
                'customer' => ['primary' => '#27ae60', 'dark' => '#229954', 'light' => '#2ecc71'],
                'staff' => ['primary' => '#3498db', 'dark' => '#2980b9', 'light' => '#5dade2'],
                'manager' => ['primary' => '#e74c3c', 'dark' => '#c0392b', 'light' => '#ec7063']
            ];
            $current = $colors[$role];
            ?>
            --primary-color: <?php echo $current['primary']; ?>;
            --primary-dark: <?php echo $current['dark']; ?>;
            --primary-light: <?php echo $current['light']; ?>;
        }

        body {
            font-family: 'Poppins', sans-serif;
            /* ✅ UPDATED: Pastel green background gradient */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background Particles */
        .particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }

        .particle {
            position: absolute;
            width: 10px;
            height: 10px;
            /* ✅ UPDATED: Soft green-white particles to blend with pastel background */
            background: rgba(255, 255, 255, 0.6);
            border-radius: 50%;
            animation: float 15s infinite;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) translateX(0);
                opacity: 0;
            }
            10%, 90% {
                opacity: 1;
            }
            50% {
                transform: translateY(-100vh) translateX(100px);
            }
        }

        .particle:nth-child(1) { left: 10%; animation-delay: 0s; }
        .particle:nth-child(2) { left: 20%; animation-delay: 2s; }
        .particle:nth-child(3) { left: 30%; animation-delay: 4s; }
        .particle:nth-child(4) { left: 40%; animation-delay: 6s; }
        .particle:nth-child(5) { left: 50%; animation-delay: 8s; }
        .particle:nth-child(6) { left: 60%; animation-delay: 10s; }
        .particle:nth-child(7) { left: 70%; animation-delay: 12s; }
        .particle:nth-child(8) { left: 80%; animation-delay: 14s; }
        .particle:nth-child(9) { left: 90%; animation-delay: 16s; }

        /* Main Container */
        .signup-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            box-shadow: 0 30px 80px rgba(39, 174, 96, 0.2);
            max-width: 500px;
            width: 100%;
            padding: 50px 40px;
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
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

        /* Header */
        .signup-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .role-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }

        .role-icon i {
            font-size: 2.5rem;
            color: white;
        }

        h2 {
            color: #2c3e50;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #7f8c8d;
            font-size: 0.95rem;
            font-weight: 400;
        }

        /* Form Styling */
        .form-group {
            position: relative;
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
            font-size: 1.1rem;
            z-index: 1;
        }

        input[type="email"],
        input[type="text"],
        input[type="password"],
        textarea {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        input:focus,
        textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
            padding-top: 15px;
        }

        /* Password Strength Indicator */
        .password-strength {
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        /* Submit Button */
        button[type="submit"] {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 1.1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }

        button[type="submit"]::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        button[type="submit"]:hover::before {
            width: 400px;
            height: 400px;
        }

        button[type="submit"]:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }

        button[type="submit"]:active {
            transform: translateY(-1px);
        }

        /* Back to Home Link */
        .back-link {
            text-align: center;
            margin-top: 25px;
        }

        .back-link a {
            color: #7f8c8d;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-link a:hover {
            color: var(--primary-color);
            transform: translateX(-5px);
        }

        /* Role Badge */
        .role-badge {
            display: inline-block;
            padding: 8px 20px;
            background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
            color: white;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
        }

        /* Floating Labels Effect */
        .form-group.focused label {
            color: var(--primary-color);
        }

        /* Loading State */
        button[type="submit"].loading {
            pointer-events: none;
            opacity: 0.7;
        }

        button[type="submit"].loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: translateY(-50%) rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 600px) {
            .signup-container {
                padding: 40px 25px;
            }

            h2 {
                font-size: 1.6rem;
            }

            .role-icon {
                width: 70px;
                height: 70px;
            }

            .role-icon i {
                font-size: 2rem;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }
    </style>
</head>
<body>

    <!-- Animated Background Particles -->
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <!-- Main Signup Container -->
    <div class="signup-container">
        
        <!-- Header Section -->
        <div class="signup-header">
            <div class="role-icon">
                <i class="fas <?php 
                    echo $role == 'customer' ? 'fa-user' : 
                        ($role == 'staff' ? 'fa-user-tie' : 'fa-user-shield'); 
                ?>"></i>
            </div>
            
            <div class="role-badge">
                <i class="fas fa-tag"></i> <?php echo ucfirst($role); ?> Account
            </div>
            
            <h2><?php echo ucfirst($role); ?> Registration</h2>
            <p class="subtitle">Join SENGAM FEEDS - Premium Animal Nutrition</p>
        </div>

        <!-- Registration Form -->
        <form method="POST" action="signup_process.php" id="signupForm">
            <input type="hidden" name="role" value="<?php echo $role; ?>">

            <?php if ($role == 'customer'): ?>
            <!-- Customer-specific: Full Name -->
            <div class="form-group">
                <label><i class="fas fa-user me-1"></i> Full Name</label>
                <div class="input-wrapper">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" name="fullname" placeholder="Enter your full name" required>
                </div>
            </div>
            <?php endif; ?>

            <!-- Email Field -->
            <div class="form-group">
                <label><i class="fas fa-envelope me-1"></i> Email Address</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" placeholder="your@email.com" required>
                </div>
            </div>

            <!-- Phone Field -->
            <div class="form-group">
                <label><i class="fas fa-phone me-1"></i> Phone Number</label>
                <div class="input-wrapper">
                    <i class="fas fa-phone input-icon"></i>
                    <input type="text" name="phone" placeholder="10-digit phone number" 
                           pattern="[0-9]{10}" maxlength="10" required>
                </div>
            </div>

            <?php if ($role == 'customer'): ?>
            <!-- Customer-specific: Address -->
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt me-1"></i> Delivery Address</label>
                <div class="input-wrapper">
                    <i class="fas fa-map-marker-alt input-icon"></i>
                    <textarea name="address" placeholder="Enter your complete delivery address" required></textarea>
                </div>
            </div>
            <?php endif; ?>

            <!-- Password Field -->
            <div class="form-group">
                <label><i class="fas fa-lock me-1"></i> Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" id="password" 
                           placeholder="Create a strong password" minlength="6" required>
                </div>
                <div class="password-strength">
                    <div class="password-strength-bar" id="strengthBar"></div>
                </div>
            </div>

            <!-- Confirm Password Field -->
            <div class="form-group">
                <label><i class="fas fa-lock me-1"></i> Confirm Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="confirm_password" id="confirmPassword" 
                           placeholder="Re-enter your password" required>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="submitBtn">
                <i class="fas fa-user-plus me-2"></i>
                <span>Create Account</span>
            </button>
        </form>

        <!-- Back Link -->
        <div class="back-link">
            <a href="index.php">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Home</span>
            </a>
        </div>
    </div>

    <script>
        // Password Strength Indicator
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strengthBar');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Check password strength
            if (password.length >= 6) strength += 25;
            if (password.length >= 10) strength += 25;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 25;
            if (/[0-9]/.test(password)) strength += 25;

            // Update bar width
            strengthBar.style.width = strength + '%';
            
            // Update bar color based on strength
            if (strength <= 25) {
                strengthBar.style.background = '#e74c3c';
            } else if (strength <= 50) {
                strengthBar.style.background = '#f39c12';
            } else if (strength <= 75) {
                strengthBar.style.background = '#3498db';
            } else {
                strengthBar.style.background = '#27ae60';
            }
        });

        // Form Validation
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('⚠️ Passwords do not match! Please check and try again.');
                return false;
            }

            // Add loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.classList.add('loading');
            submitBtn.querySelector('span').textContent = 'Creating Account...';
        });

        // Phone Number Validation (only digits)
        const phoneInput = document.querySelector('input[name="phone"]');
        if (phoneInput) {
            phoneInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
            });
        }

        // Focus Effect for Form Groups
        const formGroups = document.querySelectorAll('.form-group');
        formGroups.forEach(group => {
            const input = group.querySelector('input, textarea');
            if (input) {
                input.addEventListener('focus', () => {
                    group.classList.add('focused');
                });
                input.addEventListener('blur', () => {
                    group.classList.remove('focused');
                });
            }
        });

        // Prevent Multiple Submissions
        let isSubmitting = false;
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            isSubmitting = true;
        });
    </script>

</body>
</html>