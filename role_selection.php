<?php
session_start();

// Error message handling
$error_message = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_credentials':
            $error_message = "Invalid username or password. Please try again.";
            break;
        case 'missing_fields':
            $error_message = "Please enter both username and password.";
            break;
        case 'db_error':
            $error_message = "Database connection error. Please try again later.";
            break;
        case 'unauthorized':
            $error_message = "Access denied. Please log in to continue.";
            break;
        default:
            $error_message = "An unknown error occurred.";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SENGAM FEEDS - Select Login Type</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap');
        body {
            font-family: 'Inter', sans-serif;
            background-image: url('bg-feed.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        .blur-card {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(8px);
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4">

<div class="blur-card w-full max-w-lg mx-auto rounded-3xl p-10 shadow-2xl transition-all duration-300 hover:scale-[1.01]">

    <!-- Logo -->
    <div class="text-center mb-8">
        <svg class="w-12 h-12 mx-auto text-green-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
        </svg>
        <h1 class="text-3xl font-extrabold text-green-600 tracking-wider">SENGAM Feeds</h1>
    </div>

    <h2 class="text-2xl font-bold text-center text-gray-800 mb-2">Select Your Role</h2>
    <p class="text-center text-gray-600 mb-6">Are you a Customer or an Administrator?</p>

    <!-- Show Error Message -->
    <?php if ($error_message != ""): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl text-center font-semibold mb-6">
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <!-- Options -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

        <!-- Customer Login -->
        <a href="customer_login.php" class="p-6 rounded-xl text-center border-4 border-transparent hover:border-green-400 shadow-lg hover:shadow-xl transition duration-300">
            <svg class="w-10 h-10 mx-auto text-green-600 mb-3" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
            </svg>
            <h3 class="text-lg font-bold text-gray-800">Customer Login</h3>
            <p class="text-sm text-gray-500">Access orders & feed history.</p>
        </a>

        <!-- Admin Login -->
        <a href="admin_login.php" class="p-6 rounded-xl text-center border-4 border-transparent hover:border-red-400 shadow-lg hover:shadow-xl transition duration-300">
            <svg class="w-10 h-10 mx-auto text-red-600 mb-3" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-1 6h2v6h-2V7zm0 8h2v2h-2v-2z"/>
            </svg>
            <h3 class="text-lg font-bold text-gray-800">Admin Login</h3>
            <p class="text-sm text-gray-500">Manage products, users & system settings.</p>
        </a>
    </div>

    <p class="text-center text-sm text-gray-600">
        Don’t have an account?
        <a href="signup.php" class="text-green-600 font-semibold hover:text-green-700">Register Here</a>
    </p>

</div>
</body>
</html>
