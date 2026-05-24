<?php
// FILE: feedms/customer_home.php
// Enhanced Premium Customer Dashboard - Fixed Username Display
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

// Fetch customer details from database
$customer_sql = "SELECT cname, email, ph FROM customers WHERE cus_id = ?";
$stmt = $conn->prepare($customer_sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer_result = $stmt->get_result();

if ($customer_result->num_rows > 0) {
    $customer_data = $customer_result->fetch_assoc();
    $customer_name = $customer_data['cname'];
    $customer_email = $customer_data['email'];
    $_SESSION['username'] = $customer_name;
} else {
    $customer_name = 'Customer';
    $customer_email = '';
}
$stmt->close();

// Get comprehensive statistics
$stats_sql = "SELECT 
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) AS pending_orders,
                SUM(CASE WHEN status='Confirmed' THEN 1 ELSE 0 END) AS confirmed_orders,
                SUM(CASE WHEN status='Delivered' THEN 1 ELSE 0 END) AS delivered_orders,
                SUM(CASE WHEN status='Cancelled' THEN 1 ELSE 0 END) AS cancelled_orders,
                COALESCE(SUM(tamt), 0) AS total_spent,
                COALESCE(SUM(CASE WHEN MONTH(odat) = MONTH(CURDATE()) THEN tamt ELSE 0 END), 0) AS month_spent
              FROM salesorders WHERE cus_id = ?";
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get monthly spending trend (last 6 months)
$trend_sql = "SELECT 
                DATE_FORMAT(odat, '%b') as month,
                COALESCE(SUM(tamt), 0) as amount
              FROM salesorders 
              WHERE cus_id = ? AND odat >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
              GROUP BY YEAR(odat), MONTH(odat)
              ORDER BY odat ASC";
