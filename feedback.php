<?php
// FILE: feedms/feedback.php
session_start();
require_once 'db_connect.php';

function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
function formatDateTime($dt) { return date('d M Y, h:i A', strtotime($dt)); }
function formatDate($d)      { return date('d M Y', strtotime($d)); }

$is_customer = isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
$is_admin    = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

if (!$is_customer && !$is_admin) {
    header("Location: login.php?error=unauthorized");
    exit();
}

$user_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';

// Submit Feedback (Customer)
if (isset($_POST['submit_feedback']) && $is_customer) {
    $ord_id = !empty($_POST['ord_id']) ? intval($_POST['ord_id']) : null;
    $ftxt   = sanitize($_POST['ftxt']);
    $rat    = intval($_POST['rat']);
    $cus_id = $_SESSION['user_id'];

    if ($rat < 1 || $rat > 5) { $_SESSION['error_msg'] = "Invalid rating value!"; header("Location: feedback.php"); exit(); }
    if (empty($ftxt))          { $_SESSION['error_msg'] = "Feedback text cannot be empty!"; header("Location: feedback.php"); exit(); }

    if ($ord_id !== null) {
        $cs = $conn->prepare("SELECT ord_id FROM salesorders WHERE ord_id = ? AND cus_id = ?");
        $cs->bind_param("ii", $ord_id, $cus_id);
        $cs->execute();
        if ($cs->get_result()->num_rows === 0) { $_SESSION['error_msg'] = "Invalid order selected!"; $cs->close(); header("Location: feedback.php"); exit(); }
        $cs->close();
    }

    $stmt = $conn->prepare("INSERT INTO feedback (cus_id, ord_id, ftxt, rat, fdat) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iisi", $cus_id, $ord_id, $ftxt, $rat);
    $_SESSION[$stmt->execute() ? 'success_msg' : 'error_msg'] = $stmt->execute() ? "Feedback submitted successfully! Thank you." : "Failed to submit feedback.";
    $stmt->close();
    header("Location: feedback.php"); exit();
}

// Delete Feedback (Admin)
if (isset($_GET['delete']) && $is_admin) {
    $fb_id = intval($_GET['delete']);
    $stmt  = $conn->prepare("DELETE FROM feedback WHERE fb_id = ?");
    $stmt->bind_param("i", $fb_id);
    $_SESSION[$stmt->execute() ? 'success_msg' : 'error_msg'] = $stmt->execute() ? "Feedback deleted successfully!" : "Failed to delete feedback.";
    $stmt->close();
    header("Location: feedback.php"); exit();
}

