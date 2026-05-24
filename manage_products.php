<?php
// FILE: feedms/manage_products.php - VERSION WITH SOFT DELETE
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Check if status column exists, if not add it
$check_column = $conn->query("SHOW COLUMNS FROM feedinventory LIKE 'status'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE feedinventory ADD COLUMN status ENUM('Active', 'Inactive', 'Discontinued') DEFAULT 'Active' AFTER stock");
}

// HANDLE PRODUCT ADDITION
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_product'])) {
    $fname = trim($_POST['fname']);
    $main_category = trim($_POST['main_category']);
    $sub_category = trim($_POST['sub_category']);
    $des = trim($_POST['des']);
    $uprice = floatval($_POST['uprice']);
    $stock = intval($_POST['stock']);
    $cat = $main_category . " - " . $sub_category;
    
    if (empty($fname) || empty($main_category) || empty($sub_category) || $uprice <= 0) {
        $_SESSION['error_msg'] = "Please fill all required fields.";
    } else {
        $image_name = null;
        if (!empty($_FILES['product_image']['name'])) {
            $upload_dir = "uploads/products/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $ext = pathinfo($_FILES["product_image"]["name"], PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $image_name = time() . "_" . uniqid() . "." . $ext;
                move_uploaded_file($_FILES["product_image"]["tmp_name"], $upload_dir . $image_name);
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO feedinventory (fname, cat, des, uprice, stock, status, product_image) VALUES (?, ?, ?, ?, ?, 'Active', ?)");
        $stmt->bind_param("sssdis", $fname, $cat, $des, $uprice, $stock, $image_name);
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "✓ Product <strong>$fname</strong> added successfully!";
        }
        $stmt->close();
    }
    header("Location: manage_products.php");
    exit();
}

// HANDLE DELETION OR DEACTIVATION
if (isset($_GET['delete'])) {
    $fid = intval($_GET['delete']);
    
    // Check all tables that might reference this product
    $order_count = 0;
    
    // Check salesorders table
    $check_sales = $conn->query("SELECT COUNT(*) as c FROM salesorders WHERE fid = $fid");
    if ($check_sales) {
        $order_count += $check_sales->fetch_assoc()['c'];
    }
    
    // Check if order_items table exists
    $check_table = $conn->query("SHOW TABLES LIKE 'order_items'");
    if ($check_table && $check_table->num_rows > 0) {
        $check_items = $conn->query("SELECT COUNT(*) as c FROM order_items WHERE fid = $fid");
        if ($check_items) {
            $order_count += $check_items->fetch_assoc()['c'];
        }
    }
    
    if ($order_count > 0) {
        // Product has orders - offer to deactivate instead
        $_SESSION['error_msg'] = "❌ Cannot delete this product! It has <strong>$order_count</strong> associated order(s). <a href='?deactivate=$fid' class='alert-link fw-bold'>Click here to deactivate instead</a>.";
    } else {
        // No orders - safe to delete
        $prod_query = $conn->query("SELECT fname, product_image FROM feedinventory WHERE fid = $fid");
        
        if ($prod_query && $prod_query->num_rows > 0) {
            $prod = $prod_query->fetch_assoc();
            
            if ($conn->query("DELETE FROM feedinventory WHERE fid = $fid")) {
                if ($prod['product_image'] && file_exists("uploads/products/".$prod['product_image'])) {
                    unlink("uploads/products/".$prod['product_image']);
                }
                $_SESSION['success_msg'] = "✓ Product <strong>".htmlspecialchars($prod['fname'])."</strong> deleted permanently!";
            } else {
                $_SESSION['error_msg'] = "❌ Error deleting product: " . $conn->error;
            }
        } else {
            $_SESSION['error_msg'] = "❌ Product not found!";
        }
    }
    
    header("Location: manage_products.php");
    exit();
}

// HANDLE DEACTIVATION
if (isset($_GET['deactivate'])) {
    $fid = intval($_GET['deactivate']);
    $prod = $conn->query("SELECT fname FROM feedinventory WHERE fid = $fid")->fetch_assoc();
    
    if ($conn->query("UPDATE feedinventory SET status = 'Inactive' WHERE fid = $fid")) {
        $_SESSION['success_msg'] = "✓ Product <strong>".htmlspecialchars($prod['fname'])."</strong> has been deactivated! It won't appear in customer listings.";
    } else {
        $_SESSION['error_msg'] = "❌ Error deactivating product: " . $conn->error;
    }
    
    header("Location: manage_products.php");
    exit();
}