$stmt = $conn->prepare($trend_sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$trend_result = $stmt->get_result();
$months = [];
$amounts = [];
while ($row = $trend_result->fetch_assoc()) {
    $months[] = $row['month'];
    $amounts[] = $row['amount'];
}
$stmt->close();

// Get recent orders
$orders_sql = "SELECT o.ord_id, o.odat, o.tamt, o.status, o.oqty, f.fname, f.cat
               FROM salesorders o
               JOIN feedinventory f ON o.fid = f.fid
               WHERE o.cus_id = ?
               ORDER BY o.odat DESC LIMIT 6";
$stmt = $conn->prepare($orders_sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$orders_result = $stmt->get_result();
$stmt->close();

// Get available products count
$products_sql = "SELECT COUNT(*) as count FROM feedinventory WHERE stock > 0";
$products_count = $conn->query($products_sql)->fetch_assoc()['count'];

// Calculate completion percentage
$completion_percentage = $stats['total_orders'] > 0 
    ? round(($stats['delivered_orders'] / $stats['total_orders']) * 100) 
    : 0;

// Get first name for personalized greeting
$first_name = explode(' ', $customer_name)[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #155724;
            --primary-light: #27ae60;
            --secondary: #FFD700;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --dark: #1a1a1a;
            --light: #f8f9fa;
            --border: #e9ecef;
        }

        body {
            font-family: 'Inter', sans-serif;
            /* ✅ Pastel green background - matches login/signup pages */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            color: var(--dark);
            min-height: 100vh;
        }

        /* Top Navigation */
        .top-nav {
            background: white;
            box-shadow: 0 2px 20px rgba(39, 174, 96, 0.12);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .navbar-brand {
            font-weight: 900;
            font-size: 1.5rem;
            color: var(--primary) !important;
            transition: all 0.3s ease;
        }

        .navbar-brand:hover {
            transform: scale(1.05);
        }

        .nav-link {
            font-weight: 600;
            color: #6c757d !important;
            padding: 0.75rem 1.25rem !important;
            border-radius: 10px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 0 0.25rem;
            position: relative;
        }

        .nav-link::before {
            content: '';
            position: absolute;
            bottom: 5px;
            left: 50%;
            width: 0;
            height: 3px;
            background: var(--primary);
            transform: translateX(-50%);
            transition: width 0.3s ease;
            border-radius: 3px;
        }

        .nav-link:hover::before { width: 30px; }

        .nav-link:hover {
            background: rgba(21, 87, 36, 0.08);
            color: var(--primary) !important;
            transform: translateY(-2px);
        }

        .nav-link.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white !important;
            box-shadow: 0 4px 12px rgba(21, 87, 36, 0.3);
        }

        .nav-link.active::before { display: none; }

        .notification-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            background: var(--danger);
            color: white;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: 700;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .user-dropdown {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: var(--light);
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .user-dropdown:hover {
            background: white;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 2px 8px rgba(21, 87, 36, 0.3);
        }

        .user-info {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .user-name {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--dark);
            line-height: 1.2;
        }

        .user-role {
            font-size: 0.75rem;
            color: #6c757d;
            font-weight: 500;
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            padding: 3rem;
            border-radius: 24px;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(21, 87, 36, 0.3);
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            animation: floatBg 20s infinite ease-in-out;
        }

        @keyframes floatBg {
            0%, 100% { transform: translate(0,0) rotate(0deg); }
            33%       { transform: translate(30px,-30px) rotate(120deg); }
            66%       { transform: translate(-20px,20px) rotate(240deg); }
        }

        .welcome-content { position: relative; z-index: 1; }

        .welcome-title {
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }

        .welcome-subtitle {
            font-size: 1.1rem;
            opacity: 0.95;
            margin-bottom: 2rem;
        }

        .action-buttons { display: flex; gap: 1rem; flex-wrap: wrap; }

        .btn-action {
            background: white;
            color: var(--primary);
            padding: 1rem 2rem;
            border-radius: 14px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            position: relative;
            overflow: hidden;
        }

        .btn-action::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .btn-action:hover::before { left: 100%; }
        .btn-action:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.2); color: var(--primary); }

        .btn-action.secondary {
            background: rgba(255,255,255,0.25);
            color: white;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }

        .btn-action.secondary:hover { background: rgba(255,255,255,0.35); color: white; }

        /* Stats Grid */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.08);
            transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }

        .stat-card:hover::before { transform: scaleX(1); }

        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 30px rgba(39, 174, 96, 0.18);
            border-color: var(--primary);
        }

        .stat-icon {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.75rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.3);
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-icon { transform: scale(1.1) rotate(5deg); }

        .stat-card.warning .stat-icon {
            background: linear-gradient(135deg, #ff9800, #f57c00);
            box-shadow: 0 4px 15px rgba(255,152,0,0.3);
        }

        .stat-card.success .stat-icon {
            background: linear-gradient(135deg, #4caf50, #388e3c);
            box-shadow: 0 4px 15px rgba(76,175,80,0.3);
        }

        .stat-card.danger .stat-icon {
            background: linear-gradient(135deg, #f44336, #d32f2f);
            box-shadow: 0 4px 15px rgba(244,67,54,0.3);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label { color: #6c757d; font-weight: 600; font-size: 0.95rem; margin-bottom: 0.5rem; }

        .stat-trend {
            display: inline-flex; align-items: center; gap: 0.25rem;
            padding: 0.25rem 0.75rem; border-radius: 20px;
            font-size: 0.8rem; font-weight: 700;
            background: rgba(40,167,69,0.1); color: var(--success);
        }

        .stat-trend.down { background: rgba(220,53,69,0.1); color: var(--danger); }

        /* Progress Bar */
        .progress-container { margin-top: 1rem; }

        .progress {
            height: 8px; border-radius: 10px;
            background: #e9ecef; overflow: visible;
        }

        .progress-bar {
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            border-radius: 10px; position: relative; transition: width 1s ease;
        }

        .progress-bar::after {
            content: '';
            position: absolute; right: 0; top: 50%;
            transform: translateY(-50%);
            width: 12px; height: 12px;
            background: white;
            border: 3px solid var(--primary-light);
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 992px) { .content-grid { grid-template-columns: 1fr; } }

        /* Section Card */
        .section-card {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.08);
            transition: all 0.3s ease;
        }

        .section-card:hover { box-shadow: 0 8px 25px rgba(39, 174, 96, 0.14); }

        .section-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 1.5rem; padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }

        .section-title {
            font-size: 1.5rem; font-weight: 800; color: var(--dark);
            margin: 0; display: flex; align-items: center; gap: 0.5rem;
        }

        .section-title i { color: var(--primary); }

        .view-all-link {
            color: var(--primary); font-weight: 600; text-decoration: none;
            display: flex; align-items: center; gap: 0.5rem;
            transition: all 0.3s ease; padding: 0.5rem 1rem; border-radius: 8px;
        }

        .view-all-link:hover { background: rgba(21,87,36,0.08); gap: 0.75rem; }

        /* Order Item */
        .order-item {
            padding: 1.5rem;
            background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 100%);
            border-radius: 16px; margin-bottom: 1rem;
            transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
            border: 2px solid transparent; position: relative; overflow: hidden;
        }

        .order-item::before {
            content: '';
            position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
            background: var(--primary); transform: scaleY(0); transition: transform 0.3s ease;
        }

        .order-item:hover::before { transform: scaleY(1); }

        .order-item:hover {
            border-color: var(--primary);
            transform: translateX(8px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }

        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .order-id { font-weight: 800; color: var(--primary); font-size: 1.1rem; }

        .order-badge {
            padding: 0.5rem 1rem; border-radius: 25px;
            font-size: 0.75rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .badge-pending   { background: linear-gradient(135deg, #fff3cd, #ffe69c); color: #856404; }
        .badge-confirmed { background: linear-gradient(135deg, #cfe2ff, #9ec5fe); color: #084298; }
        .badge-delivered { background: linear-gradient(135deg, #d1e7dd, #a3cfbb); color: #0f5132; }
        .badge-cancelled { background: linear-gradient(135deg, #f8d7da, #f1aeb5); color: #842029; }

        .order-product { font-weight: 700; color: var(--dark); margin-bottom: 0.5rem; font-size: 1.05rem; }

        .order-meta {
            color: #6c757d; font-size: 0.9rem;
            display: flex; gap: 1.5rem; margin-bottom: 1rem; flex-wrap: wrap;
        }

        .order-meta span { display: flex; align-items: center; gap: 0.5rem; }

        .order-footer {
            display: flex; justify-content: space-between; align-items: center;
            padding-top: 1rem; border-top: 1px dashed var(--border);
        }

        .order-amount {
            font-size: 1.5rem; font-weight: 900;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }

        .order-date { color: #6c757d; font-size: 0.9rem; display: flex; align-items: center; gap: 0.5rem; }

        /* Chart Container */
        .chart-container { position: relative; height: 300px; margin-top: 1rem; }

        /* Quick Links */
        .quick-links { display: flex; flex-direction: column; gap: 1rem; }

        .quick-link-item {
            padding: 1.5rem;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 16px; text-decoration: none; color: var(--dark);
            display: flex; align-items: center; gap: 1.25rem;
            transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
            border: 2px solid transparent; position: relative; overflow: hidden;
        }

        .quick-link-item::before {
            content: '';
            position: absolute; top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(21,87,36,0.05), transparent);
            transition: left 0.5s;
        }

        .quick-link-item:hover::before { left: 100%; }

        .quick-link-item:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .quick-link-icon {
            width: 56px; height: 56px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 4px 12px rgba(21,87,36,0.3);
            flex-shrink: 0; transition: all 0.3s ease;
        }

        .quick-link-item:hover .quick-link-icon { transform: scale(1.1) rotate(5deg); }

        .quick-link-content h4 { font-weight: 700; font-size: 1.05rem; margin: 0 0 0.25rem; color: var(--dark); }
        .quick-link-content p  { color: #6c757d; font-size: 0.9rem; margin: 0; }

        /* Empty State */
        .empty-state { text-align: center; padding: 4rem 2rem; }
        .empty-state i { font-size: 5rem; color: #dee2e6; margin-bottom: 1.5rem; opacity: 0.5; }
        .empty-state h4 { font-weight: 700; margin-bottom: 0.75rem; color: var(--dark); }
        .empty-state p  { color: #6c757d; margin-bottom: 2rem; font-size: 1.05rem; }

        /* Animations */
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .animate { animation: slideUp 0.8s cubic-bezier(0.4,0,0.2,1); }
        .animate-delay-1 { animation-delay: 0.1s; opacity: 0; animation-fill-mode: forwards; }
        .animate-delay-2 { animation-delay: 0.2s; opacity: 0; animation-fill-mode: forwards; }
        .animate-delay-3 { animation-delay: 0.3s; opacity: 0; animation-fill-mode: forwards; }

        /* Responsive */
        @media (max-width: 768px) {
            .main-container { padding: 1rem; }
            .welcome-banner { padding: 2rem; }
            .welcome-title  { font-size: 1.75rem; }
            .stats-container { grid-template-columns: 1fr; }
            .action-buttons { flex-direction: column; }
            .btn-action { width: 100%; justify-content: center; }
            .user-info { display: none; }
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover { background: var(--primary-light); }

        /* Footer */
        footer {
            background: linear-gradient(135deg, #111 0%, #1a1a1a 100%);
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, #27ae60, #FFD700, #27ae60);
        }

        footer a { transition: all 0.3s ease; position: relative; }

        footer a::after {
            content: '';
            position: absolute; bottom: -2px; left: 0;
            width: 0; height: 2px; background: #FFD700;
            transition: width 0.3s ease;
        }

        footer a:hover::after { width: 100%; }
        footer a:hover { color: #FFD700 !important; transform: translateX(5px); }
        footer .fab:hover { transform: translateY(-5px) scale(1.2); }
    </style>
</head>
<body>

<!-- Top Navigation -->
<nav class="navbar navbar-expand-lg top-nav">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-leaf me-2"></i>SENGAM FEEDS
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto me-3">
                <li class="nav-item">
                    <a class="nav-link active" href="customer_home.php">
                        <i class="fas fa-home me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item position-relative">
                    <a class="nav-link" href="products.php">
                        <i class="fas fa-shopping-bag me-1"></i> Products
                        <span class="notification-badge"><?php echo $products_count; ?></span>
                    </a>
                </li>
                <li class="nav-item position-relative">
                    <a class="nav-link" href="my_orders.php">
                        <i class="fas fa-box me-1"></i> My Orders
                        <?php if ($stats['pending_orders'] > 0): ?>
                            <span class="notification-badge"><?php echo $stats['pending_orders']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="customer_profile.php">
                        <i class="fas fa-user me-1"></i> Profile
                    </a>
                </li>
            </ul>

            <div class="dropdown">
                <div class="user-dropdown" data-bs-toggle="dropdown">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($customer_name, 0, 1)); ?>
                    </div>
                    <div class="user-info d-none d-md-block">
                        <span class="user-name"><?php echo htmlspecialchars($customer_name); ?></span>
                        <span class="user-role">Customer Account</span>
                    </div>
                    <i class="fas fa-chevron-down ms-1"></i>
                </div>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3">
                    <li><a class="dropdown-item py-2" href="customer_profile.php"><i class="fas fa-user me-2 text-primary"></i> My Profile</a></li>
                    <li><a class="dropdown-item py-2" href="customer_settings.php"><i class="fas fa-cog me-2 text-info"></i> Settings</a></li>
                    <li><a class="dropdown-item py-2" href="my_orders.php"><i class="fas fa-history me-2 text-warning"></i> Order History</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Main Container -->
<div class="main-container">
    <!-- Welcome Banner -->
    <div class="welcome-banner animate">
        <div class="welcome-content">
            <h1 class="welcome-title">Welcome back, <?php echo htmlspecialchars($first_name); ?>! 👋</h1>
            <p class="welcome-subtitle">Manage your feed orders and track deliveries with ease</p>
            <div class="action-buttons">
                <a href="products.php" class="btn-action">
                    <i class="fas fa-shopping-cart"></i> Browse Products
                </a>
                <a href="my_orders.php" class="btn-action secondary">
                    <i class="fas fa-history"></i> Order History
                </a>
                <a href="tel:+919344920420" class="btn-action secondary">
                    <i class="fas fa-phone"></i> Contact Support
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-container animate animate-delay-1">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
            <div class="stat-value"><?php echo number_format($stats['total_orders']); ?></div>
            <div class="stat-label">Total Orders</div>
            <div class="stat-trend"><i class="fas fa-arrow-up"></i> Active</div>
            <div class="progress-container">
                <div class="progress">
                    <div class="progress-bar" role="progressbar" style="width: <?php echo $completion_percentage; ?>%"></div>
                </div>
                <small class="text-muted mt-1 d-block"><?php echo $completion_percentage; ?>% Completion Rate</small>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-value"><?php echo number_format($stats['pending_orders']); ?></div>
            <div class="stat-label">Pending Orders</div>
            <?php if ($stats['pending_orders'] > 0): ?>
                <div class="stat-trend"><i class="fas fa-exclamation-circle"></i> Action Required</div>
            <?php endif; ?>
        </div>

        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value"><?php echo number_format($stats['delivered_orders']); ?></div>
            <div class="stat-label">Delivered Orders</div>
            <div class="stat-trend"><i class="fas fa-arrow-up"></i> Completed</div>
        </div>

        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value">₹<?php echo number_format($stats['total_spent']); ?></div>
            <div class="stat-label">Total Spent</div>
            <small class="text-muted">This Month: ₹<?php echo number_format($stats['month_spent']); ?></small>
        </div>
    </div>

    <!-- Content Grid -->
    <div class="content-grid animate animate-delay-2">
        <!-- Recent Orders & Chart -->
        <div>
            <div class="section-card mb-4">
                <div class="section-header">
                    <h2 class="section-title"><i class="fas fa-box-open"></i> Recent Orders</h2>
                    <a href="my_orders.php" class="view-all-link">View All <i class="fas fa-arrow-right"></i></a>
                </div>

                <?php if ($orders_result->num_rows > 0): ?>
                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                        <div class="order-item">
                            <div class="order-header">
                                <span class="order-id">#<?php echo $order['ord_id']; ?></span>
                                <span class="order-badge badge-<?php echo strtolower($order['status']); ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </div>
                            <div class="order-product"><?php echo htmlspecialchars($order['fname']); ?></div>
                            <div class="order-meta">
                                <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($order['cat']); ?></span>
                                <span><i class="fas fa-box"></i> <?php echo $order['oqty']; ?> units</span>
                            </div>
                            <div class="order-footer">
                                <div class="order-amount">₹<?php echo number_format($order['tamt'], 2); ?></div>
                                <div class="order-date">
                                    <i class="far fa-calendar"></i> <?php echo date('d M Y', strtotime($order['odat'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h4>No Orders Yet</h4>
                        <p>Start shopping to see your orders here</p>
                        <a href="products.php" class="btn-action">
                            <i class="fas fa-shopping-cart"></i> Browse Products
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (count($months) > 0): ?>
            <div class="section-card">
                <div class="section-header">
                    <h2 class="section-title"><i class="fas fa-chart-line"></i> Spending Trend</h2>
                </div>
                <div class="chart-container">
                    <canvas id="spendingChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Links -->
        <div>
            <div class="section-card">
                <div class="section-header">
                    <h2 class="section-title"><i class="fas fa-bolt"></i> Quick Actions</h2>
                </div>
                <div class="quick-links">
                    <a href="products.php" class="quick-link-item">
                        <div class="quick-link-icon"><i class="fas fa-shopping-cart"></i></div>
                        <div class="quick-link-content">
                            <h4>New Order</h4>
                            <p><?php echo $products_count; ?> products available</p>
                        </div>
                    </a>
                    <a href="my_orders.php" class="quick-link-item">
                        <div class="quick-link-icon"><i class="fas fa-truck"></i></div>
                        <div class="quick-link-content">
                            <h4>Track Order</h4>
                            <p>Check delivery status</p>
                        </div>
                    </a>
                    <a href="customer_profile.php" class="quick-link-item">
                        <div class="quick-link-icon"><i class="fas fa-user-cog"></i></div>
                        <div class="quick-link-content">
                            <h4>My Profile</h4>
                            <p>Update your details</p>
                        </div>
                    </a>
                    <a href="tel:+919344920420" class="quick-link-item">
                        <div class="quick-link-icon"><i class="fas fa-phone"></i></div>
                        <div class="quick-link-content">
                            <h4>Contact Support</h4>
                            <p>Get help & assistance</p>
                        </div>
                    </a>
                    <a href="mailto:sengamfeeds@gmail.com" class="quick-link-item">
                        <div class="quick-link-icon"><i class="fas fa-envelope"></i></div>
                        <div class="quick-link-content">
                            <h4>Email Us</h4>
                            <p>Send your queries</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    <?php if (count($months) > 0): ?>
    const ctx = document.getElementById('spendingChart').getContext('2d');
    const spendingChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: 'Amount Spent (₹)',
                data: <?php echo json_encode($amounts); ?>,
                borderColor: 'rgb(21, 87, 36)',
                backgroundColor: 'rgba(21, 87, 36, 0.1)',
                tension: 0.4,
                fill: true,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: 'rgb(255, 215, 0)',
                pointBorderColor: 'rgb(21, 87, 36)',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    padding: 12,
                    titleFont: { size: 14, weight: 'bold' },
                    bodyFont:  { size: 13 },
                    borderColor: 'rgb(21, 87, 36)',
                    borderWidth: 1
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => '₹' + v.toLocaleString() }
                }
            }
        }
    });
    <?php endif; ?>

    // Animate progress bars on load
    window.addEventListener('load', () => {
        document.querySelectorAll('.progress-bar').forEach(bar => {
            const w = bar.style.width;
            bar.style.width = '0';
            setTimeout(() => bar.style.width = w, 500);
        });
    });

    // Ripple effect
    document.querySelectorAll('.btn-action, .quick-link-item, .order-item').forEach(el => {
        el.addEventListener('click', function(e) {
            const r = document.createElement('span');
            const rect = this.getBoundingClientRect();
            r.style.cssText = `
                position:absolute; border-radius:50%; background:rgba(255,255,255,0.5);
                width:100px; height:100px; pointer-events:none;
                left:${e.clientX - rect.left - 50}px;
                top:${e.clientY - rect.top - 50}px;
                animation:ripple 0.6s ease-out;
            `;
            this.style.position = 'relative';
            this.style.overflow = 'hidden';
            this.appendChild(r);
            setTimeout(() => r.remove(), 600);
        });
    });

    const s = document.createElement('style');
    s.textContent = `@keyframes ripple { from{transform:scale(0);opacity:1} to{transform:scale(2);opacity:0} }`;
    document.head.appendChild(s);
</script>

<!-- Footer -->
<footer class="text-white py-5" id="contact">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5 class="fw-bolder mb-3 text-uppercase" style="color:#FFD700;">
                    <i class="fas fa-leaf me-2"></i> SENGAM FEEDS
                </h5>
                <p class="text-white-50">Fostering healthy livestock and supporting farming prosperity through superior, tested nutrition.</p>
                <div class="mt-4">
                    <a href="#" class="text-warning me-3"><i class="fab fa-facebook-square fa-2x"></i></a>
                    <a href="#" class="text-warning me-3"><i class="fab fa-twitter-square fa-2x"></i></a>
                    <a href="#" class="text-warning"><i class="fab fa-instagram-square fa-2x"></i></a>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <h5 class="mb-3 text-light fw-bold">Quick Links</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#"           class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Home</a></li>
                    <li class="mb-2"><a href="products.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Products Catalog</a></li>
                    <li class="mb-2"><a href="#about"       class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Our Story</a></li>
                    <li class="mb-2"><a href="signup.php"   class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Customer Registration</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-4">
                <h5 class="mb-3 text-light fw-bold">Regional Contact</h5>
                <ul class="list-unstyled text-white-50">
                    <li class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>192, Maruthur Village,<br><span class="ms-4">Dharapuram, Tamil Nadu 642206</span></li>
                    <li class="mb-3"><i class="fas fa-phone me-2"></i><a href="tel:+919344920420" class="text-white-50 text-decoration-none">+91 93449 20420</a></li>
                    <li class="mb-3"><i class="fas fa-envelope me-2"></i><a href="mailto:sengamfeeds@gmail.com" class="text-white-50 text-decoration-none">sengamfeeds@gmail.com</a></li>
                </ul>
            </div>
        </div>
        <div class="text-center pt-4 border-top border-secondary mt-3">
            <small class="text-white-50">&copy; 2024 SENGAM FEEDS. All Rights Reserved. | Designed with <i class="fas fa-heart text-danger"></i> for Farmers</small>
        </div>
    </div>
</footer>

</body>
</html>
<?php $conn->close(); ?>