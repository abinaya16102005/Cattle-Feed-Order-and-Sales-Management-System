<?php
// FILE: feedms/manager_signup.php
// Manager Registration Form (Highest Security Level)

session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SENGAM FEEDS - Manager Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --manager-red: #dc3545;
            --manager-dark: #b02a37;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('images/bg-feed.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            padding: 40px 0;
        }
        
        .signup-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .signup-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.5);
            border-top: 5px solid var(--manager-red);
        }
        
        .brand-title {
            color: var(--manager-red);
            font-weight: 900;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
        }
        
        .form-control:focus {
            border-color: var(--manager-red);
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        
        .btn-register {
            background-color: var(--manager-red);
            border-color: var(--manager-red);
            color: white;
            font-weight: 600;
            padding: 12px;
            transition: all 0.3s;
        }
        
        .btn-register:hover {
            background-color: var(--manager-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.5);
        }
        
        .input-group-text {
            background-color: var(--manager-red);
            color: white;
            border: none;
        }
        
        .required {
            color: red;
        }
        
        .security-badge {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            display: inline-block;
        }
    </style>
</head>
<body>

    <div class="signup-container">
        <div class="signup-card">
            <!-- Brand Header -->
            <div class="text-center mb-4">
                <a href="index.php" class="text-decoration-none">
                    <i class="fas fa-user-shield fa-3x mb-2" style="color: var(--manager-red);"></i>
                    <h2 class="brand-title">SENGAM FEEDS</h2>
                </a>
                <p class="text-muted mt-2">Manager Registration</p>
                <span class="security-badge">
                    <i class="fas fa-shield-alt me-2"></i>ADMIN LEVEL ACCESS
                </span>
            </div>

            <!-- Security Warning -->
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Security Notice:</strong> Manager registration requires master authorization code. Unauthorized access attempts are logged and reported.
            </div>

            <!-- Error/Success Messages -->
            <?php
            if (isset($_GET['error'])) {
                $error = htmlspecialchars($_GET['error']);
                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>' . $error . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            }
            ?>

            <!-- Registration Form -->
            <form action="signup_process.php" method="POST" id="managerSignupForm">
                <input type="hidden" name="role" value="manager">
                
                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Manager Email <span class="required">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" class="form-control" id="email" name="email" 
                               placeholder="manager@sengamfeeds.com" required>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">Password <span class="required">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Create strong password" minlength="8" required>
                    </div>
                    <small class="text-muted">Minimum 8 characters, include numbers and symbols</small>
                </div>

                <!-- Confirm Password -->
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password <span class="required">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="Re-enter password" required>
                    </div>
                </div>

                <!-- Phone Number -->
                <div class="mb-3">
                    <label for="ph" class="form-label">Manager Contact <span class="required">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-phone"></i>
                        </span>
                        <input type="tel" class="form-control" id="ph" name="ph" 
                               placeholder="10-digit mobile number" pattern="[0-9]{10}" 
                               maxlength="10" required>
                    </div>
                </div>

                <!-- Master Authorization Code -->
                <div class="mb-3">
                    <label for="master_code" class="form-label">Master Authorization Code <span class="required">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-key"></i>
                        </span>
                        <input type="password" class="form-control" id="master_code" name="master_code" 
                               placeholder="Enter master authorization code" required>
                    </div>
                    <small class="text-danger">Only authorized personnel have access to this code</small>
                </div>

                <!-- Employee ID (Optional) -->
                <div class="mb-3">
                    <label for="employee_id" class="form-label">Employee ID (Optional)</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-id-badge"></i>
                        </span>
                        <input type="text" class="form-control" id="employee_id" name="employee_id" 
                               placeholder="Company employee ID">
                    </div>
                </div>

                <!-- Terms and Conditions -->
                <div class="mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="#" style="color: var(--manager-red);">Manager Code of Conduct</a>, 
                            <a href="#" style="color: var(--manager-red);">Confidentiality Agreement</a>, and 
                            <a href="#" style="color: var(--manager-red);">Security Protocols</a>
                        </label>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-register w-100">
                    <i class="fas fa-user-shield me-2"></i>Register as Manager
                </button>
            </form>

            <!-- Divider -->
            <hr class="my-4">

            <!-- Already Have Account -->
            <div class="text-center">
                <p class="mb-2">Already registered as manager?</p>
                <a href="admin_login.php" class="btn btn-outline-danger w-100 rounded-pill">
                    <i class="fas fa-sign-in-alt me-2"></i>Manager Login
                </a>
            </div>

            <!-- Back -->
            <div class="text-center mt-3">
                <a href="signup.php" class="text-muted text-decoration-none">
                    <i class="fas fa-arrow-left me-1"></i> Back to Role Selection
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Phone number validation
        document.getElementById('ph').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // Password strength and match validation
        document.getElementById('managerSignupForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            // Check password match
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            // Check password strength
            const hasNumber = /\d/.test(password);
            const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long!');
                return false;
            }
            
            if (!hasNumber || !hasSpecial) {
                e.preventDefault();
                alert('Password must include numbers and special characters for security!');
                return false;
            }
        });
    </script>
</body>
</html>