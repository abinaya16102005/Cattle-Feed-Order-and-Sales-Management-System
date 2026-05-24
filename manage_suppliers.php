<?php
session_start();
include "config.php";

// Staff / Admin access only
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','staff'])) {
    header("Location: unauthorized.php");
    exit();
}

// Handle search and filter
$search        = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$query  = "SELECT * FROM supplier WHERE 1=1";
$params = [];
$types  = "";

if (!empty($search)) {
    $query .= " AND (sname LIKE ? OR semail LIKE ? OR sph LIKE ?)";
    $sp     = "%$search%";
    $params = [$sp, $sp, $sp];
    $types  = "sss";
}

if ($status_filter === 'active') {
    $query .= " AND is_active = 1";
} elseif ($status_filter === 'inactive') {
    $query .= " AND is_active = 0";
}

$query .= " ORDER BY sup_id DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result      = $stmt->get_result();
$total_count = $result->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Suppliers - SENGAM FEEDS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --secondary-gold: #FFD700;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            /* ✅ Pastel green background */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            min-height: 100vh;
            padding: 20px;
        }

        /* ✅ White card with green shadow */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(39, 174, 96, 0.18);
            overflow: hidden;
        }

        /* ✅ Header — dark green instead of purple */
        .header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h2 {
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-actions { display: flex; gap: 10px; align-items: center; }

        .btn {
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-add {
            background: white;
            color: var(--primary-green);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255,255,255,0.35);
            color: var(--primary-green);
        }

        .btn-back {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.35);
        }

        .btn-back:hover { background: rgba(255,255,255,0.3); color: white; }

        .content { padding: 30px; }

        /* ✅ Filters — light green tint */
        .filters {
            background: #f4faf6;
            border: 1px solid #c8e6c9;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group { flex: 1; min-width: 200px; }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #495057;
            font-size: 14px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #c8e6c9;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            transition: border-color 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.12);
        }

        /* ✅ Filter buttons — green */
        .btn-filter {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            align-self: flex-end;
            border-radius: 8px;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(21, 87, 36, 0.3);
            color: white;
        }

        .btn-reset {
            background: #6c757d;
            color: white;
            align-self: flex-end;
            border-radius: 8px;
        }

        .btn-reset:hover { background: #5a6268; color: white; }

        /* ✅ Stats card — green */
        .stats { display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap; }

        .stat-card {
            flex: 1; min-width: 200px;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 6px 20px rgba(21, 87, 36, 0.25);
        }

        .stat-icon { font-size: 40px; opacity: 0.8; }
        .stat-info h3 { font-size: 32px; margin-bottom: 5px; }
        .stat-info p  { font-size: 14px; opacity: 0.9; }

        /* Table */
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #c8e6c9;
        }

        table { width: 100%; border-collapse: collapse; background: white; }

        /* ✅ Table header — dark green */
        th {
            background: linear-gradient(135deg, var(--primary-green), #1e7a38);
            color: white;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 15px 12px;
            border-bottom: 1px solid #e8f5e9;
            font-size: 14px;
            color: #495057;
        }

        tr:hover { background: #f4faf6; }
        tr:last-child td { border-bottom: none; }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active   { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }

        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }

        .btn-edit {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            padding: 6px 14px;
            font-size: 13px;
            border-radius: 8px;
        }

        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(243, 156, 18, 0.4);
            color: white;
        }

        .btn-delete {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 6px 14px;
            font-size: 13px;
            border-radius: 8px;
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.4);
            color: white;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .no-data i { font-size: 64px; margin-bottom: 20px; opacity: 0.3; }
        .no-data h3 { font-size: 20px; margin-bottom: 10px; }

        /* ✅ Scrollbar */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 10px;
        }

        .search-icon { position: relative; }
        .search-icon input { padding-left: 40px; }
        .search-icon i {
            position: absolute;
            left: 15px; top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        /* Icons in table */
        .fa-phone, .fa-envelope { color: var(--primary-light) !important; }

        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: flex-start; }
            .filters { flex-direction: column; }
            .filter-group { width: 100%; }
            table { font-size: 12px; }
            th, td { padding: 10px 8px; }
            .action-buttons { flex-direction: column; }
            .btn { font-size: 12px; padding: 8px 15px; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- Header -->
    <div class="header">
        <h2>
            <i class="fas fa-truck"></i>
            Supplier Management
        </h2>
        <div class="header-actions">
            <a href="dashboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <a href="add_supplier.php" class="btn btn-add">
                <i class="fas fa-plus"></i> Add Supplier
            </a>
        </div>
    </div>

    <div class="content">

        <!-- Search & Filter -->
        <form method="GET" action="" class="filters">
            <div class="filter-group search-icon">
                <label><i class="fas fa-search"></i> Search Suppliers</label>
                <input type="text"
                       name="search"
                       placeholder="Search by name, email, or phone..."
                       value="<?= htmlspecialchars($search); ?>">
                <i class="fas fa-search"></i>
            </div>

            <div class="filter-group">
                <label><i class="fas fa-filter"></i> Status Filter</label>
                <select name="status">
                    <option value="all"      <?= $status_filter === 'all'      ? 'selected' : ''; ?>>All Suppliers</option>
                    <option value="active"   <?= $status_filter === 'active'   ? 'selected' : ''; ?>>Active Only</option>
                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
                </select>
            </div>

            <button type="submit" class="btn btn-filter">
                <i class="fas fa-search"></i> Apply
            </button>
            <a href="manage_suppliers.php" class="btn btn-reset">
                <i class="fas fa-redo"></i> Reset
            </a>
        </form>

        <!-- Stats -->
        <div class="stats">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-boxes"></i></div>
                <div class="stat-info">
                    <h3><?= $total_count; ?></h3>
                    <p>Total Suppliers Found</p>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($row['sup_id']); ?></strong></td>
                                <td><strong><?= htmlspecialchars($row['sname']); ?></strong></td>
                                <td>
                                    <i class="fas fa-phone"></i>
                                    <?= htmlspecialchars($row['sph']); ?>
                                </td>
                                <td>
                                    <i class="fas fa-envelope"></i>
                                    <?= htmlspecialchars($row['semail']); ?>
                                </td>
                                <td><?= htmlspecialchars($row['sadd']); ?></td>
                                <td>
                                    <?php if ($row['is_active'] == 1): ?>
                                        <span class="status-badge status-active">
                                            <i class="fas fa-check-circle"></i> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-inactive">
                                            <i class="fas fa-times-circle"></i> Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_supplier.php?id=<?= $row['sup_id']; ?>"
                                           class="btn btn-edit" title="Edit Supplier">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="delete_supplier.php?id=<?= $row['sup_id']; ?>"
                                           class="btn btn-delete"
                                           onclick="return confirm('Are you sure you want to delete this supplier? This cannot be undone.');"
                                           title="Delete Supplier">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="no-data">
                                    <i class="fas fa-inbox"></i>
                                    <h3>No Suppliers Found</h3>
                                    <p>
                                        <?php if (!empty($search) || $status_filter !== 'all'): ?>
                                            Try adjusting your search or filter criteria.
                                        <?php else: ?>
                                            Start by adding your first supplier.
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>