// HANDLE REACTIVATION
if (isset($_GET['reactivate'])) {
    $fid = intval($_GET['reactivate']);
    $prod = $conn->query("SELECT fname FROM feedinventory WHERE fid = $fid")->fetch_assoc();
    
    if ($conn->query("UPDATE feedinventory SET status = 'Active' WHERE fid = $fid")) {
        $_SESSION['success_msg'] = "✓ Product <strong>".htmlspecialchars($prod['fname'])."</strong> has been reactivated!";
    } else {
        $_SESSION['error_msg'] = "❌ Error reactivating product: " . $conn->error;
    }
    
    header("Location: manage_products.php");
    exit();
}

// HANDLE STOCK UPDATE
if (isset($_POST['update_stock'])) {
    $fid = intval($_POST['fid']);
    $new_stock = intval($_POST['new_stock']);
    
    if ($new_stock < 0 || $new_stock > 99999) {
        $_SESSION['error_msg'] = "❌ Invalid stock quantity. Must be between 0 and 99,999.";
    } else {
        $prod = $conn->query("SELECT fname, stock FROM feedinventory WHERE fid = $fid")->fetch_assoc();
        if ($conn->query("UPDATE feedinventory SET stock = $new_stock WHERE fid = $fid")) {
            $diff = $new_stock - $prod['stock'];
            $sign = $diff > 0 ? '+' : '';
            $_SESSION['success_msg'] = "✓ Stock updated for <strong>".htmlspecialchars($prod['fname'])."</strong>! Change: $sign$diff units. New Stock: <strong>$new_stock</strong>";
        } else {
            $_SESSION['error_msg'] = "❌ Error updating stock: " . $conn->error;
        }
    }
    header("Location: manage_products.php");
    exit();
}

// FETCH PRODUCTS
$where = [];
if (!empty($_GET['search'])) {
    $s = $conn->real_escape_string($_GET['search']);
    $where[] = "(fname LIKE '%$s%' OR cat LIKE '%$s%')";
}
if (!empty($_GET['filter'])) {
    $f = $conn->real_escape_string($_GET['filter']);
    $where[] = "cat LIKE '%$f%'";
}
// Filter by status
$status_filter = $_GET['status'] ?? 'Active';
if ($status_filter != 'All') {
    $where[] = "status = '$status_filter'";
}

$where_sql = $where ? "WHERE ".implode(" AND ", $where) : "";
$products = $conn->query("SELECT * FROM feedinventory $where_sql ORDER BY fid DESC");