// Fetch feedback
if ($is_customer) {
    $cus_id = $_SESSION['user_id'];
    $stmt   = $conn->prepare("SELECT fb_id, ftxt, rat, fdat, ord_id FROM feedback WHERE cus_id = ? ORDER BY fdat DESC");
    $stmt->bind_param("i", $cus_id);
    $stmt->execute();
    $feedbacks = $stmt->get_result();
    $stmt->close();

    $os = $conn->prepare("SELECT o.ord_id, o.odat FROM salesorders o WHERE o.cus_id = ? AND o.status = 'Delivered' AND o.ord_id NOT IN (SELECT COALESCE(ord_id,0) FROM feedback WHERE cus_id = ? AND ord_id IS NOT NULL) ORDER BY o.odat DESC");
    $os->bind_param("ii", $cus_id, $cus_id);
    $os->execute();
    $available_orders = $os->get_result();
    $os->close();
} else {
    $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
    $sql    = "SELECT f.fb_id, f.ftxt, f.rat, f.fdat, f.ord_id, c.cname, c.email, c.ph FROM feedback f JOIN customers c ON f.cus_id = c.cus_id WHERE 1=1";
    if ($filter == '5star') $sql .= " AND f.rat = 5";
    elseif ($filter == 'low') $sql .= " AND f.rat <= 2";
    $sql .= " ORDER BY f.fdat DESC";
    $feedbacks = $conn->query($sql);

    $sq    = $conn->query("SELECT COUNT(*) as total, ROUND(AVG(rat),1) as avg_rating, SUM(CASE WHEN rat=5 THEN 1 ELSE 0 END) as five_star, SUM(CASE WHEN rat<=2 THEN 1 ELSE 0 END) as low_rating FROM feedback");
    $stats = $sq->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --accent-orange: #ff6b35;
            --accent-blue:   #4e73df;
            --dark-bg:       #1a1d29;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            /* ✅ Pastel green background */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        /* ✅ Header — white with green shadow */
        .top-header {
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(39,174,96,0.15);
            padding: 20px 0;
            position: sticky; top: 0; z-index: 1000;
        }

        .header-content {
            display: flex; justify-content: space-between; align-items: center;
            max-width: 1400px; margin: 0 auto; padding: 0 30px;
        }

        .logo-section { display: flex; align-items: center; gap: 15px; }

        .logo-icon {
            width: 50px; height: 50px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(21,87,36,0.3);
        }

        .logo-text h1 { font-size: 1.5rem; font-weight: 800; color: var(--dark-bg); margin: 0; }
        .logo-text p  { font-size: 0.85rem; color: #6c757d; margin: 0; }

        .user-section { display: flex; align-items: center; gap: 20px; }
        .nav-menu { display: flex; gap: 10px; }

        .nav-btn {
            padding: 10px 20px; border-radius: 10px;
            background: white; border: 2px solid #c8e6c9;
            color: #495057; text-decoration: none; font-weight: 600;
            transition: all 0.3s; display: flex; align-items: center; gap: 8px;
        }

        .nav-btn:hover, .nav-btn.active {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border-color: var(--primary-green);
            transform: translateY(-2px);
        }

        /* ✅ User info pill — dark green */
        .user-info {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 50px; color: white;
        }

        .user-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: white; display: flex; align-items: center; justify-content: center;
            color: var(--primary-green); font-weight: 700;
        }

        .main-content { max-width: 1400px; margin: 40px auto; padding: 0 30px; }

        /* ✅ Page title card */
        .page-title-section {
            background: white; border-radius: 20px; padding: 40px; margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(39,174,96,0.12);
            position: relative; overflow: hidden;
        }

        .page-title-section::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
        }

        .title-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }

        .title-content h2 {
            font-size: 2.5rem; font-weight: 800; color: var(--dark-bg);
            margin-bottom: 10px; display: flex; align-items: center; gap: 15px;
        }

        /* ✅ Title icon — green */
        .title-icon {
            width: 60px; height: 60px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 15px; display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1.8rem;
        }

        .title-content p { color: #6c757d; font-size: 1.1rem; }

        /* ✅ Submit button — green */
        .submit-btn {
            padding: 15px 35px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border: none; border-radius: 50px;
            font-weight: 700; font-size: 1.1rem; cursor: pointer; transition: all 0.3s;
            box-shadow: 0 8px 25px rgba(21,87,36,0.3);
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(21,87,36,0.4);
        }

        /* Stats */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px,1fr));
            gap: 25px; margin-bottom: 30px;
        }

        .stat-card {
            background: white; border-radius: 20px; padding: 30px;
            box-shadow: 0 10px 30px rgba(39,174,96,0.10);
            transition: all 0.3s; position: relative; overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
        }

        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 15px 40px rgba(39,174,96,0.18); }

        .stat-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }

        .stat-icon {
            width: 60px; height: 60px; border-radius: 15px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; color: white;
        }

        /* ✅ All stat icons → green variants */
        .stat-icon.primary { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); }
        .stat-icon.success { background: linear-gradient(135deg, #11998e, #38ef7d); }
        .stat-icon.warning { background: linear-gradient(135deg, #f39c12, #e67e22); }
        .stat-icon.danger  { background: linear-gradient(135deg, #e74c3c, #c0392b); }

        .stat-number { font-size: 2.5rem; font-weight: 900; color: var(--dark-bg); margin-bottom: 5px; }
        .stat-label  { color: #6c757d; font-weight: 600; font-size: 0.95rem; }

        /* ✅ Filter section */
        .filter-section {
            background: white; border-radius: 20px; padding: 25px; margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(39,174,96,0.10); text-align: center;
        }

        .filter-btn {
            padding: 12px 30px; margin: 5px;
            border: 2px solid #c8e6c9; border-radius: 50px;
            background: white; color: #495057; text-decoration: none;
            font-weight: 600; display: inline-flex; align-items: center; gap: 10px;
            transition: all 0.3s;
        }

        .filter-btn:hover, .filter-btn.active {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border-color: var(--primary-green);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(21,87,36,0.3);
        }

        /* Feedback cards */
        .feedback-container { display: grid; gap: 25px; }

        .feedback-card {
            background: white; border-radius: 20px; padding: 30px;
            box-shadow: 0 10px 30px rgba(39,174,96,0.10);
            transition: all 0.3s; position: relative; border-left: 6px solid;
        }

        .feedback-card.rating-5 { border-left-color: #11998e; }
        .feedback-card.rating-4 { border-left-color: #27ae60; }
        .feedback-card.rating-3 { border-left-color: #f5af19; }
        .feedback-card.rating-2 { border-left-color: #e74c3c; }
        .feedback-card.rating-1 { border-left-color: #c0392b; }

        .feedback-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(39,174,96,0.18); }

        .feedback-header {
            display: flex; justify-content: space-between; align-items: start;
            margin-bottom: 20px; flex-wrap: wrap; gap: 15px;
        }

        .feedback-user { display: flex; align-items: center; gap: 15px; }

        /* ✅ User avatar — green */
        .user-avatar-large {
            width: 55px; height: 55px; border-radius: 15px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1.5rem; font-weight: 700;
        }

        .user-details h5 { font-weight: 700; color: var(--dark-bg); margin: 0; }
        .user-details small { color: #6c757d; }

        .feedback-rating { text-align: right; }
        .stars { font-size: 1.5rem; color: #ffc107; margin-bottom: 5px; }
        .feedback-date { color: #6c757d; font-size: 0.9rem; }

        /* ✅ Feedback text box — light green tint */
        .feedback-text {
            background: #f4faf6; border: 1px solid #c8e6c9;
            padding: 20px; border-radius: 15px;
            color: #495057; line-height: 1.7; margin-bottom: 15px; font-size: 1.05rem;
        }

        .feedback-footer {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 10px;
        }

        /* ✅ Order badge — green */
        .order-badge {
            padding: 8px 16px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border-radius: 50px; font-weight: 600; font-size: 0.9rem;
        }

        /* Delete button — red (kept distinct) */
        .delete-btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white; border: none; border-radius: 50px;
            font-weight: 600; cursor: pointer; transition: all 0.3s;
        }

        .delete-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(231,76,60,0.4); }

        /* Empty state */
        .empty-state {
            background: white; border-radius: 20px; padding: 80px 40px;
            text-align: center; box-shadow: 0 10px 30px rgba(39,174,96,0.10);
        }

        /* ✅ Empty icon — green */
        .empty-icon {
            width: 120px; height: 120px; margin: 0 auto 30px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 30px; display: flex; align-items: center; justify-content: center;
            color: white; font-size: 4rem;
        }

        .empty-state h3 { color: var(--dark-bg); font-weight: 700; margin-bottom: 15px; }
        .empty-state p  { color: #6c757d; font-size: 1.1rem; margin-bottom: 25px; }

        /* Modal */
        .modal-content { border: none; border-radius: 25px; overflow: hidden; }

        /* ✅ Modal header — green */
        .modal-header {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border: none; padding: 25px 30px;
        }

        .modal-title { font-weight: 800; font-size: 1.5rem; }
        .modal-body  { padding: 40px; }

        .form-label { font-weight: 700; color: var(--dark-bg); margin-bottom: 10px; font-size: 1.05rem; }

        /* ✅ Inputs — green border */
        .form-select, .form-control {
            border: 2px solid #c8e6c9; border-radius: 12px;
            padding: 12px 18px; font-size: 1rem; background: #f4faf6; transition: all 0.3s;
        }

        .form-select:focus, .form-control:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(39,174,96,0.15);
            background: white;
        }

        /* Star rating */
        .star-rating-container {
            background: linear-gradient(135deg, #f4faf6, #e8f5e9);
            border: 1px solid #c8e6c9;
            padding: 30px; border-radius: 15px; text-align: center;
        }

        .star-rating { font-size: 3rem; cursor: pointer; display: inline-block; margin-bottom: 15px; }

        .star-rating i {
            color: #dee2e6; transition: all 0.3s; margin: 0 8px;
        }

        .star-rating i:hover, .star-rating i.active {
            color: #ffc107; transform: scale(1.2) rotate(15deg);
        }

        .rating-label { font-size: 1.2rem; font-weight: 700; color: var(--dark-bg); }

        .modal-footer { border: none; padding: 25px 40px; background: #f4faf6; }

        .btn-cancel {
            padding: 12px 30px; background: white;
            border: 2px solid #c8e6c9; color: #495057;
            border-radius: 50px; font-weight: 700; transition: all 0.3s;
        }

        .btn-cancel:hover { background: #f4faf6; border-color: #a5d6a7; }

        /* ✅ Modal submit button — green */
        .btn-submit {
            padding: 12px 35px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border: none; border-radius: 50px;
            font-weight: 700; transition: all 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(21,87,36,0.35);
            color: white;
        }

        .alert {
            border-radius: 15px; border: none; padding: 20px 25px;
            box-shadow: 0 5px 20px rgba(39,174,96,0.12); margin-bottom: 25px;
        }

        .alert i { font-size: 1.3rem; margin-right: 12px; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            .header-content  { flex-direction: column; gap: 20px; }
            .nav-menu        { width: 100%; justify-content: center; flex-wrap: wrap; }
            .title-row       { flex-direction: column; text-align: center; }
            .title-content h2{ font-size: 2rem; flex-direction: column; }
            .stats-grid      { grid-template-columns: 1fr; }
            .feedback-header { flex-direction: column; }
            .feedback-rating { text-align: left; }
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="top-header">
    <div class="header-content">
        <div class="logo-section">
            <div class="logo-icon"><i class="fas fa-leaf"></i></div>
            <div class="logo-text">
                <h1>SENGAM FEEDS</h1>
                <p><?php echo $is_admin ? 'Admin Panel' : 'Customer Portal'; ?></p>
            </div>
        </div>

        <div class="user-section">
            <div class="nav-menu">
                <?php if ($is_admin): ?>
                    <a href="admin_home.php"  class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a href="update_order.php" class="nav-btn"><i class="fas fa-shopping-cart"></i> Orders</a>
                    <a href="feedback.php"    class="nav-btn active"><i class="fas fa-comment-dots"></i> Feedback</a>
                <?php else: ?>
                    <a href="customer_home.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a href="my_orders.php"     class="nav-btn"><i class="fas fa-box"></i> Orders</a>
                    <a href="feedback.php"      class="nav-btn active"><i class="fas fa-comment-dots"></i> Feedback</a>
                <?php endif; ?>
                <a href="logout.php" class="nav-btn"><i class="fas fa-sign-out-alt"></i></a>
            </div>

            <div class="user-info">
                <div class="user-avatar"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
                <span><?php echo htmlspecialchars($user_name); ?></span>
            </div>
        </div>
    </div>
</div>

<div class="main-content">

    <?php if (isset($_SESSION['success_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_msg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Page Title -->
    <div class="page-title-section">
        <div class="title-row">
            <div class="title-content">
                <h2>
                    <div class="title-icon"><i class="fas fa-comment-dots"></i></div>
                    <?php echo $is_admin ? 'Customer Feedback' : 'My Feedback'; ?>
                </h2>
                <p><?php echo $is_admin ? 'View and manage customer reviews and ratings' : 'Share your experience and help us improve'; ?></p>
            </div>
            <?php if ($is_customer): ?>
                <button class="submit-btn" data-bs-toggle="modal" data-bs-target="#feedbackModal">
                    <i class="fas fa-plus me-2"></i> Submit Feedback
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Admin Stats -->
    <?php if ($is_admin): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total Feedback</div>
                    </div>
                    <div class="stat-icon primary"><i class="fas fa-comments"></i></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?php echo $stats['avg_rating'] ?: '0.0'; ?> <i class="fas fa-star" style="font-size:1.5rem;color:#ffc107;"></i></div>
                        <div class="stat-label">Average Rating</div>
                    </div>
                    <div class="stat-icon success"><i class="fas fa-star"></i></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?php echo $stats['five_star']; ?></div>
                        <div class="stat-label">5-Star Reviews</div>
                    </div>
                    <div class="stat-icon warning"><i class="fas fa-trophy"></i></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?php echo $stats['low_rating']; ?></div>
                        <div class="stat-label">Low Ratings</div>
                    </div>
                    <div class="stat-icon danger"><i class="fas fa-exclamation-triangle"></i></div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <a href="feedback.php?filter=all"   class="filter-btn <?php echo $filter=='all'   ? 'active' : ''; ?>"><i class="fas fa-list"></i> All Feedback</a>
            <a href="feedback.php?filter=5star" class="filter-btn <?php echo $filter=='5star' ? 'active' : ''; ?>"><i class="fas fa-star"></i> 5-Star Only</a>
            <a href="feedback.php?filter=low"   class="filter-btn <?php echo $filter=='low'   ? 'active' : ''; ?>"><i class="fas fa-exclamation-circle"></i> Low Ratings</a>
        </div>
    <?php endif; ?>

    <!-- Feedback Cards -->
    <div class="feedback-container">
        <?php if ($feedbacks->num_rows > 0): ?>
            <?php while ($fb = $feedbacks->fetch_assoc()): ?>
                <div class="feedback-card rating-<?php echo $fb['rat']; ?>">
                    <div class="feedback-header">
                        <div class="feedback-user">
                            <div class="user-avatar-large">
                                <?php echo $is_admin ? strtoupper(substr($fb['cname'],0,1)) : strtoupper(substr($user_name,0,1)); ?>
                            </div>
                            <div class="user-details">
                                <h5><?php echo $is_admin ? sanitize($fb['cname']) : sanitize($user_name); ?></h5>
                                <?php if ($is_admin): ?>
                                    <small><i class="fas fa-phone me-1"></i><?php echo sanitize($fb['ph']); ?></small><br>
                                    <small><i class="fas fa-envelope me-1"></i><?php echo sanitize($fb['email']); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="feedback-rating">
                            <div class="stars">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                    <i class="fas fa-star<?php echo $i<=$fb['rat'] ? '' : ' opacity-25'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="feedback-date"><?php echo formatDateTime($fb['fdat']); ?></div>
                        </div>
                    </div>

                    <div class="feedback-text">
                        <?php echo nl2br(sanitize($fb['ftxt'])); ?>
                    </div>

                    <div class="feedback-footer">
                        <?php if ($fb['ord_id']): ?>
                            <span class="order-badge">
                                <i class="fas fa-shopping-cart me-1"></i> Order #<?php echo $fb['ord_id']; ?>
                            </span>
                        <?php else: ?>
                            <span class="order-badge" style="background:linear-gradient(135deg,#6c757d,#495057);">
                                <i class="fas fa-comment me-1"></i> General Feedback
                            </span>
                        <?php endif; ?>

                        <?php if ($is_admin): ?>
                            <button onclick="confirmDelete(<?php echo $fb['fb_id']; ?>)" class="delete-btn">
                                <i class="fas fa-trash me-1"></i> Delete
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-comment-slash"></i></div>
                <h3>No Feedback Yet</h3>
                <p><?php echo $is_admin ? 'No customer feedback has been submitted yet.' : "You haven't submitted any feedback yet."; ?></p>
                <?php if ($is_customer): ?>
                    <button class="submit-btn" data-bs-toggle="modal" data-bs-target="#feedbackModal">
                        <i class="fas fa-plus me-2"></i> Submit Your First Feedback
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Submit Feedback Modal (Customer) -->
<?php if ($is_customer): ?>
<div class="modal fade" id="feedbackModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-comment-dots me-2"></i>Submit Feedback</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-4">
                        <label class="form-label"><i class="fas fa-shopping-cart me-2"></i>Order (Optional)</label>
                        <select name="ord_id" class="form-select">
                            <option value="">General Feedback (No specific order)</option>
                            <?php while ($order = $available_orders->fetch_assoc()): ?>
                                <option value="<?php echo $order['ord_id']; ?>">
                                    Order #<?php echo $order['ord_id']; ?> - <?php echo formatDate($order['odat']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="text-muted">Select an order if your feedback is about a specific purchase</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label"><i class="fas fa-star me-2"></i>Your Rating <span class="text-danger">*</span></label>
                        <div class="star-rating-container">
                            <div class="star-rating" id="starRating">
                                <i class="far fa-star" data-rating="1"></i>
                                <i class="far fa-star" data-rating="2"></i>
                                <i class="far fa-star" data-rating="3"></i>
                                <i class="far fa-star" data-rating="4"></i>
                                <i class="far fa-star" data-rating="5"></i>
                            </div>
                            <div class="rating-label" id="ratingLabel">Click stars to rate</div>
                            <input type="hidden" name="rat" id="ratingInput" value="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-comment me-2"></i>Your Feedback <span class="text-danger">*</span></label>
                        <textarea name="ftxt" class="form-control" rows="6"
                                  placeholder="Share your experience with us..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="submit_feedback" class="btn-submit">
                        <i class="fas fa-paper-plane me-2"></i>Submit Feedback
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const stars       = document.querySelectorAll('.star-rating i');
    const ratingInput = document.getElementById('ratingInput');
    const ratingLabel = document.getElementById('ratingLabel');

    const ratingTexts = {
        1: '⭐ Poor', 2: '⭐⭐ Fair', 3: '⭐⭐⭐ Good',
        4: '⭐⭐⭐⭐ Very Good', 5: '⭐⭐⭐⭐⭐ Excellent'
    };

    if (stars.length) {
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const r = this.getAttribute('data-rating');
                ratingInput.value = r;
                ratingLabel.textContent = ratingTexts[r];
                stars.forEach((s, i) => {
                    if (i < r) { s.classList.remove('far'); s.classList.add('fas','active'); }
                    else       { s.classList.remove('fas','active'); s.classList.add('far'); }
                });
            });

            star.addEventListener('mouseenter', function() {
                const r = this.getAttribute('data-rating');
                stars.forEach((s, i) => s.style.color = i < r ? '#ffc107' : '#dee2e6');
            });
        });

        document.querySelector('.star-rating').addEventListener('mouseleave', function() {
            const cur = ratingInput.value;
            stars.forEach((s, i) => s.style.color = i < cur ? '#ffc107' : '#dee2e6');
        });
    }

    function confirmDelete(fbId) {
        if (confirm('Are you sure you want to delete this feedback?')) {
            window.location.href = 'feedback.php?delete=' + fbId;
        }
    }
</script>
</body>
</html>
<?php $conn->close(); ?>