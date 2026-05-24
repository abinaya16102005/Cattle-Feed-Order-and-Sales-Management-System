<?php
// FILE: feedms/products_report.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit();
}

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date   = isset($_GET['end_date'])   ? $_GET['end_date']   : date('Y-m-d');

// ── KPI: inventory stats ─────────────────────────────────────
$inv = $conn->query("
    SELECT
        COUNT(*)                                           AS total_products,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END)        AS out_of_stock,
        SUM(CASE WHEN stock > 0 AND stock < 10 THEN 1 ELSE 0 END) AS low_stock,
        SUM(stock)                                         AS total_units,
        COUNT(DISTINCT cat)                                AS total_categories
    FROM feedinventory
")->fetch_assoc();

// ── All products with sales data ─────────────────────────────
$stmt = $conn->prepare("
    SELECT f.fid, f.fname, f.cat, f.stock,
           COALESCE(SUM(oi.quantity),0)     AS total_sold,
           COALESCE(SUM(oi.total_price),0)  AS revenue,
           COUNT(DISTINCT oi.ord_id)        AS order_count
    FROM feedinventory f
    LEFT JOIN order_items oi ON f.fid = oi.fid
    LEFT JOIN orders o ON oi.ord_id = o.ord_id
       AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY f.fid
    ORDER BY revenue DESC
");
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Category performance ──────────────────────────────────────
$stmt2 = $conn->prepare("
    SELECT f.cat,
           COUNT(DISTINCT f.fid)           AS product_count,
           COALESCE(SUM(oi.quantity),0)    AS units_sold,
           COALESCE(SUM(oi.total_price),0) AS revenue
    FROM feedinventory f
    LEFT JOIN order_items oi ON f.fid = oi.fid
    LEFT JOIN orders o ON oi.ord_id = o.ord_id
       AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY f.cat
    ORDER BY revenue DESC
");
$stmt2->bind_param("ss", $start_date, $end_date);
$stmt2->execute();
$categories = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt2->close();

$top5      = array_slice($products, 0, 5);
$max_rev   = $top5[0]['revenue'] ?? 1;
$bar_colors= ['#39d353','#58a6ff','#f0a202','#f85149','#a371f7'];
$cat_colors= ['#39d353','#58a6ff','#f0a202','#f85149','#a371f7','#79c0ff'];

// Radial/donut for categories
$cat_rev_total = max(array_sum(array_column($categories,'revenue')), 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Products Report — SENGAM FEEDS Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Mulish:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0d1117;--surface:#161b22;--surface2:#1e2530;--border:#30363d;--accent:#39d353;--accent2:#58a6ff;--warn:#f0a202;--danger:#f85149;--text:#e6edf3;--muted:#8b949e;--card-radius:14px}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Mulish',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;overflow-x:hidden}
.shell{display:flex;min-height:100vh}
.sidebar{width:220px;flex-shrink:0;background:var(--surface);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:24px 0;position:fixed;height:100vh;z-index:100}
.sidebar-logo{padding:0 20px 24px;font-family:'Syne',sans-serif;font-size:18px;font-weight:800;color:var(--accent);border-bottom:1px solid var(--border);margin-bottom:16px}
.sidebar-logo span{color:var(--text)}
.nav-item{display:flex;align-items:center;gap:10px;padding:11px 20px;font-size:14px;font-weight:600;color:var(--muted);cursor:pointer;transition:all .18s;border-left:3px solid transparent;border-radius:0 8px 8px 0;margin:2px 8px 2px 0;text-decoration:none}
.nav-item:hover{color:var(--text);background:var(--surface2)}
.nav-item.active{color:var(--accent);border-left-color:var(--accent);background:rgba(57,211,83,.07)}
.main{margin-left:220px;flex:1;padding:32px 36px}
.topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:32px;gap:16px;flex-wrap:wrap}
.page-title{font-family:'Syne',sans-serif;font-size:26px;font-weight:800}
.page-title span{color:var(--accent)}
.topbar-right{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.pill{background:var(--surface2);border:1px solid var(--border);padding:6px 14px;border-radius:20px;font-size:12px;color:var(--muted)}
.filter-bar{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);padding:18px 22px;margin-bottom:28px;display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap}
.filter-bar label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);display:block;margin-bottom:6px}
.filter-bar input{background:var(--surface2);border:1px solid var(--border);color:var(--text);padding:8px 12px;border-radius:8px;font-family:'Mulish',sans-serif;font-size:13px}
.filter-bar input:focus{outline:none;border-color:var(--accent)}
.btn-filter{background:var(--accent);color:#0d1117;border:none;padding:9px 22px;border-radius:8px;font-weight:700;font-size:13px;cursor:pointer}
.btn-filter:hover{opacity:.85}
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
.kpi-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);padding:20px;position:relative;overflow:hidden;transition:border-color .2s,transform .18s}
.kpi-card:hover{border-color:#444c56;transform:translateY(-2px)}
.kpi-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;border-radius:var(--card-radius) var(--card-radius) 0 0}
.kpi-card.green::before{background:var(--accent)}.kpi-card.blue::before{background:var(--accent2)}.kpi-card.yellow::before{background:var(--warn)}.kpi-card.red::before{background:var(--danger)}
.kpi-label{font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:10px}
.kpi-val{font-family:'Syne',sans-serif;font-size:32px;font-weight:800;line-height:1}
.kpi-val.green{color:var(--accent)}.kpi-val.blue{color:var(--accent2)}.kpi-val.yellow{color:var(--warn)}.kpi-val.red{color:var(--danger)}
.kpi-sub{font-size:12px;color:var(--muted);margin-top:6px}
.kpi-icon{position:absolute;right:16px;top:16px;font-size:28px;opacity:.15}
.charts-row{display:grid;grid-template-columns:1fr 1fr 1.6fr;gap:16px;margin-bottom:28px}
.cc-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);padding:22px;overflow:hidden;transition:border-color .2s,transform .2s}
.cc-card:hover{border-color:#444c56;transform:translateY(-2px)}
.cc-label{font-size:10px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);margin-bottom:18px}
.radial-wrap{display:flex;align-items:center;gap:18px}
.radial-svg{width:130px;flex-shrink:0;transform:rotate(-90deg)}
.radial-legend{display:flex;flex-direction:column;gap:10px;flex:1}
.rl-item{display:flex;align-items:center;gap:8px}
.rl-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0}
.rl-name{font-size:11px;color:var(--muted)}
.rl-val{font-family:'Syne',sans-serif;font-size:16px;font-weight:800;line-height:1}
.hbar-wrap{display:flex;flex-direction:column;gap:13px}
.hbar-meta{display:flex;align-items:center;gap:8px;margin-bottom:6px}
.hbar-rank{font-family:'Syne',sans-serif;font-size:13px;font-weight:800;width:16px;flex-shrink:0}
.hbar-name{font-size:12px;font-weight:600;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hbar-amt{font-family:'Syne',sans-serif;font-size:12px;font-weight:800;white-space:nowrap}
.hbar-track{height:7px;background:var(--surface2);border-radius:10px;overflow:hidden}
.hbar-fill{height:100%;border-radius:10px;width:0%;transition:width 1.2s cubic-bezier(.4,0,.2,1)}
.spark-header{margin-bottom:12px}
.spark-total{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;color:var(--accent);line-height:1}
.spark-sub{font-size:11px;color:var(--muted);margin-top:4px}
.spark-footer{display:flex;gap:0;margin-top:14px;border-top:1px solid var(--border);padding-top:14px}
.sf-item{flex:1;text-align:center}
.sf-item:not(:last-child){border-right:1px solid var(--border)}
.sf-lbl{display:block;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:4px}
.sf-val{font-family:'Syne',sans-serif;font-size:13px;font-weight:800;color:var(--text)}
.tbl-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);overflow:hidden;margin-bottom:24px}
.tbl-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border)}
.tbl-title{font-family:'Syne',sans-serif;font-size:15px;font-weight:800}
.tbl-count{font-size:12px;color:var(--muted)}
table{width:100%;border-collapse:collapse}
thead tr{background:var(--surface2)}
th{padding:12px 16px;font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);text-align:left;white-space:nowrap}
td{padding:13px 16px;font-size:13px;border-bottom:1px solid rgba(48,54,61,.6)}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:rgba(255,255,255,.02)}
.cat-badge{display:inline-block;padding:3px 10px;border-radius:6px;font-size:11px;font-weight:700;background:rgba(88,166,255,.12);color:var(--accent2)}
.stock-ok{color:var(--accent);font-weight:700}
.stock-low{color:var(--warn);font-weight:700}
.stock-out{color:var(--danger);font-weight:700}
.rank-badge{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;font-size:11px;font-weight:800;font-family:'Syne',sans-serif}
.r1{background:rgba(255,215,0,.15);color:#FFD700}.r2{background:rgba(192,192,192,.15);color:#C0C0C0}.r3{background:rgba(205,127,50,.15);color:#CD7F32}.r-{background:var(--surface2);color:var(--muted)}
.search-box{background:var(--surface2);border:1px solid var(--border);color:var(--text);padding:7px 14px;border-radius:8px;font-family:'Mulish',sans-serif;font-size:13px;width:200px}
.search-box:focus{outline:none;border-color:var(--accent)}
</style>
</head>
<body>
<div class="shell">

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-logo">🌾 SENGAM <span>FEEDS</span></div>
  <a class="nav-item" href="admin_dashboard.php"><span>🏠</span> Dashboard</a>
  <a class="nav-item" href="customers_report.php"><span>👥</span> Customers</a>
  <a class="nav-item active" href="products_report.php"><span>📦</span> Products</a>
  <a class="nav-item" href="payments_report.php"><span>💳</span> Payments</a>
  <a class="nav-item" href="manage_orders.php"><span>📋</span> Orders</a>
  <a class="nav-item" href="reports.php"><span>📊</span> Overview</a>
</aside>

<!-- MAIN -->
<main class="main">

  <div class="topbar">
    <div class="page-title">Products <span>Report</span></div>
    <div class="topbar-right">
      <span class="pill">📅 <?= date('d M Y', strtotime($start_date)) ?> → <?= date('d M Y', strtotime($end_date)) ?></span>
      <span class="pill">👤 <?= $_SESSION['username'] ?? 'Admin' ?></span>
    </div>
  </div>

  <!-- FILTER -->
  <form method="GET" class="filter-bar">
    <div><label>Start Date</label><input type="date" name="start_date" value="<?=$start_date?>"></div>
    <div><label>End Date</label><input type="date" name="end_date" value="<?=$end_date?>"></div>
    <button type="submit" class="btn-filter">🔍 Apply Filter</button>
  </form>

  <!-- KPI -->
  <div class="kpi-grid">
    <div class="kpi-card green">
      <div class="kpi-icon">📦</div>
      <div class="kpi-label">Total Products</div>
      <div class="kpi-val green"><?=$inv['total_products']?></div>
      <div class="kpi-sub"><?=$inv['total_categories']?> categories</div>
    </div>
    <div class="kpi-card blue">
      <div class="kpi-icon">📊</div>
      <div class="kpi-label">Total Stock Units</div>
      <div class="kpi-val blue"><?=number_format($inv['total_units'])?></div>
      <div class="kpi-sub">Across all products</div>
    </div>
    <div class="kpi-card yellow">
      <div class="kpi-icon">⚠️</div>
      <div class="kpi-label">Low Stock (&lt;10)</div>
      <div class="kpi-val yellow"><?=$inv['low_stock']?></div>
      <div class="kpi-sub">Need restocking soon</div>
    </div>
    <div class="kpi-card red">
      <div class="kpi-icon">🚫</div>
      <div class="kpi-label">Out of Stock</div>
      <div class="kpi-val red"><?=$inv['out_of_stock']?></div>
      <div class="kpi-sub">Requires immediate action</div>
    </div>
  </div>

  <!-- CHARTS -->
  <div class="charts-row">

    <!-- Category Revenue Donut -->
    <div class="cc-card">
      <div class="cc-label">🏷️ Revenue by Category</div>
      <div class="radial-wrap">
        <?php
          $cx=65;$cy=65;$r=52;$circ=2*M_PI*$r;$offset=0;
          foreach ($categories as $i => $cat):
            $pct = $cat['revenue'] / $cat_rev_total;
            $dash = $pct * $circ;
        ?>
        <svg class="radial-svg" viewBox="0 0 130 130" style="position:absolute;opacity:0"><!-- placeholder --></svg>
        <?php endforeach; ?>

        <!-- Rebuild properly -->
        <?php $offset=0; ?>
        <svg class="radial-svg" viewBox="0 0 130 130">
          <circle cx="<?=$cx?>" cy="<?=$cy?>" r="<?=$r?>" fill="none" stroke="#1e2530" stroke-width="18"/>
          <?php foreach ($categories as $i => $cat):
            $pct  = $cat['revenue'] / $cat_rev_total;
            $dash = $pct * $circ;
          ?>
          <circle cx="<?=$cx?>" cy="<?=$cy?>" r="<?=$r?>" fill="none"
            stroke="<?=$cat_colors[$i % count($cat_colors)]?>" stroke-width="18"
            stroke-dasharray="<?=$dash?> <?=$circ?>"
            stroke-dashoffset="-<?=$offset?>"/>
          <?php $offset+=$dash; endforeach; ?>
        </svg>
        <div class="radial-legend">
          <?php foreach ($categories as $i => $cat): ?>
          <div class="rl-item">
            <div class="rl-dot" style="background:<?=$cat_colors[$i % count($cat_colors)]?>"></div>
            <div class="rl-text">
              <span class="rl-name"><?=htmlspecialchars($cat['cat'])?></span>
              <span class="rl-val" style="color:<?=$cat_colors[$i % count($cat_colors)]?>">₹<?=number_format($cat['revenue'],0)?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Top 5 Products HBar -->
    <div class="cc-card">
      <div class="cc-label">🏆 Top 5 Products</div>
      <div class="hbar-wrap">
        <?php foreach ($top5 as $i => $p): ?>
        <div class="hbar-row">
          <div class="hbar-meta">
            <span class="hbar-rank" style="color:<?=$bar_colors[$i]?>"><?=$i+1?></span>
            <span class="hbar-name"><?=htmlspecialchars($p['fname'])?></span>
            <span class="hbar-amt" style="color:<?=$bar_colors[$i]?>">₹<?=number_format($p['revenue'],0)?></span>
          </div>
          <div class="hbar-track">
            <div class="hbar-fill" style="background:<?=$bar_colors[$i]?>"
                 data-w="<?=round(($p['revenue']/max($max_rev,1))*100)?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Inventory Summary -->
    <div class="cc-card">
      <div class="cc-label">📊 Inventory &amp; Sales Summary</div>
      <div class="spark-header">
        <div class="spark-total">₹<?=number_format(array_sum(array_column($products,'revenue')),0)?></div>
        <div class="spark-sub">Total product revenue in selected period</div>
      </div>
      <?php
        $total_units_sold = array_sum(array_column($products,'total_sold'));
        $total_orders_prod = array_sum(array_column($products,'order_count'));
        $active_products = count(array_filter($products, fn($p) => $p['revenue'] > 0));
      ?>
      <div class="spark-footer">
        <div class="sf-item">
          <span class="sf-lbl">Units Sold</span>
          <span class="sf-val" style="color:var(--accent)"><?=number_format($total_units_sold)?></span>
        </div>
        <div class="sf-item">
          <span class="sf-lbl">Orders</span>
          <span class="sf-val" style="color:var(--accent2)"><?=number_format($total_orders_prod)?></span>
        </div>
        <div class="sf-item">
          <span class="sf-lbl">Active</span>
          <span class="sf-val" style="color:var(--warn)"><?=$active_products?></span>
        </div>
        <div class="sf-item">
          <span class="sf-lbl">Out of Stock</span>
          <span class="sf-val" style="color:var(--danger)"><?=$inv['out_of_stock']?></span>
        </div>
      </div>
    </div>

  </div>

  <!-- PRODUCTS TABLE -->
  <div class="tbl-card">
    <div class="tbl-head">
      <div>
        <div class="tbl-title">📦 All Products — Feed Inventory</div>
        <div class="tbl-count"><?=count($products)?> products</div>
      </div>
      <input class="search-box" type="text" id="prodSearch" placeholder="🔍 Search product...">
    </div>
    <div style="overflow-x:auto">
    <table id="prodTable">
      <thead>
        <tr>
          <th>Rank</th>
          <th>Product Name</th>
          <th>Category</th>
          <th>Stock</th>
          <th>Units Sold</th>
          <th>Orders</th>
          <th>Revenue (₹)</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($products as $i => $p):
        $rank = $i + 1;
        $rc   = $rank===1?'r1':($rank===2?'r2':($rank===3?'r3':'r-'));
        $stk  = (int)$p['stock'];
        $sc   = $stk===0 ? 'stock-out' : ($stk < 10 ? 'stock-low' : 'stock-ok');
        $stk_label = $stk===0 ? '🚫 Out' : ($stk < 10 ? '⚠️ '.$stk : '✅ '.$stk);
      ?>
        <tr>
          <td><span class="rank-badge <?=$rc?>"><?=$rank?></span></td>
          <td><strong><?=htmlspecialchars($p['fname'])?></strong></td>
          <td><span class="cat-badge"><?=htmlspecialchars($p['cat'])?></span></td>
          <td><span class="<?=$sc?>"><?=$stk_label?></span></td>
          <td><strong style="color:var(--accent2)"><?=number_format($p['total_sold'])?></strong> units</td>
          <td style="color:var(--muted)"><?=number_format($p['order_count'])?></td>
          <td><strong style="color:var(--accent)">₹<?=number_format($p['revenue'],2)?></strong></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

</main>
</div>

<script>
document.querySelectorAll('.hbar-fill').forEach(el => {
    setTimeout(() => el.style.width = el.dataset.w, 100);
});
document.getElementById('prodSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#prodTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
<?php $conn->close(); ?>