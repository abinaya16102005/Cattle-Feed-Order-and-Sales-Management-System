<?php
// FILE: feedms/admin_home.php
// Enhanced Admin Dashboard with Modern Analytics + Dynamic Price Sync

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
$admin_role = isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : 'Staff';

// Determine if user is Manager (to show Staff menu)
$is_manager = ($admin_role === 'Manager');

// Get comprehensive statistics
$stats = [];

$result = $conn->query("SELECT COUNT(*) as count FROM customers WHERE stat = 'Active'");
$stats['total_customers'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM feedinventory");
$stats['total_products'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM salesorders WHERE status = 'Pending'");
$stats['pending_orders'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT IFNULL(SUM(tamt), 0) as revenue FROM salesorders WHERE DATE(odat) = CURDATE()");
$stats['today_revenue'] = $result->fetch_assoc()['revenue'];

$result = $conn->query("SELECT IFNULL(SUM(tamt), 0) as revenue FROM salesorders WHERE MONTH(odat) = MONTH(CURDATE()) AND YEAR(odat) = YEAR(CURDATE())");
$stats['monthly_revenue'] = $result->fetch_assoc()['revenue'];

$result = $conn->query("SELECT COUNT(*) as count FROM salesorders WHERE DATE(odat) = CURDATE()");
$stats['today_orders'] = $result->fetch_assoc()['count'];

// ── Price Sync Status ────────────────────────────────────────
// How many feeds were synced today
$price_sync_result = $conn->query("
    SELECT COUNT(*) as synced_today
    FROM price_sync_log
    WHERE DATE(created_at) = CURDATE()
");
$price_sync_today = $price_sync_result ? $price_sync_result->fetch_assoc()['synced_today'] : 0;

// Last sync time
$last_sync_result = $conn->query("
    SELECT MAX(created_at) as last_sync FROM price_sync_log
");
$last_sync_time = $last_sync_result ? $last_sync_result->fetch_assoc()['last_sync'] : null;

// Current season
$season_result = $conn->query("
    SELECT CASE
        WHEN MONTH(CURDATE()) IN (3,4,5)    THEN 'Summer'
        WHEN MONTH(CURDATE()) IN (6,7,8,9)  THEN 'Monsoon'
        WHEN MONTH(CURDATE()) IN (10,11)    THEN 'Post-Harvest'
        ELSE 'Winter'
    END AS current_season
");
$current_season = $season_result ? $season_result->fetch_assoc()['current_season'] : 'Winter';

// Recent Orders
$orders_sql = "SELECT o.ord_id, o.odat, o.tamt, o.status, o.oqty, c.cname, c.ph, f.fname, f.cat
               FROM salesorders o
               JOIN customers c ON o.cus_id = c.cus_id
               JOIN feedinventory f ON o.fid = f.fid
               ORDER BY o.odat DESC LIMIT 10";
$recent_orders = $conn->query($orders_sql);

// Low Stock Products
$low_stock_sql = "SELECT fid, fname, stock, cat, uprice FROM feedinventory WHERE stock < 100 ORDER BY stock ASC LIMIT 6";
$low_stock = $conn->query($low_stock_sql);

// Top Selling Products
$top_products_sql = "SELECT f.fname, f.cat, COUNT(o.ord_id) as order_count, SUM(o.oqty) as total_qty, SUM(o.tamt) as total_revenue
                     FROM salesorders o
                     JOIN feedinventory f ON o.fid = f.fid
                     GROUP BY o.fid
                     ORDER BY order_count DESC LIMIT 5";
$top_products = $conn->query($top_products_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Inter', sans-serif;
        }

        /* ── Sidebar ─────────────────────────────────────────── */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #155724 0%, #0c3e1b 100%);
            box-shadow: 4px 0 30px rgba(0,0,0,.15);
            position: sticky;
            top: 0;
            overflow-y: auto;
        }

        .sidebar .admin-header {
            background: rgba(0,0,0,.2);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
        }

        .sidebar .admin-avatar {
            width: 90px; height: 90px;
            background: linear-gradient(135deg, #FFD700, #f0c800);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.5rem; color: #155724; font-weight: 900;
            box-shadow: 0 8px 20px rgba(255,215,0,.4);
            border: 4px solid rgba(255,255,255,.3);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,.9);
            padding: 16px 22px; margin: 8px 0;
            border-radius: 12px;
            transition: all .3s ease;
            font-weight: 600;
            position: relative;
        }

        .sidebar .nav-link::before {
            content: '';
            position: absolute; left: 0; top: 0; bottom: 0;
            width: 4px; background: #FFD700;
            border-radius: 0 4px 4px 0;
            transform: scaleY(0);
            transition: transform .3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,.2);
            color: white; transform: translateX(8px);
        }

        .sidebar .nav-link.active::before,
        .sidebar .nav-link:hover::before { transform: scaleY(1); }

        /* ── Dashboard Header ────────────────────────────────── */
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px; padding: 40px; color: white;
            margin-bottom: 30px; position: relative; overflow: hidden;
        }

        .dashboard-header::after {
            content: '';
            position: absolute; top: -50%; right: -20%;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,.15) 0%, transparent 70%);
            border-radius: 50%;
        }

        /* ── Analytics Cards ─────────────────────────────────── */
        .analytics-card {
            background: white; border-radius: 20px; padding: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,.08);
            transition: all .4s cubic-bezier(.175,.885,.32,1.275);
            position: relative; overflow: hidden;
            border-left: 5px solid;
            height: 100%;
        }

        .analytics-card::before {
            content: '';
            position: absolute; top: 0; right: 0;
            width: 100px; height: 100px;
            background: linear-gradient(135deg, rgba(255,255,255,.2), transparent);
            border-radius: 50%; transform: translate(30%,-30%);
        }

        .analytics-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 15px 40px rgba(0,0,0,.15);
        }

        .analytics-card.blue    { border-left-color: #667eea; }
        .analytics-card.green   { border-left-color: #38ef7d; }
        .analytics-card.orange  { border-left-color: #f5576c; }
        .analytics-card.purple  { border-left-color: #764ba2; }
        .analytics-card.yellow  { border-left-color: #FFD700; }
        .analytics-card.cyan    { border-left-color: #00f2fe; }
        /* ── NEW: Price Sync card ── */
        .analytics-card.teal    { border-left-color: #11998e; }

        .analytics-icon {
            width: 70px; height: 70px; border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; margin-bottom: 20px; color: white;
        }

        .analytics-card.blue   .analytics-icon { background: linear-gradient(135deg,#667eea,#764ba2); }
        .analytics-card.green  .analytics-icon { background: linear-gradient(135deg,#11998e,#38ef7d); }
        .analytics-card.orange .analytics-icon { background: linear-gradient(135deg,#eb3349,#f5576c); }
        .analytics-card.purple .analytics-icon { background: linear-gradient(135deg,#a8edea,#fed6e3); color:#764ba2; }
        .analytics-card.yellow .analytics-icon { background: linear-gradient(135deg,#ffd89b,#19547b); }
        .analytics-card.cyan   .analytics-icon { background: linear-gradient(135deg,#4facfe,#00f2fe); }
        .analytics-card.teal   .analytics-icon { background: linear-gradient(135deg,#11998e,#38ef7d); }

        .analytics-number {
            font-size: 2.8rem; font-weight: 900; line-height: 1;
            margin-bottom: 10px;
            background: linear-gradient(135deg,#667eea,#764ba2);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }

        .analytics-label {
            color: #6c757d; font-weight: 600; font-size: 1rem;
            text-transform: uppercase; letter-spacing: .5px;
        }

        /* ── Price Sync Card special styles ─────────────────── */
        .price-sync-card {
            background: white; border-radius: 20px; padding: 28px;
            box-shadow: 0 8px 25px rgba(0,0,0,.08);
            border-left: 5px solid #11998e;
            transition: all .4s cubic-bezier(.175,.885,.32,1.275);
            height: 100%;
        }

        .price-sync-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 15px 40px rgba(0,0,0,.15);
        }

        .season-pill {
            display: inline-block;
            padding: .3rem .9rem; border-radius: 30px;
            font-size: .78rem; font-weight: 700; letter-spacing: .5px;
        }

        .btn-sync {
            background: linear-gradient(135deg,#11998e,#38ef7d);
            border: none; color: white; font-weight: 700;
            border-radius: 10px; width: 100%; padding: 10px;
            transition: all .3s ease;
        }

        .btn-sync:hover { background: linear-gradient(135deg,#0c7a71,#2cd468); color: white; transform: scale(1.02); }
        .btn-sync:disabled { opacity: .7; cursor: not-allowed; }

        /* ── Data Table ──────────────────────────────────────── */
        .data-table {
            background: white; border-radius: 20px; overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,.08);
        }

        .data-table .table thead {
            background: linear-gradient(135deg,#667eea,#764ba2); color: white;
        }

        .data-table .table thead th {
            border: none; padding: 18px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .5px; font-size: .85rem;
        }

        .data-table .table tbody tr {
            transition: all .2s ease; border-bottom: 1px solid #f0f0f0;
        }

        .data-table .table tbody tr:hover { background: #f8f9fa; transform: scale(1.01); }
        .data-table .table tbody td { padding: 18px; vertical-align: middle; }

        /* ── Alert Card (Low Stock) ──────────────────────────── */
        .alert-card {
            background: linear-gradient(135deg,#eb3349 0%,#f5576c 100%);
            color: white; border-radius: 20px; padding: 25px;
            box-shadow: 0 8px 25px rgba(235,51,73,.3); margin-bottom: 20px;
        }

        .low-stock-item {
            background: white; border-radius: 15px; padding: 20px;
            margin-bottom: 15px; box-shadow: 0 4px 12px rgba(0,0,0,.06);
            transition: all .3s ease; border-left: 4px solid #dc3545;
        }

        .low-stock-item:hover { transform: translateX(8px); box-shadow: 0 6px 20px rgba(0,0,0,.12); }

        .quick-stats-mini {
            background: white; border-radius: 15px; padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06); text-align: center;
        }

        /* ── Status Badges ───────────────────────────────────── */
        .badge-status {
            padding: 8px 16px; border-radius: 20px;
            font-weight: 700; font-size: .75rem; text-transform: uppercase;
        }

        .badge-pending, .badge-ordered    { background: linear-gradient(135deg,#ffd89b,#19547b); color: white; }
        .badge-confirmed, .badge-packed   { background: linear-gradient(135deg,#667eea,#764ba2); color: white; }
        .badge-delivered                  { background: linear-gradient(135deg,#11998e,#38ef7d); color: white; }
        .badge-cancelled                  { background: linear-gradient(135deg,#eb3349,#f5576c); color: white; }
        .badge-shipped                    { background: linear-gradient(135deg,#4facfe,#00f2fe); color: white; }

        /* ── Animations ──────────────────────────────────────── */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .animate-card { animation: fadeInUp .6s ease forwards; opacity: 0; }
        .animate-card:nth-child(1) { animation-delay: .1s; }
        .animate-card:nth-child(2) { animation-delay: .2s; }
        .animate-card:nth-child(3) { animation-delay: .3s; }
        .animate-card:nth-child(4) { animation-delay: .4s; }
        .animate-card:nth-child(5) { animation-delay: .5s; }
        .animate-card:nth-child(6) { animation-delay: .6s; }
        .animate-card:nth-child(7) { animation-delay: .7s; }

        /* Sync result feedback */
        #syncResult { min-height: 22px; }
    </style>
</head>
<body>

<div class="container-fluid">
<div class="row">

    <!-- ══════════════════════════════════════════════════════
         SIDEBAR
    ══════════════════════════════════════════════════════ -->
    <div class="col-lg-2 col-md-3 sidebar p-4">
        <div class="admin-header">
            <i class="fas fa-shield-alt fa-3x mb-3" style="color:#FFD700;"></i>
            <h4 class="text-white fw-bold mb-1">SENGAM FEEDS</h4>
            <small class="text-white-50">Admin Control Panel</small>
        </div>

        <div class="admin-header mb-4">
            <div class="admin-avatar"><i class="fas fa-user-shield"></i></div>
            <h5 class="text-white mb-1 fw-bold"><?php echo htmlspecialchars($admin_name); ?></h5>
            <span class="badge bg-warning text-dark fw-bold"><?php echo htmlspecialchars($admin_role); ?></span>
        </div>

        <nav class="nav flex-column">
            <a class="nav-link active" href="admin_home.php">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a class="nav-link" href="manage_products.php">
                <i class="fas fa-box me-2"></i> Products
            </a>
            <a class="nav-link" href="manage_ingredients.php">
                <i class="fas fa-seedling me-2"></i> Ingredients
            </a>
            <a class="nav-link" href="manage_manufacturing.php">
                <i class="fas fa-cogs me-2"></i> Manufacturing
            </a>
            <a class="nav-link" href="cost_analysis.php">
                <i class="fas fa-calculator me-2"></i> Cost Analysis
            </a>

            <!-- ★ NEW: Dynamic Price Management link in sidebar ★ -->
            <a class="nav-link" href="manage_prices.php">
                <i class="fas fa-tags me-2"></i> Price Manager
            </a>

            <a class="nav-link" href="update_order.php">
                <i class="fas fa-shopping-cart me-2"></i> Orders
            </a>
            <a class="nav-link" href="manage_customers.php">
                <i class="fas fa-users me-2"></i> Customers
            </a>

            <?php if ($is_manager): ?>
            <a class="nav-link" href="manage_staff.php">
                <i class="fas fa-user-tie me-2"></i> Staffs
            </a>
            <?php endif; ?>

            <a class="nav-link" href="manage_suppliers.php">
                <i class="fas fa-truck me-2"></i> Suppliers
            </a>
            <a class="nav-link" href="production.php">
                <i class="fas fa-industry me-2"></i> Production
            </a>
            <a class="nav-link" href="feedback.php">
                <i class="fas fa-comment-dots me-2"></i> Feedback
            </a>
            <a class="nav-link" href="reports.php">
                <i class="fas fa-chart-bar me-2"></i> Reports
            </a>
            <a class="nav-link" href="settings.php">
                <i class="fas fa-cog me-2"></i> Settings
            </a>
            <hr class="bg-white my-3">
            <a class="nav-link text-warning" href="logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </nav>
    </div><!-- /sidebar -->

    <!-- ══════════════════════════════════════════════════════
         MAIN CONTENT
    ══════════════════════════════════════════════════════ -->
    <div class="col-lg-10 col-md-9 p-4">

        <!-- Dashboard Header Banner -->
        <div class="dashboard-header">
            <div class="row align-items-center position-relative" style="z-index:1;">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-2">
                        Welcome Back, <?php echo htmlspecialchars($admin_name); ?>! 🎯
                    </h1>
                    <p class="lead mb-0 opacity-75">Monitor your business performance and manage operations</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="quick-stats-mini">
                        <i class="fas fa-calendar-day fa-2x text-primary mb-2"></i>
                        <h6 class="mb-0 fw-bold"><?php echo date('l'); ?></h6>
                        <small class="text-muted"><?php echo date('F d, Y'); ?></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════
             ANALYTICS CARDS ROW
             6 original cards  +  1 new Price Sync card
        ══════════════════════════════════════════════════ -->
        <div class="row mb-4 g-3">

            <!-- 1. Customers -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="analytics-card blue animate-card h-100">
                    <div class="analytics-icon"><i class="fas fa-users"></i></div>
                    <div class="analytics-number"><?php echo $stats['total_customers']; ?></div>
                    <div class="analytics-label">Customers</div>
                </div>
            </div>

            <!-- 2. Products -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="analytics-card green animate-card h-100">
                    <div class="analytics-icon"><i class="fas fa-box"></i></div>
                    <div class="analytics-number"><?php echo $stats['total_products']; ?></div>
                    <div class="analytics-label">Products</div>
                </div>
            </div>

            <!-- 3. Pending Orders -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="analytics-card orange animate-card h-100">
                    <div class="analytics-icon"><i class="fas fa-clock"></i></div>
                    <div class="analytics-number"><?php echo $stats['pending_orders']; ?></div>
                    <div class="analytics-label">Pending</div>
                </div>
            </div>

            <!-- 4. Today Orders -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="analytics-card purple animate-card h-100">
                    <div class="analytics-icon"><i class="fas fa-shopping-bag"></i></div>
                    <div class="analytics-number"><?php echo $stats['today_orders']; ?></div>
                    <div class="analytics-label">Today Orders</div>
                </div>
            </div>

            <!-- 5. Today Revenue -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="analytics-card yellow animate-card h-100">
                    <div class="analytics-icon"><i class="fas fa-rupee-sign"></i></div>
                    <div class="analytics-number">
                        ₹<?php echo number_format($stats['today_revenue']/1000, 1); ?>K
                    </div>
                    <div class="analytics-label">Today Revenue</div>
                </div>
            </div>

            <!-- 6. Monthly Revenue -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="analytics-card cyan animate-card h-100">
                    <div class="analytics-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="analytics-number">
                        ₹<?php echo number_format($stats['monthly_revenue']/1000, 0); ?>K
                    </div>
                    <div class="analytics-label">Monthly Revenue</div>
                </div>
            </div>

        </div><!-- /analytics row -->

        <!-- ══════════════════════════════════════════════════
             ★ NEW: DYNAMIC PRICE SYNC CARD (full-width row)
        ══════════════════════════════════════════════════ -->
        <div class="row mb-4 g-3">

            <!-- Price Sync Status Card -->
            <div class="col-lg-4 col-md-6">
                <div class="price-sync-card animate-card">
                    <div class="d-flex align-items-center mb-3 gap-3">
                        <div class="analytics-icon teal mb-0"
                             style="background:linear-gradient(135deg,#11998e,#38ef7d);
                                    width:55px;height:55px;border-radius:14px;flex-shrink:0;">
                            <i class="fas fa-tags fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Dynamic Price Engine</h6>
                            <small class="text-muted">Auto-updates at 1:00 AM daily</small>
                        </div>
                    </div>

                    <!-- Season badge -->
                    <div class="mb-3">
                        <small class="text-muted d-block mb-1">Current Season</small>
                        <span class="season-pill badge
                            <?php echo match($current_season) {
                                'Summer'       => 'bg-warning text-dark',
                                'Monsoon'      => 'bg-primary',
                                'Post-Harvest' => 'bg-success',
                                default        => 'bg-info text-dark'
                            }; ?>">
                            <i class="fas fa-<?php echo match($current_season){
                                'Summer'=>'sun','Monsoon'=>'cloud-rain',
                                'Post-Harvest'=>'seedling',default=>'snowflake'
                            }; ?> me-1"></i>
                            <?php echo htmlspecialchars($current_season); ?>
                        </span>
                    </div>

                    <!-- Sync stats -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-2 text-center">
                                <div class="fw-bold text-success fs-5"><?php echo $price_sync_today; ?></div>
                                <small class="text-muted">Synced Today</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-2 text-center">
                                <div class="fw-bold text-primary" style="font-size:.78rem;">
                                    <?php echo $last_sync_time
                                        ? date('d M, H:i', strtotime($last_sync_time))
                                        : 'Never'; ?>
                                </div>
                                <small class="text-muted">Last Sync</small>
                            </div>
                        </div>
                    </div>

                    <!-- Sync Now button (AJAX) -->
                    <button id="btnSyncNow" class="btn-sync mb-2" onclick="syncPricesNow()">
                        <i class="fas fa-sync-alt me-2"></i>Sync All Prices Now
                    </button>
                    <a href="manage_prices.php"
                       class="btn btn-outline-success w-100 rounded-3 fw-600">
                        <i class="fas fa-cog me-1"></i>Manage Base Prices
                    </a>

                    <!-- Result feedback -->
                    <div id="syncResult" class="mt-2 text-center small"></div>
                </div>
            </div>

            <!-- Price Info Panel (how it works summary) -->
            <div class="col-lg-8 col-md-6">
                <div class="analytics-card teal animate-card h-100"
                     style="border-left-color:#11998e; padding:28px;">
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-info-circle text-success me-2"></i>
                        How the Price Engine Works
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-3 col-sm-6">
                            <div class="d-flex align-items-start gap-2">
                                <span class="badge bg-primary rounded-circle p-2"
                                      style="min-width:28px;height:28px;
                                             display:flex;align-items:center;justify-content:center;">
                                    1
                                </span>
                                <div>
                                    <div class="fw-bold" style="font-size:.85rem;">Admin Sets Base</div>
                                    <small class="text-muted">Set base price &amp; target margin % per product</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="d-flex align-items-start gap-2">
                                <span class="badge bg-warning text-dark rounded-circle p-2"
                                      style="min-width:28px;height:28px;
                                             display:flex;align-items:center;justify-content:center;">
                                    2
                                </span>
                                <div>
                                    <div class="fw-bold" style="font-size:.85rem;">Cost Calculated</div>
                                    <small class="text-muted">Ingredient + overhead costs summed from your formulas</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="d-flex align-items-start gap-2">
                                <span class="badge bg-success rounded-circle p-2"
                                      style="min-width:28px;height:28px;
                                             display:flex;align-items:center;justify-content:center;">
                                    3
                                </span>
                                <div>
                                    <div class="fw-bold" style="font-size:.85rem;">Season Applied</div>
                                    <small class="text-muted">±3–8% multiplier based on peak / off season</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="d-flex align-items-start gap-2">
                                <span class="badge bg-danger rounded-circle p-2"
                                      style="min-width:28px;height:28px;
                                             display:flex;align-items:center;justify-content:center;">
                                    4
                                </span>
                                <div>
                                    <div class="fw-bold" style="font-size:.85rem;">Price Pushed Live</div>
                                    <small class="text-muted">
                                        <code>feedinventory.uprice</code> updated → customers see new price instantly
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Multiplier legend -->
                    <hr class="my-3">
                    <div class="d-flex flex-wrap gap-2">
                        <small class="fw-bold text-muted me-1">Seasonal Factors:</small>
                        <span class="badge bg-warning text-dark">☀ Summer (peak) ×1.08</span>
                        <span class="badge bg-primary">🌧 Monsoon ×1.03</span>
                        <span class="badge bg-success">🌾 Post-Harvest ×0.97</span>
                        <span class="badge bg-info text-dark">❄ Winter (off) ×0.95</span>
                        <span class="badge bg-secondary">Neutral ×1.00</span>
                    </div>
                </div>
            </div>

        </div><!-- /price sync row -->

        <!-- ══════════════════════════════════════════════════
             RECENT ORDERS  +  LOW STOCK
        ══════════════════════════════════════════════════ -->
        <div class="row">

            <!-- Recent Orders Table -->
            <div class="col-lg-8 mb-4">
                <div class="data-table">
                    <div class="p-4 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="mb-0 fw-bold">
                                <i class="fas fa-shopping-cart me-2"></i>Recent Orders
                            </h4>
                            <a href="update_order.php" class="btn btn-sm btn-primary rounded-pill">
                                View All
                            </a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                                <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold">
                                        #<?php echo str_pad($order['ord_id'], 4, '0', STR_PAD_LEFT); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($order['cname']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($order['ph']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($order['fname']); ?><br>
                                        <span class="badge bg-secondary">
                                            <?php echo htmlspecialchars($order['cat']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $order['oqty']; ?></td>
                                    <td class="fw-bold text-success">
                                        ₹<?php echo number_format($order['tamt'], 2); ?>
                                    </td>
                                    <td>
                                        <span class="badge-status badge-<?php echo strtolower($order['status']); ?>">
                                            <?php echo $order['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="update_order.php?order_id=<?php echo $order['ord_id']; ?>"
                                           class="btn btn-sm btn-outline-primary rounded-pill">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">No recent orders</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Low Stock Alert -->
            <div class="col-lg-4 mb-4">
                <div class="alert-card">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <h5 class="mb-0 fw-bold">Low Stock Alert</h5>
                    </div>
                    <p class="mb-0 opacity-75">Products need restocking</p>
                </div>

                <?php if ($low_stock && $low_stock->num_rows > 0): ?>
                    <?php while ($product = $low_stock->fetch_assoc()): ?>
                    <div class="low-stock-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($product['fname']); ?></h6>
                                <small class="text-muted">
                                    <?php echo htmlspecialchars($product['cat']); ?>
                                    | ₹<?php echo number_format($product['uprice'], 2); ?>
                                </small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-danger fs-6"><?php echo $product['stock']; ?></span>
                                <br><small class="text-muted">units left</small>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <div class="text-center mt-3">
                        <a href="manage_products.php" class="btn btn-light btn-sm rounded-pill">
                            <i class="fas fa-plus me-2"></i>Restock Now
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <p class="text-muted mb-0">All products well stocked!</p>
                    </div>
                <?php endif; ?>
            </div>

        </div><!-- /orders + stock row -->

    </div><!-- /main content -->
</div><!-- /row -->
</div><!-- /container-fluid -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- ══════════════════════════════════════════════════════
     ★ Dynamic Price Sync – AJAX handler
══════════════════════════════════════════════════════ -->
<script>
function syncPricesNow() {
    const btn = document.getElementById('btnSyncNow');
    const out = document.getElementById('syncResult');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Syncing prices…';
    out.innerHTML = '';

    fetch('cron_price_sync.php', { method: 'POST' })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                out.innerHTML =
                    `<span class="text-success fw-bold">
                        ✅ ${data.feeds_updated} feed(s) updated
                        &nbsp;|&nbsp; Season: <strong>${data.season}</strong>
                     </span>`;
                // Reload the "Synced Today" counter after 1.5 s
                setTimeout(() => location.reload(), 2500);
            } else {
                out.innerHTML =
                    `<span class="text-danger">❌ ${data.error ?? 'Sync failed. Check logs.'}</span>`;
            }
        })
        .catch(() => {
            out.innerHTML =
                '<span class="text-danger">❌ Network error. Please try again.</span>';
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Sync All Prices Now';
        });
}
</script>

</body>
</html>
<?php $conn->close(); ?>