$stats = [
    'total' => $conn->query("SELECT COUNT(*) as c FROM feedinventory WHERE status = 'Active'")->fetch_assoc()['c'],
    'inactive' => $conn->query("SELECT COUNT(*) as c FROM feedinventory WHERE status = 'Inactive'")->fetch_assoc()['c'],
    'cattle' => $conn->query("SELECT COUNT(*) as c FROM feedinventory WHERE cat LIKE '%Cattle%' AND status = 'Active'")->fetch_assoc()['c'],
    'poultry' => $conn->query("SELECT COUNT(*) as c FROM feedinventory WHERE cat LIKE '%Poultry%' AND status = 'Active'")->fetch_assoc()['c'],
    'low' => $conn->query("SELECT COUNT(*) as c FROM feedinventory WHERE stock < 10 AND status = 'Active'")->fetch_assoc()['c']
];
?>
<!DOCTYPE html>
<html>
<head>
<title>Manage Products - SENGAM FEEDS</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<style>
:root{--primary-green:#155724;--primary-light:#27ae60}
body{background:linear-gradient(135deg,#f5f7fa,#e8eef3);font-family:Inter,sans-serif}
.header{background:linear-gradient(135deg,var(--primary-green),#0c3e1b);color:#fff;padding:25px 0;box-shadow:0 10px 30px rgba(0,0,0,.3)}
.stats-card{background:#fff;border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,.08);transition:.3s;position:relative;overflow:hidden}
.stats-card::before{content:'';position:absolute;top:0;left:0;width:100%;height:4px;background:linear-gradient(90deg,var(--primary-green),var(--primary-light))}
.stats-card:hover{transform:translateY(-8px);box-shadow:0 12px 30px rgba(0,0,0,.15)}
.card-custom{background:#fff;border-radius:20px;box-shadow:0 4px 20px rgba(0,0,0,.08)}
.form-header{background:linear-gradient(135deg,var(--primary-green),var(--primary-light));color:#fff;padding:1.5rem}
.product-img{width:80px;height:80px;object-fit:cover;border-radius:12px;border:3px solid #e9ecef;cursor:pointer;transition:.3s}
.product-img:hover{transform:scale(1.1);border-color:var(--primary-green)}
.no-img{width:80px;height:80px;border-radius:12px;border:3px dashed #dee2e6;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#f8f9fa,#e9ecef)}
.table thead{background:linear-gradient(135deg,var(--primary-green),var(--primary-light));color:#fff}
.badge-cattle{background:linear-gradient(135deg,#fff3cd,#ffe69c);color:#856404;padding:.5rem 1rem;border-radius:20px;font-weight:600}
.badge-poultry{background:linear-gradient(135deg,#cfe2ff,#9ec5fe);color:#084298;padding:.5rem 1rem;border-radius:20px;font-weight:600}
.upload-area{border:3px dashed #dee2e6;border-radius:12px;padding:1.5rem;text-align:center;cursor:pointer;background:#f8f9fa;transition:.3s}
.upload-area:hover{border-color:var(--primary-green);background:rgba(21,87,36,.05)}
.preview-img{max-width:200px;margin-top:10px;border-radius:12px;display:none;border:3px solid var(--primary-green)}
.inactive-row{opacity:0.6;background:#f8f9fa}
</style>
</head>
<body>

<div class="header">
<div class="container">
<div class="d-flex justify-content-between align-items-center">
<div>
<h2 class="mb-1"><i class="fas fa-boxes me-2"></i>Product Management</h2>
<small>Admin: <strong><?= htmlspecialchars($admin_name) ?></strong></small>
</div>
<div>
<a href="admin_home.php" class="btn btn-light me-2"><i class="fas fa-arrow-left me-2"></i>Dashboard</a>
<a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
</div>
</div>
</div>
</div>

<div class="container my-4">

<?php
if (isset($_SESSION['success_msg'])) {
    echo '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>'.$_SESSION['success_msg'].'<button class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['success_msg']);
}
if (isset($_SESSION['error_msg'])) {
    echo '<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i>'.$_SESSION['error_msg'].'<button class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['error_msg']);
}
?>

<div class="row mb-4">
<div class="col-md-2 mb-3">
<div class="stats-card"><div class="card-body">
<h6 class="text-muted text-uppercase" style="font-size:.75rem">Active</h6>
<h2 class="fw-bold text-success"><?= $stats['total'] ?></h2>
</div></div>
</div>
<div class="col-md-2 mb-3">
<div class="stats-card"><div class="card-body">
<h6 class="text-muted text-uppercase" style="font-size:.75rem">Inactive</h6>
<h2 class="fw-bold text-secondary"><?= $stats['inactive'] ?></h2>
</div></div>
</div>
<div class="col-md-3 mb-3">
<div class="stats-card"><div class="card-body">
<h6 class="text-muted text-uppercase" style="font-size:.75rem">Cattle</h6>
<h2 class="fw-bold" style="color:#856404"><?= $stats['cattle'] ?></h2>
</div></div>
</div>
<div class="col-md-3 mb-3">
<div class="stats-card"><div class="card-body">
<h6 class="text-muted text-uppercase" style="font-size:.75rem">Poultry</h6>
<h2 class="fw-bold" style="color:#084298"><?= $stats['poultry'] ?></h2>
</div></div>
</div>
<div class="col-md-2 mb-3">
<div class="stats-card"><div class="card-body">
<h6 class="text-muted text-uppercase" style="font-size:.75rem">Low Stock</h6>
<h2 class="fw-bold text-warning"><?= $stats['low'] ?></h2>
</div></div>
</div>
</div>

<div class="row">
<div class="col-lg-4 mb-4">
<div class="card-custom">
<div class="form-header"><h4 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Add Product</h4></div>
<div class="p-4">
<form method="POST" enctype="multipart/form-data">
<div class="mb-3">
<label class="form-label fw-bold">Product Name *</label>
<input type="text" name="fname" class="form-control" required>
</div>
<div class="mb-3">
<label class="form-label fw-bold">Main Category *</label>
<select name="main_category" id="mainCat" class="form-select" required onchange="updateSub()">
<option value="">Select</option>
<option value="Cattle">Cattle Feed</option>
<option value="Poultry">Poultry Feed</option>
</select>
</div>
<div class="mb-3">
<label class="form-label fw-bold">Sub Category *</label>
<select name="sub_category" id="subCat" class="form-select" required>
<option value="">Select Main First</option>
</select>
</div>
<div class="mb-3">
<label class="form-label fw-bold">Price (₹) *</label>
<input type="number" name="uprice" class="form-control" step=".01" min="0" required>
</div>
<div class="mb-3">
<label class="form-label fw-bold">Stock *</label>
<input type="number" name="stock" class="form-control" min="0" required>
</div>
<div class="mb-3">
<label class="form-label fw-bold">Description</label>
<textarea name="des" class="form-control" rows="3"></textarea>
</div>
<div class="mb-3">
<label class="form-label fw-bold">Image</label>
<div class="upload-area" onclick="document.getElementById('img').click()">
<i class="fas fa-cloud-upload-alt fa-3x text-muted mb-2"></i>
<p class="mb-0"><strong>Click to upload</strong></p>
<small class="text-muted">JPG, PNG (Max 5MB)</small>
</div>
<input type="file" name="product_image" id="img" class="d-none" accept="image/*">
<img id="prev" class="preview-img">
</div>
<button type="submit" name="add_product" class="btn btn-success w-100 py-2">
<i class="fas fa-save me-2"></i>Add Product
</button>
</form>
</div>
</div>
</div>

<div class="col-lg-8">
<div class="card-custom">
<div class="p-3 bg-light border-bottom">
<div class="row align-items-center mb-2">
<div class="col-md-6"><h4 class="mb-0"><i class="fas fa-box me-2"></i>Inventory</h4></div>
<div class="col-md-6">
<form method="GET" class="input-group">
<input type="text" name="search" class="form-control" placeholder="Search..." value="<?= $_GET['search'] ?? '' ?>">
<button class="btn btn-success"><i class="fas fa-search"></i></button>
<?php if(!empty($_GET['search']) || !empty($_GET['filter'])): ?>
<a href="manage_products.php" class="btn btn-outline-secondary"><i class="fas fa-times"></i></a>
<?php endif; ?>
</form>
</div>
</div>
<div class="d-flex gap-2 mb-2">
<a href="?status=Active" class="btn btn-sm <?= $status_filter=='Active' ? 'btn-success' : 'btn-outline-success' ?>">Active</a>
<a href="?status=Inactive" class="btn btn-sm <?= $status_filter=='Inactive' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Inactive</a>
<a href="?status=All" class="btn btn-sm <?= $status_filter=='All' ? 'btn-info' : 'btn-outline-info' ?>">All</a>
</div>
<div class="d-flex gap-2">
<a href="?filter=Cattle&status=<?= $status_filter ?>" class="btn btn-sm <?= ($_GET['filter']??'')=='Cattle' ? 'btn-warning' : 'btn-outline-warning' ?>">Cattle</a>
<a href="?filter=Poultry&status=<?= $status_filter ?>" class="btn btn-sm <?= ($_GET['filter']??'')=='Poultry' ? 'btn-primary' : 'btn-outline-primary' ?>">Poultry</a>
</div>
</div>

<div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr>
<th style="width:100px">Image</th>
<th>Product</th>
<th>Category</th>
<th>Price</th>
<th>Stock</th>
<th>Status</th>
<th style="width:180px" class="text-center">Actions</th>
</tr></thead>
<tbody>
<?php while($p = $products->fetch_assoc()): 
$stock_class = $p['stock']==0 ? 'danger' : ($p['stock']<10 ? 'warning' : 'success');
$is_cattle = stripos($p['cat'],'Cattle')!==false;
$is_poultry = stripos($p['cat'],'Poultry')!==false;
$is_inactive = ($p['status'] ?? 'Active') == 'Inactive';
?>
<tr class="<?= $is_inactive ? 'inactive-row' : '' ?>">
<td>
<?php if($p['product_image'] && file_exists("uploads/products/".$p['product_image'])): ?>
<img src="uploads/products/<?= $p['product_image'] ?>" class="product-img" onclick="showImg('uploads/products/<?= $p['product_image'] ?>')">
<?php else: ?>
<div class="no-img"><i class="fas fa-image fa-2x text-muted"></i></div>
<?php endif; ?>
</td>
<td><strong><?= htmlspecialchars($p['fname']) ?></strong>
<?php if($p['des']): ?><br><small class="text-muted"><?= substr($p['des'],0,50) ?>...</small><?php endif; ?>
</td>
<td><span class="<?= $is_cattle?'badge-cattle':($is_poultry?'badge-poultry':'badge bg-secondary') ?>"><?= htmlspecialchars($p['cat']) ?></span></td>
<td class="fw-bold text-success">₹<?= number_format($p['uprice'],2) ?></td>
<td><span class="badge bg-<?= $stock_class ?>"><?= $p['stock'] ?></span></td>
<td>
<?php if($is_inactive): ?>
<span class="badge bg-secondary">Inactive</span>
<?php else: ?>
<span class="badge bg-success">Active</span>
<?php endif; ?>
</td>
<td class="text-center">
<button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#m<?= $p['fid'] ?>" title="Update Stock"><i class="fas fa-edit"></i></button>
<?php if($is_inactive): ?>
<a href="?reactivate=<?= $p['fid'] ?>" class="btn btn-sm btn-success" title="Reactivate"><i class="fas fa-check-circle"></i></a>
<?php else: ?>
<a href="?deactivate=<?= $p['fid'] ?>" class="btn btn-sm btn-secondary" title="Deactivate" onclick="return confirm('Deactivate this product?')"><i class="fas fa-ban"></i></a>
<?php endif; ?>
<a href="?delete=<?= $p['fid'] ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('⚠️ Permanently delete this product?\n\nProduct: <?= htmlspecialchars($p['fname']) ?>\n\nThis cannot be undone!')"><i class="fas fa-trash"></i></a>

<div class="modal fade" id="m<?= $p['fid'] ?>">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header bg-success text-white">
<h5><i class="fas fa-edit me-2"></i>Update Stock - #<?= $p['fid'] ?></h5>
<button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST">
<div class="modal-body">
<input type="hidden" name="fid" value="<?= $p['fid'] ?>">
<p><strong><?= htmlspecialchars($p['fname']) ?></strong></p>
<div class="alert alert-info"><strong>Current:</strong> <?= $p['stock'] ?> units</div>
<label class="form-label fw-bold">New Stock: *</label>
<input type="number" name="new_stock" id="ns<?= $p['fid'] ?>" class="form-control form-control-lg" value="<?= $p['stock'] ?>" min="0" max="99999" required autofocus>
<div class="form-check mt-3">
<input type="checkbox" class="form-check-input" id="c<?= $p['fid'] ?>" required>
<label class="form-check-label" for="c<?= $p['fid'] ?>">Confirm update</label>
</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="submit" name="update_stock" class="btn btn-success"><i class="fas fa-save me-2"></i>Update</button>
</div>
</form>
</div>
</div>
</div>

</td>
</tr>
<?php endwhile; ?>
<?php if($products->num_rows==0): ?>
<tr><td colspan="7" class="text-center py-5">
<i class="fas fa-inbox fa-4x text-muted mb-3 d-block"></i>
<h5 class="text-muted">No products found</h5>
</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>

</div>
</div>

<div class="modal fade" id="imgModal">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header">
<h5><i class="fas fa-image me-2"></i>Product Image</h5>
<button class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body text-center">
<img id="modalImg" src="" style="max-width:100%;border-radius:12px">
</div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const subs={Cattle:['Dairy Feed','Beef Feed','Calf Starter','Concentrate','Mineral Mix','Pellets','Growth Feed','Lactating Feed','Dry Feed'],Poultry:['Layer Feed','Broiler Starter','Broiler Grower','Broiler Finisher','Chick Feed','Concentrate','Mineral Mix','Egg Pellets','Mash Feed']};
function updateSub(){const m=document.getElementById('mainCat').value,s=document.getElementById('subCat');s.innerHTML='<option value="">Select</option>';if(m&&subs[m])subs[m].forEach(x=>{const o=document.createElement('option');o.value=x;o.textContent=x;s.appendChild(o)})}
document.getElementById('img').addEventListener('change',function(e){const p=document.getElementById('prev'),f=e.target.files[0];if(f){if(f.size>5*1024*1024){alert('Max 5MB');this.value='';p.style.display='none';return}const r=new FileReader();r.onload=e=>{p.src=e.target.result;p.style.display='block'};r.readAsDataURL(f)}else p.style.display='none'});
function showImg(src){document.getElementById('modalImg').src=src;new bootstrap.Modal(document.getElementById('imgModal')).show()}
document.querySelectorAll('[id^="m"]').forEach(m=>m.addEventListener('shown.bs.modal',function(){const fid=this.id.replace('m',''),i=document.getElementById('ns'+fid);if(i){i.focus();i.select()}}));
document.querySelectorAll('[id^="m"]').forEach(m=>m.addEventListener('hidden.bs.modal',function(){const fid=this.id.replace('m',''),c=document.getElementById('c'+fid);if(c)c.checked=false}));
setTimeout(()=>document.querySelectorAll('.alert').forEach(a=>new bootstrap.Alert(a).close()),8000);
</script>
</body>
</html>
<?php $conn->close(); ?>