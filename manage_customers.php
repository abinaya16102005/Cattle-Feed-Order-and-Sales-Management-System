<?php
// FILE: feedms/manage_customers.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_id   = $_SESSION['user_id'];
$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// ─── Handle status toggle ───────────────────────────────────────────────────
if (isset($_POST['update_status'])) {
    $customer_id = (int)$_POST['customer_id'];
    $new_status  = $_POST['status'] === 'Active' ? 'Active' : 'Inactive';

    $upd = $conn->prepare("UPDATE customers SET stat = ? WHERE cus_id = ?");
    $upd->bind_param("si", $new_status, $customer_id);
    $_SESSION[$upd->execute() ? 'success_msg' : 'error_msg'] =
        $upd->execute()
            ? "Customer status updated to <strong>$new_status</strong> successfully!"
            : "Error updating customer status.";
    $upd->close();
    header("Location: manage_customers.php");
    exit();
}

// ─── Handle delete ──────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $customer_id = (int)$_GET['delete'];

    $chk = $conn->prepare("SELECT COUNT(*) as cnt FROM salesorders WHERE cus_id = ?");
    $chk->bind_param("i", $customer_id);
    $chk->execute();
    $cnt = $chk->get_result()->fetch_assoc()['cnt'];
    $chk->close();

    if ($cnt > 0) {
        $_SESSION['error_msg'] = "Cannot delete customer with <strong>$cnt existing order(s)</strong>. Set status to Inactive instead.";
    } else {
        $del = $conn->prepare("DELETE FROM customers WHERE cus_id = ?");
        $del->bind_param("i", $customer_id);
        $_SESSION[$del->execute() ? 'success_msg' : 'error_msg'] =
            $del->execute() ? "Customer deleted successfully!" : "Error deleting customer.";
        $del->close();
    }
    header("Location: manage_customers.php");
    exit();
}

// ─── Pagination ─────────────────────────────────────────────────────────────
$per_page = 10;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

// ─── Search / Filter ────────────────────────────────────────────────────────
$search        = trim($_GET['search'] ?? '');
$status_filter = $_GET['status'] ?? '';
$where         = [];
$params        = [];
$types         = '';

