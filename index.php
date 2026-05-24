<?php
// FILE: feedms/index.php
// Enhanced with Registration Role Selection

session_start();

$is_logged_in = false; 
$username = "Customer"; 

if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    $is_logged_in = true;
    $username = htmlspecialchars($_SESSION['username']);
    $role = isset($_SESSION['role']) ? $_SESSION['role'] : 'customer';
    $dashboard_link = ($role === 'admin') ? 'admin_home.php' : 'customer_home.php';
} else {
    $role = 'guest';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SENGAM FEEDS - Premium Animal Nutrition</title>
    <meta name="description" content="SENGAM FEEDS - Leading provider of quality cattle and poultry feed across Tamil Nadu. Trusted nutrition for optimal growth and productivity.">
    
    <!-- Inter Font Import -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-green: #155724;
            --primary-green-dark: #0c3e1b;
            --secondary-gold: #FFD700;
            --light-bg: #f8f9fa;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --transition-smooth: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--light-bg);
            color: #212529;
            overflow-x: hidden;
        }

        /* Enhanced Navigation Bar */
        .navbar {
            background: rgba(255, 255, 255, 0.98) !important;
            backdrop-filter: blur(10px);
            transition: var(--transition-smooth);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
        }
        
        .navbar.scrolled {
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            color: var(--primary-green) !important;
            font-size: 1.75rem;
            font-weight: 900;
            letter-spacing: -0.5px;
            transition: var(--transition-smooth);
        }
        
        .navbar-brand:hover {
            transform: scale(1.05);
        }
        
        .nav-link {
            font-weight: 500;
            color: #212529 !important;
            position: relative;
            transition: var(--transition-smooth);
            padding: 0.5rem 1rem !important;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 3px;
            background: var(--secondary-gold);
            transition: var(--transition-smooth);
            transform: translateX(-50%);
        }
        
        .nav-link:hover::after,
        .nav-link.active::after {
            width: 70%;
        }
        
        .nav-link:hover {
            color: var(--primary-green) !important;
        }
        
        .btn-brand-primary {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 0.65rem 1.5rem;
            transition: var(--transition-smooth);
            border-radius: 25px;
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.3);
        }
        
        .btn-brand-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(21, 87, 36, 0.4);
            color: #fff;
        }

        /* Enhanced Register Dropdown */
        .dropdown-register .dropdown-toggle {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 0.65rem 1.5rem;
            border-radius: 25px;
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.3);
            transition: var(--transition-smooth);
        }

        .dropdown-register .dropdown-toggle:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(21, 87, 36, 0.4);
        }

        .dropdown-register .dropdown-menu {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            padding: 0.5rem;
            margin-top: 0.5rem;
        }

        .dropdown-register .dropdown-item {
            border-radius: 10px;
            padding: 0.75rem 1.25rem;
            font-weight: 600;
            transition: var(--transition-smooth);
            margin: 0.25rem 0;
        }

        .dropdown-register .dropdown-item:hover {
            background: linear-gradient(135deg, rgba(21, 87, 36, 0.1), rgba(12, 62, 27, 0.1));
            transform: translateX(5px);
        }

        .dropdown-register .dropdown-item i {
            width: 20px;
            text-align: center;
        }

        /* Login Button */
        .btn-login {
            background: transparent;
            border: 2px solid #212529;
            color: #212529;
            font-weight: 600;
            padding: 0.65rem 1.5rem;
            border-radius: 25px;
            transition: var(--transition-smooth);
        }

        .btn-login:hover {
            background: #212529;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(33, 37, 41, 0.3);
        }

        /* Enhanced Hero Section with Parallax Effect */
        .hero-section {
            height: 100vh;
            min-height: 600px;
            background-image: url('images/indeximage.png'); 
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
        }
        
        .hero-section::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, rgba(21, 87, 36, 0.8) 0%, rgba(0, 0, 0, 0) 100%);
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 900px;
            animation: fadeInUp 1s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .hero-section .display-3 {
            font-weight: 900;
            text-shadow: 2px 2px 15px rgba(0, 0, 0, 0.8);
            line-height: 1.2;
            margin-bottom: 1.5rem;
        }
        
        .hero-section .lead {
            font-weight: 500;
            font-size: 1.5rem;
            color: var(--secondary-gold);
            text-shadow: 1px 1px 5px rgba(0, 0, 0, 0.9);
            margin-bottom: 1rem;
        }
        
        .hero-section .subtitle {
            font-size: 1.1rem;
            font-weight: 300;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
        }
        
        /* Enhanced Call to Action Button */
        .btn-cta {
            background: linear-gradient(135deg, var(--secondary-gold) 0%, #ffeb3b 100%);
            border: none;
            color: var(--primary-green);
            font-weight: 800;
            padding: 1.2rem 3rem;
            font-size: 1.3rem;
            transition: var(--transition-smooth);
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.5);
            border-radius: 50px;
            position: relative;
            overflow: hidden;
        }
        
        .btn-cta::before {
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
        
        .btn-cta:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-cta:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(255, 215, 0, 0.7);
            color: var(--primary-green);
        }
        
        .btn-cta i {
            transition: transform 0.3s ease;
        }
        
        .btn-cta:hover i {
            transform: translateX(5px);
        }
        
        /* Enhanced Section Title */
        .section-title {
            color: var(--primary-green);
            font-weight: 800;
            padding-bottom: 15px;
            border-bottom: 5px solid var(--secondary-gold);
            display: inline-block;
            margin-bottom: 4rem;
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            position: relative;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 50%;
            height: 5px;
            background: var(--primary-green);
        }

        /* Enhanced Product Cards */
        .product-card {
            transition: var(--transition-smooth);
            border-radius: 20px;
            border: none;
            box-shadow: var(--card-shadow);
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            overflow: hidden;
            position: relative;
        }
        
        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--secondary-gold));
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }
        
        .product-card:hover::before {
            transform: scaleX(1);
        }
        
        .product-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
        }
        
        .product-card i {
            font-size: 5rem;
            margin-bottom: 1.5rem;
            transition: var(--transition-smooth);
        }
        
        .product-card:hover i {
            transform: scale(1.1) rotate(5deg);
        }
        
        .product-card .btn-outline-primary,
        .product-card .btn-outline-success {
            border-width: 2px;
            font-weight: 700;
            padding: 0.75rem 2rem;
            transition: var(--transition-smooth);
        }
        
        .product-card .btn-outline-primary:hover,
        .product-card .btn-outline-success:hover {
            transform: scale(1.05);
        }
        
        /* Enhanced Carousel */
        .carousel-item {
            transition: transform 0.6s ease-in-out;
        }
        
        .carousel-inner {
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
        }
        
        .carousel-caption {
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8), transparent);
            padding: 2rem;
            border-radius: 15px 15px 0 0;
        }
        
        .carousel-caption h5 {
            font-size: 1.8rem;
            text-shadow: 2px 2px 10px rgba(0, 0, 0, 0.8);
        }
        
        .carousel-control-prev-icon,
        .carousel-control-next-icon {
            width: 3rem;
            height: 3rem;
            background-color: rgba(21, 87, 36, 0.8);
            border-radius: 50%;
        }

        /* Enhanced Features */
        .feature-item {
            border-radius: 20px;
            transition: var(--transition-smooth);
            padding: 2.5rem;
            height: 100%;
            background: white;
            border: 2px solid transparent;
        }
        
        .feature-item:hover {
            background: linear-gradient(135deg, #e6f7eb 0%, #d4f1dd 100%);
            border-color: var(--secondary-gold);
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(21, 87, 36, 0.15);
        }
        
        .feature-icon {
            color: var(--secondary-gold);
            font-size: 4rem;
            margin-bottom: 1.5rem;
            transition: var(--transition-smooth);
        }
        
        .feature-item:hover .feature-icon {
            transform: scale(1.15) rotate(10deg);
        }
        
        /* Enhanced Support CTA Section */
        .support-cta-section {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
            color: white;
            padding: 6rem 0;
            position: relative;
            overflow: hidden;
        }
        
        .support-cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.1) 0%, transparent 70%);
            animation: pulse 15s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .support-cta {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            padding: 4rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        
        .support-cta .btn-warning {
            padding: 1rem 3rem;
            font-size: 1.2rem;
            border-radius: 50px;
            font-weight: 700;
            transition: var(--transition-smooth);
            box-shadow: 0 8px 20px rgba(255, 193, 7, 0.4);
        }
        
        .support-cta .btn-warning:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(255, 193, 7, 0.6);
        }
        
        /* Technologies Section Enhancement */
        .tech-card {
            transition: var(--transition-smooth);
            padding: 2rem;
            border-radius: 15px;
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .tech-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        
        .tech-card i {
            transition: var(--transition-smooth);
        }
        
        .tech-card:hover i {
            transform: scale(1.2) rotate(360deg);
        }
        
        /* Enhanced Footer */
        footer {
            background: linear-gradient(135deg, #111 0%, #1a1a1a 100%);
            position: relative;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--secondary-gold), var(--primary-green));
        }
        
        footer a {
            transition: var(--transition-smooth);
            position: relative;
        }
        
        footer a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary-gold);
            transition: width 0.3s ease;
        }
        
        footer a:hover::after {
            width: 100%;
        }
        
        footer a:hover {
            color: var(--secondary-gold) !important;
            transform: translateX(5px);
        }
        
        footer .fab:hover {
            transform: translateY(-5px) scale(1.2);
        }
        
        /* WhatsApp Button Enhancement */
        .whatsapp-float {
            width: 60px;
            height: 60px;
            bottom: 30px;
            right: 30px;
            box-shadow: 0 8px 20px rgba(37, 211, 102, 0.5);
            z-index: 1000;
            transition: var(--transition-smooth);
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
        
        .whatsapp-float:hover {
            transform: scale(1.15);
            box-shadow: 0 12px 30px rgba(37, 211, 102, 0.7);
        }
        
        .whatsapp-float i {
            font-size: 2rem;
        }
        
        /* Scroll to top button */
        .scroll-to-top {
            position: fixed;
            bottom: 100px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: var(--primary-green);
            color: white;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 999;
            transition: var(--transition-smooth);
            box-shadow: 0 5px 15px rgba(21, 87, 36, 0.4);
        }
        
        .scroll-to-top:hover {
            background: var(--primary-green-dark);
            transform: translateY(-5px);
        }
        
        .scroll-to-top.show {
            display: flex;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .hero-section {
                height: 100vh;
                background-attachment: scroll;
            }
            
            .hero-section .display-3 {
                font-size: 2rem;
            }
            
            .btn-cta {
                padding: 1rem 2rem;
                font-size: 1.1rem;
            }
            
            .support-cta {
                padding: 2rem;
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

    <!-- Enhanced Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container py-2">
            <a class="navbar-brand" href="#">
                <i class="fas fa-leaf me-2" style="color: var(--secondary-gold);"></i>
                SENGAM FEEDS
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="#">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="products.php">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About Us</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <?php 
                        if ($is_logged_in) {
                            echo '<span class="navbar-text me-3 fw-bold text-dark">
                                    <i class="fas fa-user-circle me-1"></i> Welcome, ' . $username . '
                                  </span>';
                            echo '<a href="' . $dashboard_link . '" class="btn btn-outline-success me-2 rounded-pill fw-medium">
                                    <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                                  </a>';
                            echo '<a href="logout.php" class="btn btn-danger rounded-pill fw-medium">
                                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                                  </a>';
                        } else {
                            echo '
                            <!-- Register Dropdown -->
                            <div class="dropdown dropdown-register me-3">
                                <button class="btn dropdown-toggle" type="button" id="registerDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user-plus me-1"></i> Register
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="registerDropdown">
                                    <li>
                                        <a class="dropdown-item text-success" href="signup.php?role=customer">
                                            <i class="fas fa-user me-2 text-success"></i> Register as Customer
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item text-primary" href="signup.php?role=staff">
                                            <i class="fas fa-user-tie me-2 text-primary"></i> Register as Staff
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item text-danger" href="signup.php?role=manager">
                                            <i class="fas fa-user-shield me-2 text-danger"></i> Register as Manager
                                        </a>
                                    </li>
                                </ul>
                            </div>
                            
                            <!-- Login Button (No Dropdown) -->
                            <a href="login.php" class="btn btn-login">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>';
                        }
                    ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Enhanced Hero Section -->
    <header class="hero-section d-flex align-items-center">
        <div class="container text-center hero-content">
            <h1 class="display-3 fw-bolder mb-3 text-uppercase" data-aos="fade-up">
                Nourish Growth, Harvest Success.
            </h1>
            <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                SENGAM: The Trusted Name in Animal Nutrition Across Tamil Nadu
            </p>
            <p class="subtitle mb-5 px-md-5 d-none d-sm-block" data-aos="fade-up" data-aos-delay="200">
                We are the trusted source for superior nutrition, fostering optimal growth and productivity across Tamil Nadu farms.
            </p>
            <a href="products.php" class="btn btn-cta rounded-pill" data-aos="zoom-in" data-aos-delay="300">
                Explore Products <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </header>

    <!-- Enhanced Product Categories -->
    <section class="py-5 bg-white" id="categories">
        <div class="container">
            <div class="text-center" data-aos="fade-up">
                <h2 class="section-title">Our Specialty Feeds</h2>
            </div>
            <div class="row justify-content-center g-4">
                <div class="col-md-6 col-lg-5" data-aos="fade-right" data-aos-delay="100">
                    <div class="card h-100 product-card">
                        <div class="card-body text-center p-4 p-md-5">
                            <i class="fas fa-cow mb-3 text-primary"></i>
                            <h5 class="card-title fw-bolder fs-4 text-dark mb-3">Cattle Feed</h5>
                            <p class="card-text text-muted">Optimally formulated for maximum milk yield, enhanced reproduction, and overall bovine health in the local climate.</p>
                            <a href="products.php?cat=cattle" class="btn btn-outline-primary mt-3 rounded-pill fw-bold">
                                Browse Cattle Feed <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-5" data-aos="fade-left" data-aos-delay="100">
                    <div class="card h-100 product-card">
                        <div class="card-body text-center p-4 p-md-5">
                            <i class="fas fa-feather-alt mb-3 text-success"></i>
                            <h5 class="card-title fw-bolder fs-4 text-dark mb-3">Poultry Feed</h5>
                            <p class="card-text text-muted">Specialized nutrition for layers and broilers, ensuring strong egg production, lower mortality, and faster, healthier weight gain.</p>
                            <a href="products.php?cat=poultry" class="btn btn-outline-success mt-3 rounded-pill fw-bold">
                                Browse Poultry Feed <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Enhanced Product Slideshow -->
    <section class="py-5 slideshow-section" data-aos="fade-up">
        <div class="container">
            <div class="text-center">
                <h2 class="section-title">Quality In Action</h2>
            </div>
            <div id="feedCarousel" class="carousel slide shadow-lg" data-bs-ride="carousel" data-bs-interval="4000" style="border-radius: 15px;">
                <div class="carousel-indicators">
                    <button type="button" data-bs-target="#feedCarousel" data-bs-slide-to="0" class="active"></button>
                    <button type="button" data-bs-target="#feedCarousel" data-bs-slide-to="1"></button>
                    <button type="button" data-bs-target="#feedCarousel" data-bs-slide-to="2"></button>
                    <button type="button" data-bs-target="#feedCarousel" data-bs-slide-to="3"></button>
                </div>
                <div class="carousel-inner" style="border-radius: 15px;">
                    <div class="carousel-item active">
                        <img src="images/first_slide.jpg" class="d-block w-100" style="max-height: 450px; object-fit: cover;" alt="High Protein Cattle Feed">
                        <div class="carousel-caption d-none d-md-block">
                            <h5 class="fw-bold">High Protein Cattle Feed</h5>
                            <p class="fw-light">Maximise milk yield and bovine health with our balanced nutrition.</p>
                        </div>
                    </div>
                    <div class="carousel-item">
                        <img src="images/poultry.jfif" class="d-block w-100" style="max-height: 450px; object-fit: cover;" alt="Premium Poultry Layer Feed">
                        <div class="carousel-caption d-none d-md-block">
                            <h5 class="fw-bold">Premium Poultry Layer Feed</h5>
                            <p class="fw-light">Guaranteed quality for superior egg production and bird vitality.</p>
                        </div>
                    </div>
                    <div class="carousel-item">
                        <img src="images/raw.jfif" class="d-block w-100" style="max-height: 450px; object-fit: cover;" alt="Raw Ingredients">
                        <div class="carousel-caption d-none d-md-block">
                            <h5 class="fw-bold">Tested Quality Ingredients</h5>
                            <p class="fw-light">Sourced locally and rigorously tested for the highest nutritional value.</p>
                        </div>
                    </div>
                    <div class="carousel-item">
                        <img src="images/formulation.jfif" class="d-block w-100" style="max-height: 450px; object-fit: cover;" alt="Premium Feed Formulation">
                        <div class="carousel-caption d-none d-md-block">
                            <h5 class="fw-bold">Balanced Nutrition</h5>
                            <p class="fw-light">Scientifically formulated to meet the specific needs of modern livestock farming.</p>
                        </div>
                    </div>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#feedCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#feedCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon"></span>
                </button>
            </div>
        </div>
    </section>

    <!-- Enhanced Features -->
    <section class="py-5 bg-white" id="about">
        <div class="container">
            <div class="text-center" data-aos="fade-up">
                <h2 class="section-title">The SENGAM Advantage</h2>
            </div>
            <div class="row text-center g-4">
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-item">
                        <i class="fas fa-flask feature-icon"></i>
                        <h5 class="fw-bold text-dark mb-2">Scientific Purity</h5>
                        <p class="text-secondary">Strict quality control ensures optimal, contaminant-free nutrition in every bag.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-item">
                        <i class="fas fa-globe-asia feature-icon"></i>
                        <h5 class="fw-bold text-dark mb-2">Local Focus</h5>
                        <p class="text-secondary">Finest, freshest ingredients sourced directly from local farmers.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-item">
                        <i class="fas fa-truck feature-icon"></i>
                        <h5 class="fw-bold text-dark mb-2">Rapid Delivery</h5>
                        <p class="text-secondary">Fast, reliable delivery service straight to your farm gate.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-item">
                        <i class="fas fa-chalkboard-teacher feature-icon"></i>
                        <h5 class="fw-bold text-dark mb-2">Expert Partnership</h5>
                        <p class="text-secondary">Expert veterinary and nutritional consultation to maximize productivity.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Enhanced Expert Support CTA -->
    <section class="support-cta-section" id="expert-support">
        <div class="container">
            <div class="support-cta text-center" data-aos="zoom-in">
                <i class="fas fa-headset fa-4x mb-4 text-warning"></i>
                <h3 class="fw-bolder display-6 mb-3">Need Instant Advice?</h3>
                <p class="lead mb-4 fw-light">Our dedicated team of nutritionists is <strong>Always On</strong> to assist you.</p>
                <a href="mailto:sengamfeeds@gmail.com" class="btn btn-warning btn-lg rounded-pill fw-bolder px-5">
                    <i class="fas fa-envelope me-2"></i> Contact an Expert
                </a>
            </div>
        </div>
    </section>

    <!-- Enhanced Technologies Section -->
    <section class="py-5 bg-light" id="technologies">
        <div class="container">
            <div class="text-center" data-aos="fade-up">
                <h2 class="section-title">Technologies & Programming Concepts Used</h2>
            </div>

            <div class="row g-4 mt-4">
                <div class="col-md-6 col-lg-3 text-center" data-aos="fade-up" data-aos-delay="100">
                    <div class="tech-card">
                        <i class="fab fa-php fa-3x text-primary mb-3"></i>
                        <h5 class="fw-bold">PHP</h5>
                        <p class="text-muted">
                            Used for server-side scripting, session management, authentication,
                            role-based access (Admin & Customer), and backend logic.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 text-center" data-aos="fade-up" data-aos-delay="200">
                    <div class="tech-card">
                        <i class="fas fa-database fa-3x text-success mb-3"></i>
                        <h5 class="fw-bold">MySQL</h5>
                        <p class="text-muted">
                            Used to store and manage customer details, admin data, products,
                            orders, and login credentials securely.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 text-center" data-aos="fade-up" data-aos-delay="300">
                    <div class="tech-card">
                        <i class="fab fa-html5 fa-3x text-danger mb-3"></i>
                        <h5 class="fw-bold">HTML5 & CSS3</h5>
                        <p class="text-muted">
                            Used to structure and design responsive web pages with
                            modern layouts, animations, and user-friendly UI.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 text-center" data-aos="fade-up" data-aos-delay="400">
                    <div class="tech-card">
                        <i class="fab fa-bootstrap fa-3x" style="color: #7952b3;" mb-3></i>
                        <h5 class="fw-bold">Bootstrap 5</h5>
                        <p class="text-muted">
                            Used for responsive design, grid system, navigation bar,
                            carousel slider, cards, and mobile-friendly interface.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
                    
    <!-- Enhanced Footer -->
    <footer class="text-white py-5" id="contact">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4" data-aos="fade-up">
                    <h5 class="fw-bolder mb-3 text-uppercase" style="color: var(--secondary-gold);">
                        <i class="fas fa-leaf me-2"></i> SENGAM FEEDS
                    </h5>
                    <p class="text-white-50">Fostering healthy livestock and supporting farming prosperity through superior, tested nutrition.</p>
                    <div class="mt-4">
                        <a href="#" class="text-warning me-3"><i class="fab fa-facebook-square fa-2x"></i></a>
                        <a href="#" class="text-warning me-3"><i class="fab fa-twitter-square fa-2x"></i></a>
                        <a href="#" class="text-warning"><i class="fab fa-instagram-square fa-2x"></i></a>
                    </div>
                </div>
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="100">
                    <h5 class="mb-3 text-light fw-bold">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Home</a></li>
                        <li class="mb-2"><a href="products.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Products Catalog</a></li>
                        <li class="mb-2"><a href="#about" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Our Story</a></li>
                        <li class="mb-2"><a href="signup.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Customer Registration</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <h5 class="mb-3 text-light fw-bold">Regional Contact</h5>
                    <ul class="list-unstyled text-white-50">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2"></i> 
                            192, Maruthur Village,<br>
                            <span class="ms-4">Dharapuram, Tamil Nadu 642206</span>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2"></i> 
                            <a href="tel:+919344920420" class="text-white-50 text-decoration-none">+91 93449 20420</a>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2"></i> 
                            <a href="mailto:sengamfeeds@gmail.com" class="text-white-50 text-decoration-none">sengamfeeds@gmail.com</a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="text-center pt-4 border-top border-secondary mt-3">
                <small class="text-white-50">&copy; 2024 SENGAM FEEDS. All Rights Reserved. | Designed with <i class="fas fa-heart text-danger"></i> for Farmers</small>
            </div>
        </div>
    </footer>

    <!-- WhatsApp Floating Button -->
    <a href="https://wa.me/919344920420" class="whatsapp-float position-fixed d-flex align-items-center justify-content-center text-white text-decoration-none" target="_blank" title="Chat on WhatsApp" style="background-color: #25d366; border-radius: 50%;">
        <i class="fab fa-whatsapp"></i>
    </a>

    <!-- Scroll to Top Button -->
    <div class="scroll-to-top" id="scrollToTop">
        <i class="fas fa-arrow-up"></i>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AOS Animation Library -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Loading overlay
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loadingOverlay').classList.add('hidden');
            }, 500);
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Scroll to top button
        const scrollToTopBtn = document.getElementById('scrollToTop');
        
        window.addEventListener('scroll', function() {
            if (window.scrollY > 300) {
                scrollToTopBtn.classList.add('show');
            } else {
                scrollToTopBtn.classList.remove('show');
            }
        });

        scrollToTopBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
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

        // Add hover effect to product cards
        const productCards = document.querySelectorAll('.product-card');
        productCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Carousel auto-pause on hover
        const carousel = document.querySelector('#feedCarousel');
        if (carousel) {
            carousel.addEventListener('mouseenter', function() {
                bootstrap.Carousel.getInstance(carousel).pause();
            });
            carousel.addEventListener('mouseleave', function() {
                bootstrap.Carousel.getInstance(carousel).cycle();
            });
        }
    </script>
</body>
</html>