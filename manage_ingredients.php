<?php
// FILE: feedms/manage_ingredients.php
// Ingredient Management - Matches your exact database structure

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'staff', 'manager'])) {
    $_SESSION['error_msg'] = "Access denied.";
    header("Location: login.php");
    exit();
}

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin');
$success_msg = "";
$error_msg = "";

// ADD INGREDIENT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_ingredient'])) {
    $ingredient_name = trim($_POST['ingredient_name']);
    $ingredient_type = trim($_POST['ingredient_type']);
    $description = trim($_POST['description']);
    $nutritional_value = trim($_POST['nutritional_value']);
    $unit_measure = trim($_POST['unit_measure']);
    $cost_per_unit = floatval($_POST['cost_per_unit']);
    $supplier_name = trim($_POST['supplier_name']);
    $stock_available = intval($_POST['stock_available']);
    $season_availability = trim($_POST['season_availability']);
    $min_price = !empty($_POST['min_price']) ? floatval($_POST['min_price']) : NULL;
    $max_price = !empty($_POST['max_price']) ? floatval($_POST['max_price']) : NULL;
    $avg_price = !empty($_POST['avg_price']) ? floatval($_POST['avg_price']) : $cost_per_unit;
    
    if (empty($ingredient_name) || empty($ingredient_type)) {
        $error_msg = "Ingredient name and type are required.";
    } else {
        $insert_sql = "INSERT INTO ingredients (
            ingredient_name, ingredient_type, description, nutritional_value, 
            unit_measure, cost_per_unit, supplier_name, stock_available, 
            season_availability, min_price, max_price, avg_price
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt, "sssssdsissdd", 
            $ingredient_name, $ingredient_type, $description, $nutritional_value,
            $unit_measure, $cost_per_unit, $supplier_name, $stock_available,
            $season_availability, $min_price, $max_price, $avg_price
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "Ingredient added successfully!";
        } else {
            $error_msg = "Error: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// UPDATE INGREDIENT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ingredient'])) {
    $ingredient_id = intval($_POST['ingredient_id']);
    $cost_per_unit = floatval($_POST['cost_per_unit']);
    $stock_available = intval($_POST['stock_available']);
    $supplier_name = trim($_POST['supplier_name']);
    
    $update_sql = "UPDATE ingredients 
                   SET cost_per_unit = ?, stock_available = ?, supplier_name = ?
                   WHERE ingredient_id = ?";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "disi", $cost_per_unit, $stock_available, $supplier_name, $ingredient_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $success_msg = "Ingredient updated successfully!";
    } else {
        $error_msg = "Error: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// DELETE INGREDIENT
if (isset($_GET['delete'])) {
    $ingredient_id = intval($_GET['delete']);
    $delete_sql = "DELETE FROM ingredients WHERE ingredient_id = ?";
    $stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($stmt, "i", $ingredient_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $success_msg = "Ingredient deleted!";
    } else {
        $error_msg = "Error: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// Filtering
$type_filter = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : '';
$season_filter = isset($_GET['season']) ? mysqli_real_escape_string($conn, $_GET['season']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where_conditions = [];
if (!empty($type_filter)) $where_conditions[] = "ingredient_type = '$type_filter'";
if (!empty($season_filter)) $where_conditions[] = "season_availability = '$season_filter'";
if (!empty($search)) {
    $search_term = mysqli_real_escape_string($conn, $search);
    $where_conditions[] = "(ingredient_name LIKE '%$search_term%' OR supplier_name LIKE '%$search_term%')";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$ingredients_sql = "SELECT * FROM ingredients $where_clause ORDER BY ingredient_name ASC";
$ingredients_result = mysqli_query($conn, $ingredients_sql);

// Statistics
$total_ingredients = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ingredients"))['count'];
$total_value = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stock_available * cost_per_unit) as value FROM ingredients"))['value'] ?? 0;
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ingredients WHERE stock_available < 500"))['count'];
$ingredient_types = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT ingredient_type) as count FROM ingredients"))['count'];

$types_query = "SELECT ingredient_type, COUNT(*) as count, SUM(stock_available * cost_per_unit) as value 
                FROM ingredients GROUP BY ingredient_type ORDER BY count DESC";
$types_result = mysqli_query($conn, $types_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingredient Management - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --primary-green: #155724; --secondary-gold: #FFD700; }
        body { background: linear-gradient(135deg, #f5f7fa 0%, #e8eef3 100%); font-family: 'Inter', sans-serif; min-height: 100vh; }
        .admin-header { background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%); color: white; padding: 30px 0; margin-bottom: 30px; box-shadow: 0 8px 25px rgba(0,0,0,0.3); }
        .stats-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); transition: all 0.3s ease; border-left: 5px solid; margin-bottom: 25px; height: 100%; }
        .stats-card:hover { transform: translateY(-5px); box-shadow: 0 8px 30px rgba(0,0,0,0.15); }
        .stats-card.total { border-left-color: #667eea; }
        .stats-card.value { border-left-color: #28a745; }
        .stats-card.low { border-left-color: #dc3545; }
        .stats-card.types { border-left-color: #17a2b8; }
        .stat-number { font-size: 2.5rem; font-weight: 900; color: #212529; line-height: 1; }
        .stat-label { color: #6c757d; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; margin-top: 10px; }
        .card-custom { background: white; border-radius: 15px; padding: 30px; margin-bottom: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .section-title { color: var(--primary-green); font-weight: 800; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid var(--secondary-gold); display: flex; align-items: center; }
        .section-title i { font-size: 1.8rem; margin-right: 15px; }
        .filter-tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 25px; }
        .filter-tab { padding: 10px 20px; border-radius: 25px; border: 2px solid #e9ecef; background: white; color: #6c757d; font-weight: 600; text-decoration: none; transition: all 0.3s ease; }
        .filter-tab:hover, .filter-tab.active { background: linear-gradient(135deg, var(--primary-green), #27ae60); color: white; border-color: var(--primary-green); transform: translateY(-2px); }
        .ingredient-card { background: linear-gradient(135deg, #f8f9fa, #e9ecef); border-radius: 12px; padding: 20px; margin-bottom: 15px; border-left: 5px solid var(--primary-green); transition: all 0.3s; }
        .ingredient-card:hover { transform: translateX(5px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .type-badge { display: inline-block; padding: 6px 16px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; }
        .type-grain { background: linear-gradient(135deg, #fff3cd, #ffe69c); color: #856404; }
        .type-protein { background: linear-gradient(135deg, #f8d7da, #f5c6cb); color: #721c24; }
        .type-mineral { background: linear-gradient(135deg, #d1ecf1, #bee5eb); color: #0c5460; }
        .type-vitamin { background: linear-gradient(135deg, #d4edda, #c3e6cb); color: #155724; }
        .type-additive { background: linear-gradient(135deg, #e2e3e5, #d6d8db); color: #383d41; }
        .type-fat { background: linear-gradient(135deg, #ffeaa7, #fdcb6e); color: #6c5ce7; }
        .type-fiber { background: linear-gradient(135deg, #dfe6e9, #b2bec3); color: #2d3436; }
        .stock-badge { padding: 5px 12px; border-radius: 15px; font-size: 0.85rem; font-weight: 600; }
        .stock-high { background: #d4edda; color: #155724; }
        .stock-medium { background: #fff3cd; color: #856404; }
        .stock-low { background: #f8d7da; color: #721c24; }
        .modal-header { background: linear-gradient(135deg, var(--primary-green), #27ae60); color: white; }
        .empty-state { text-align: center; padding: 60px 20px; }
        .empty-state i { font-size: 5rem; color: #dee2e6; margin-bottom: 20px; }
    </style>
</head>
<body>

    <div class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1"><i class="fas fa-flask me-3"></i>Ingredient Management with Cost Analysis</h2>
                    <small class="opacity-75"><i class="fas fa-user-shield me-2"></i>Admin: <strong><?php echo htmlspecialchars($user_name); ?></strong></small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="dashboard.php" class="btn btn-light me-2"><i class="fas fa-arrow-left me-2"></i>Dashboard</a>
                    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="fas fa-plus me-2"></i>Add Ingredient
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stats-card total">
                    <div class="stat-number"><?php echo $total_ingredients; ?></div>
                    <div class="stat-label">Total Ingredients</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card value">
                    <div class="stat-number">₹<?php echo number_format($total_value, 0); ?></div>
                    <div class="stat-label">Inventory Value</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card low">
                    <div class="stat-number"><?php echo $low_stock; ?></div>
                    <div class="stat-label">Low Stock Items</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card types">
                    <div class="stat-number"><?php echo $ingredient_types; ?></div>
                    <div class="stat-label">Ingredient Types</div>
                </div>
            </div>
        </div>

        <!-- Type Breakdown -->
        <div class="card-custom mb-4">
            <h5 class="fw-bold mb-3"><i class="fas fa-chart-pie me-2"></i>Inventory by Type</h5>
            <div class="row">
                <?php while ($type_row = mysqli_fetch_assoc($types_result)): ?>
                    <div class="col-md-4 mb-3">
                        <div class="d-flex justify-content-between align-items-center p-3" style="background: #f8f9fa; border-radius: 10px;">
                            <div>
                                <strong><?php echo $type_row['ingredient_type']; ?></strong><br>
                                <small class="text-muted"><?php echo $type_row['count']; ?> items</small>
                            </div>
                            <div class="text-end">
                                <strong class="text-success">₹<?php echo number_format($type_row['value'], 0); ?></strong>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Filters & List -->
        <div class="card-custom">
            <div class="row align-items-end mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold"><i class="fas fa-search me-2"></i>Search</label>
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control" placeholder="Name or Supplier..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-success"><i class="fas fa-search"></i></button>
                    </form>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-bold"><i class="fas fa-filter me-2"></i>Quick Filters</label>
                    <div class="filter-tabs">
                        <a href="?" class="filter-tab <?php echo empty($type_filter) && empty($season_filter) ? 'active' : ''; ?>">All</a>
                        <a href="?type=Grain" class="filter-tab <?php echo $type_filter === 'Grain' ? 'active' : ''; ?>">Grain</a>
                        <a href="?type=Protein" class="filter-tab <?php echo $type_filter === 'Protein' ? 'active' : ''; ?>">Protein</a>
                        <a href="?type=Mineral" class="filter-tab <?php echo $type_filter === 'Mineral' ? 'active' : ''; ?>">Mineral</a>
                        <a href="?season=Post-Harvest" class="filter-tab <?php echo $season_filter === 'Post-Harvest' ? 'active' : ''; ?>">Post-Harvest</a>
                        <a href="?season=All Year" class="filter-tab <?php echo $season_filter === 'All Year' ? 'active' : ''; ?>">All Year</a>
                    </div>
                </div>
            </div>

            <?php if ($ingredients_result && mysqli_num_rows($ingredients_result) > 0): ?>
                <?php while ($ing = mysqli_fetch_assoc($ingredients_result)): 
                    $stock_class = $ing['stock_available'] > 1000 ? 'stock-high' : ($ing['stock_available'] > 500 ? 'stock-medium' : 'stock-low');
                    $type_class = 'type-' . strtolower($ing['ingredient_type']);
                ?>
                    <div class="ingredient-card">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <h5 class="mb-2"><i class="fas fa-leaf me-2"></i><?php echo htmlspecialchars($ing['ingredient_name']); ?></h5>
                                <span class="type-badge <?php echo $type_class; ?>"><?php echo $ing['ingredient_type']; ?></span>
                                <span class="badge bg-info ms-2"><i class="fas fa-calendar me-1"></i><?php echo $ing['season_availability']; ?></span>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted"><i class="fas fa-rupee-sign me-1"></i>Cost/Unit</small><br>
                                <strong class="fs-5">₹<?php echo number_format($ing['cost_per_unit'], 2); ?></strong>
                            </div>
                            <div class="col-md-2">
                                <small class="text-muted"><i class="fas fa-boxes me-1"></i>Stock</small><br>
                                <span class="stock-badge <?php echo $stock_class; ?>">
                                    <?php echo number_format($ing['stock_available']); ?> <?php echo $ing['unit_measure']; ?>
                                </span>
                            </div>
                            <div class="col-md-3 text-end">
                                <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" data-bs-target="#edit<?php echo $ing['ingredient_id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $ing['ingredient_id']; ?>" class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Delete this ingredient?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </div>
                        <?php if (!empty($ing['supplier_name'])): ?>
                            <div class="mt-2"><small class="text-muted"><i class="fas fa-truck me-1"></i>Supplier: <strong><?php echo htmlspecialchars($ing['supplier_name']); ?></strong></small></div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Edit Modal -->
                    <div class="modal fade" id="edit<?php echo $ing['ingredient_id']; ?>">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Ingredient</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="ingredient_id" value="<?php echo $ing['ingredient_id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Name</label>
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($ing['ingredient_name']); ?>" readonly>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Cost per Unit (₹)</label>
                                            <input type="number" name="cost_per_unit" class="form-control" step="0.01" value="<?php echo $ing['cost_per_unit']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Stock Available</label>
                                            <input type="number" name="stock_available" class="form-control" value="<?php echo $ing['stock_available']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Supplier</label>
                                            <input type="text" name="supplier_name" class="form-control" value="<?php echo htmlspecialchars($ing['supplier_name'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="update_ingredient" class="btn btn-success"><i class="fas fa-save me-2"></i>Update</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h5 class="text-muted">No ingredients found</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="addModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Ingredient</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label fw-bold">Name *</label>
                                <input type="text" name="ingredient_name" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Type *</label>
                                <select name="ingredient_type" class="form-select" required>
                                    <option value="">Select</option>
                                    <option value="Grain">Grain</option>
                                    <option value="Protein">Protein</option>
                                    <option value="Mineral">Mineral</option>
                                    <option value="Vitamin">Vitamin</option>
                                    <option value="Additive">Additive</option>
                                    <option value="Fat">Fat</option>
                                    <option value="Fiber">Fiber</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nutritional Value</label>
                            <textarea name="nutritional_value" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Unit</label>
                                <input type="text" name="unit_measure" class="form-control" value="kg">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Cost (₹) *</label>
                                <input type="number" name="cost_per_unit" class="form-control" step="0.01" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Stock *</label>
                                <input type="number" name="stock_available" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Supplier</label>
                                <input type="text" name="supplier_name" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Season</label>
                                <select name="season_availability" class="form-select">
                                    <option value="All Year">All Year</option>
                                    <option value="Summer">Summer</option>
                                    <option value="Monsoon">Monsoon</option>
                                    <option value="Post-Harvest">Post-Harvest</option>
                                    <option value="Winter">Winter</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_ingredient" class="btn btn-success"><i class="fas fa-plus me-2"></i>Add</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        setTimeout(() => document.querySelectorAll('.alert').forEach(a => new bootstrap.Alert(a).close()), 5000);
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>