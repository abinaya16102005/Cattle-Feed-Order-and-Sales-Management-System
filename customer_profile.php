<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: customer_login.php");
    exit();
}

$cus_id = $_SESSION['user_id'];

// Fetch customer details
$sql = "SELECT cname, email, ph, address FROM customers WHERE cus_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $cus_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Account Settings</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-green:  #155724;
            --primary-light:  #27ae60;
            --secondary-gold: #FFD700;
            --pastel-start:   #c8e6c9;
            --pastel-mid:     #a5d6a7;
            --pastel-end:     #b2dfdb;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* ✅ Pastel Green background */
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--pastel-start) 0%, var(--pastel-mid) 50%, var(--pastel-end) 100%);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background:
                radial-gradient(circle at 20% 50%, rgba(255,255,255,0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255,255,255,0.15) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* ✅ Back button uses primary green */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary-green);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 30px;
            animation: fadeInLeft 0.6s ease;
        }

        .back-btn:hover {
            background: #0c3e1b;
            color: white;
            transform: translateX(-5px);
        }

        .profile-wrapper {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            animation: fadeInUp 0.8s ease;
        }

        .profile-sidebar {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(21, 87, 36, 0.15);
            text-align: center;
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        /* ✅ Avatar uses primary green */
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3rem;
            color: white;
            font-weight: 700;
            box-shadow: 0 8px 20px rgba(21, 87, 36, 0.35);
            animation: scaleIn 0.6s ease;
        }

        .profile-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .profile-role {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        .profile-stats {
            display: flex;
            justify-content: space-around;
            padding-top: 20px;
            border-top: 2px solid #e8f5e9;
        }

        .stat-item { text-align: center; }

        /* ✅ Stat number uses primary green */
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-green);
        }

        .stat-label {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
        }

        .profile-main {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(21, 87, 36, 0.15);
        }

        .profile-header {
            margin-bottom: 30px;
            animation: fadeInDown 0.6s ease;
        }

        .profile-header h1 {
            font-size: 2rem;
            color: var(--primary-green);
            margin-bottom: 5px;
        }

        .profile-header p { color: #666; font-size: 1rem; }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideInRight 0.5s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #155724;
        }

        .alert-icon { font-size: 1.5rem; }

        .form-group {
            margin-bottom: 25px;
            animation: fadeIn 0.6s ease;
            animation-fill-mode: both;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }
        .form-group:nth-child(4) { animation-delay: 0.4s; }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
        }

        /* ✅ Input focus uses primary green */
        .form-input {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #c8e6c9;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(21, 87, 36, 0.1);
        }

        .form-input:read-only {
            background: #f8f9fa;
            color: #666;
            cursor: not-allowed;
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
            font-family: 'Inter', sans-serif;
        }

        .input-icon { position: relative; }

        .input-icon .form-input { padding-left: 45px; }

        .input-icon::before {
            content: attr(data-icon);
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
            color: #999;
            z-index: 1;
        }

        .input-icon.textarea-icon::before {
            top: 20px;
            transform: none;
        }

        .form-hint {
            font-size: 0.85rem;
            color: #666;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 35px;
        }

        .btn {
            padding: 14px 30px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* ✅ Save button uses primary green */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            color: white;
            flex: 1;
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.35);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(21, 87, 36, 0.45);
            background: linear-gradient(135deg, #0c3e1b 0%, var(--primary-green) 100%);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #666;
        }

        .btn-secondary:hover { background: #e0e0e0; }

        /* ✅ Info card uses green tones */
        .info-card {
            background: linear-gradient(135deg, #e8f5e9, #dcedc8);
            border-radius: 12px;
            padding: 20px;
            margin-top: 30px;
            border-left: 4px solid var(--primary-green);
        }

        .info-card h3 {
            color: var(--primary-green);
            font-size: 1.1rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-card p {
            color: #555;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* Animations */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-30px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        @keyframes scaleIn {
            from { opacity: 0; transform: scale(0.8); }
            to   { opacity: 1; transform: scale(1); }
        }
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(30px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        @media (max-width: 768px) {
            .profile-wrapper { grid-template-columns: 1fr; }
            .profile-sidebar  { position: static; }
            .btn-group        { flex-direction: column; }
            .profile-main     { padding: 25px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="customer_home.php" class="back-btn">
            <span>←</span> Back to Dashboard
        </a>

        <div class="profile-wrapper">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="avatar">
                    <?php echo strtoupper(substr($customer['cname'], 0, 1)); ?>
                </div>
                <div class="profile-name"><?php echo htmlspecialchars($customer['cname']); ?></div>
                <div class="profile-role">Customer Account</div>

                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-number">ID</div>
                        <div class="stat-label">#<?php echo $cus_id; ?></div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">✓</div>
                        <div class="stat-label">Verified</div>
                    </div>
                </div>
            </div>

            <!-- Main Profile Form -->
            <div class="profile-main">
                <div class="profile-header">
                    <h1>Profile Settings</h1>
                    <p>Manage your account information and preferences</p>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">
                        <span class="alert-icon">✓</span>
                        <span>Profile updated successfully!</span>
                    </div>
                <?php endif; ?>

                <form method="post" action="customer_profile_process.php" id="profileForm">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <div class="input-icon" data-icon="👤">
                            <input type="text"
                                   name="name"
                                   class="form-input"
                                   value="<?php echo htmlspecialchars($customer['cname']); ?>"
                                   required
                                   placeholder="Enter your full name">
                        </div>
                        <div class="form-hint">💡 This name will be used for all your orders</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <div class="input-icon" data-icon="✉️">
                            <input type="email"
                                   class="form-input"
                                   value="<?php echo htmlspecialchars($customer['email']); ?>"
                                   readonly>
                        </div>
                        <div class="form-hint">🔒 Email cannot be changed for security reasons</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <div class="input-icon" data-icon="📱">
                            <input type="text"
                                   name="phone"
                                   class="form-input"
                                   value="<?php echo htmlspecialchars($customer['ph']); ?>"
                                   placeholder="Enter your phone number"
                                   pattern="[0-9]{10}"
                                   title="Please enter a valid 10-digit phone number"
                                   required>
                        </div>
                        <div class="form-hint">📞 Used for order updates and notifications</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Delivery Address</label>
                        <div class="input-icon textarea-icon" data-icon="📍">
                            <textarea name="address"
                                      class="form-input form-textarea"
                                      placeholder="Enter your complete delivery address"
                                      required><?php echo htmlspecialchars($customer['address']); ?></textarea>
                        </div>
                        <div class="form-hint">🏠 Include street, city, state, and PIN code for accurate delivery</div>
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <span>💾</span> Save Changes
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <span>↺</span> Reset
                        </button>
                    </div>
                </form>

                <div class="info-card">
                    <h3>🛡️ Account Security</h3>
                    <p>Your account information is encrypted and secure. We never share your personal data with third parties. For additional security options, contact support.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const phone   = document.querySelector('input[name="phone"]').value;
            const address = document.querySelector('textarea[name="address"]').value;

            if (phone && !/^[0-9]{10}$/.test(phone)) {
                e.preventDefault();
                alert('Please enter a valid 10-digit phone number');
                return;
            }
            if (!address.trim()) {
                e.preventDefault();
                alert('Please enter your delivery address');
                return;
            }
        });

        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.01)';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>