if ($search !== '') {
    $like = "%$search%";
    $where[]  = "(cname LIKE ? OR email LIKE ? OR ph LIKE ?)";
    $params   = array_merge($params, [$like, $like, $like]);
    $types   .= 'sss';
}
if ($status_filter !== '') {
    $where[]  = "stat = ?";
    $params[] = $status_filter;
    $types   .= 's';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM customers $where_sql");
if ($params) $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages   = max(1, (int)ceil($total_records / $per_page));
$count_stmt->close();

// Fetch
// ✅ FIXED: select cus_id correctly — shows real AUTO_INCREMENT value
$fetch_params  = array_merge($params, [$per_page, $offset]);
$fetch_types   = $types . 'ii';
$list_stmt = $conn->prepare(
    "SELECT cus_id, cname, ph, email, address, rdate, stat
     FROM customers $where_sql
     ORDER BY cus_id DESC
     LIMIT ? OFFSET ?"
);
$list_stmt->bind_param($fetch_types, ...$fetch_params);
$list_stmt->execute();
$result = $list_stmt->get_result();

// ─── Stats ──────────────────────────────────────────────────────────────────
$total_customers   = (int)$conn->query("SELECT COUNT(*) FROM customers")->fetch_row()[0];
$active_customers  = (int)$conn->query("SELECT COUNT(*) FROM customers WHERE stat='Active'")->fetch_row()[0];
$inactive_customers= (int)$conn->query("SELECT COUNT(*) FROM customers WHERE stat='Inactive'")->fetch_row()[0];
$new_today         = (int)$conn->query("SELECT COUNT(*) FROM customers WHERE DATE(rdate)=CURDATE()")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers – SENGAM FEEDS Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --g: #155724; --gold: #FFD700; }
        body  { background:#f4f6f9; font-family:'Inter',sans-serif; }

        .admin-header {
            background: linear-gradient(135deg,var(--g) 0%,#0c3e1b 100%);
            color:#fff; padding:25px 0; margin-bottom:30px;
            box-shadow:0 4px 15px rgba(0,0,0,.2);
        }

        /* ✅ FIXED: ID column clearly visible */
        .id-badge {
            background: linear-gradient(135deg,var(--g),#27ae60);
            color:#fff; font-weight:700; font-size:.85rem;
            padding:4px 10px; border-radius:20px;
            display:inline-block; min-width:36px; text-align:center;
        }

        .stats-card {
            border:none; border-radius:12px;
            border-left:5px solid var(--g);
            box-shadow:0 2px 10px rgba(0,0,0,.08);
            background:#fff; transition:transform .3s,box-shadow .3s;
        }
        .stats-card:hover { transform:translateY(-6px); box-shadow:0 8px 25px rgba(0,0,0,.15); }
        .stats-icon { font-size:3rem; opacity:.15; }

        .table-card {
            box-shadow:0 0 25px rgba(0,0,0,.08);
            border-radius:12px; overflow:hidden; background:#fff;
        }
        .table thead { background:linear-gradient(135deg,var(--g),#1a7431); color:#fff; }
        .table tbody tr:hover { background:#f8f9fa; }

        .status-badge { font-size:.8rem; padding:5px 13px; font-weight:600; border-radius:20px; }

        .action-btn { font-size:.875rem; padding:5px 11px; border-radius:6px; transition:transform .2s; }
        .action-btn:hover { transform:scale(1.08); }

        .search-card { background:#fff; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,.08); }

        .page-link          { color:var(--g); }
        .page-link:hover    { color:#fff; background:var(--g); }
        .page-item.active .page-link { background:var(--g); border-color:var(--g); }

        .filter-badge { background:var(--gold); color:var(--g); padding:4px 14px; border-radius:20px; font-weight:600; }
    </style>
</head>
<body>

<!-- Header -->
<div class="admin-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="mb-1"><i class="fas fa-users me-2"></i>Customer Management</h2>
                <small class="opacity-75">
                    <i class="fas fa-user-shield me-1"></i>
                    Logged in as: <strong><?= htmlspecialchars($admin_name) ?></strong>
                </small>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="admin_home.php" class="btn btn-light me-2">
                    <i class="fas fa-arrow-left me-1"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">

    <!-- Flash messages -->
    <?php foreach (['success_msg' => 'success', 'error_msg' => 'danger'] as $key => $cls): ?>
        <?php if (isset($_SESSION[$key])): ?>
            <div class="alert alert-<?= $cls ?> alert-dismissible fade show">
                <i class="fas fa-<?= $cls === 'success' ? 'check' : 'exclamation' ?>-circle me-2"></i>
                <?= $_SESSION[$key] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION[$key]); ?>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- ✅ AUTO_INCREMENT reminder banner -->
    <?php
    // Check if cus_id is AUTO_INCREMENT — warn admin if not
    $ai_check = $conn->query(
        "SELECT AUTO_INCREMENT FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers'"
    );
    $ai_row = $ai_check ? $ai_check->fetch_assoc() : null;
    if ($ai_row && (int)$ai_row['AUTO_INCREMENT'] === 0):
    ?>
    <div class="alert alert-warning alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Database Fix Required!</strong>
        The <code>cus_id</code> column is not set to AUTO_INCREMENT — customer IDs will show as 0.
        Run this SQL in phpMyAdmin:<br>
        <code>ALTER TABLE customers MODIFY cus_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY;</code>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="row mb-4">
        <?php
        $stats = [
            ['Total Customers',   $total_customers,    'users',      'primary', '#155724'],
            ['Active Customers',  $active_customers,   'user-check', 'success', '#28a745'],
            ['Inactive',          $inactive_customers, 'user-times', 'danger',  '#dc3545'],
            ['New Today',         $new_today,          'user-plus',  'warning', '#ffc107'],
        ];
        foreach ($stats as [$label, $val, $icon, $cls, $color]):
        ?>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card stats-card" style="border-left-color:<?= $color ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1 text-uppercase" style="font-size:.75rem"><?= $label ?></h6>
                            <h2 class="mb-0 fw-bold text-<?= $cls ?>"><?= number_format($val) ?></h2>
                        </div>
                        <i class="fas fa-<?= $icon ?> stats-icon text-<?= $cls ?>"></i>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Search / Filter -->
    <div class="card search-card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold"><i class="fas fa-search me-1"></i>Search</label>
                    <input type="text" name="search" class="form-control"
                           placeholder="Name, email or phone…"
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold"><i class="fas fa-filter me-1"></i>Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="Active"   <?= $status_filter==='Active'   ? 'selected':'' ?>>Active</option>
                        <option value="Inactive" <?= $status_filter==='Inactive' ? 'selected':'' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success w-100"><i class="fas fa-search me-1"></i>Search</button>
                </div>
                <div class="col-md-2">
                    <a href="manage_customers.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-redo me-1"></i>Reset
                    </a>
                </div>
            </form>
            <?php if ($search || $status_filter): ?>
            <div class="mt-3">
                <small class="text-muted">
                    Found <strong><?= $total_records ?></strong> result(s)
                    <?php if ($search): ?>
                        <span class="filter-badge ms-2">Search: "<?= htmlspecialchars($search) ?>"</span>
                    <?php endif; ?>
                    <?php if ($status_filter): ?>
                        <span class="filter-badge ms-2">Status: <?= $status_filter ?></span>
                    <?php endif; ?>
                </small>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <!-- ✅ FIXED: ID column shows correctly -->
                        <th class="text-center" style="width:70px">ID</th>
                        <th><i class="fas fa-user me-1"></i> Name</th>
                        <th><i class="fas fa-phone me-1"></i> Phone</th>
                        <th><i class="fas fa-envelope me-1"></i> Email</th>
                        <th><i class="fas fa-map-marker-alt me-1"></i> Address</th>
                        <th><i class="fas fa-calendar me-1"></i> Registered</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width:180px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result->num_rows > 0):
                    while ($row = $result->fetch_assoc()):
                        $active   = $row['stat'] === 'Active';
                        $new_stat = $active ? 'Inactive' : 'Active';
                ?>
                <tr>
                    <!-- ✅ FIXED: shows real cus_id with green badge -->
                    <td class="text-center">
                        <span class="id-badge"><?= $row['cus_id'] ?></span>
                    </td>
                    <td><strong><?= htmlspecialchars($row['cname']) ?></strong></td>
                    <td><?= htmlspecialchars($row['ph']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><small><?= htmlspecialchars(mb_substr($row['address'] ?? '', 0, 35)) ?>…</small></td>
                    <td><small><?= date('d-M-Y', strtotime($row['rdate'])) ?></small></td>
                    <td class="text-center">
                        <span class="badge bg-<?= $active ? 'success' : 'danger' ?> status-badge">
                            <i class="fas fa-<?= $active ? 'check' : 'times' ?>-circle me-1"></i>
                            <?= $row['stat'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <!-- Toggle status -->
                        <form method="POST" style="display:inline"
                              onsubmit="return confirm('Change status to <?= $new_stat ?>?')">
                            <input type="hidden" name="customer_id" value="<?= $row['cus_id'] ?>">
                            <input type="hidden" name="status"      value="<?= $new_stat ?>">
                            <button type="submit" name="update_status"
                                    class="btn btn-sm btn-<?= $active ? 'warning' : 'success' ?> action-btn me-1"
                                    title="Set <?= $new_stat ?>">
                                <i class="fas fa-<?= $active ? 'ban' : 'check' ?>"></i>
                            </button>
                        </form>
                        <!-- View -->
                        <a href="view_customer_details.php?id=<?= $row['cus_id'] ?>"
                           class="btn btn-sm btn-info action-btn me-1" title="View details">
                            <i class="fas fa-eye"></i>
                        </a>
                        <!-- Delete -->
                        <a href="manage_customers.php?delete=<?= $row['cus_id'] ?>"
                           class="btn btn-sm btn-danger action-btn"
                           title="Delete"
                           onclick="return confirm('Delete this customer? This cannot be undone!')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="8" class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted d-block mb-3" style="opacity:.3"></i>
                        <h5 class="text-muted">No customers found</h5>
                        <p class="text-muted">Try adjusting your search criteria</p>
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="card-footer bg-light">
            <?php
            $qs = http_build_query(array_filter(['search' => $search, 'status' => $status_filter]));
            $qs = $qs ? '&' . $qs : '';
            ?>
            <nav>
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page-1 ?><?= $qs ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?><?= $qs ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page+1 ?><?= $qs ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <p class="text-center text-muted mt-2 mb-0" style="font-size:.85rem">
                Showing <?= $offset+1 ?> – <?= min($offset+$per_page, $total_records) ?>
                of <?= $total_records ?> customers
            </p>
        </div>
        <?php endif; ?>
    </div><!-- /table-card -->

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
$list_stmt->close();
$conn->close();
?>