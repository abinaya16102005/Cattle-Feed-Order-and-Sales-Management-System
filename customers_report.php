<?php
// FILE: feedms/customers_report.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit();
}

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date   = isset($_GET['end_date'])   ? $_GET['end_date']   : date('Y-m-d');

// ── KPI: overall customer stats ──────────────────────────────
$kpi = $conn->query("
    SELECT
        COUNT(*)                                                      AS total_customers,
        SUM(CASE WHEN o.ord_id IS NOT NULL THEN 1 ELSE 0 END)        AS active_customers
    FROM customers c
    LEFT JOIN (SELECT DISTINCT cus_id, ord_id FROM orders) o ON c.cus_id = o.cus_id
")->fetch_assoc();

$rev_row = $conn->query("
    SELECT AVG(total_spent) avg_spend, MAX(total_spent) top_spend
    FROM (
        SELECT cus_id, SUM(total_amount) total_spent
        FROM orders WHERE order_status='Delivered'
        GROUP BY cus_id
    ) t
")->fetch_assoc();

// FIX: customers table uses 'rdate' not 'created_at'
$new_this_month = $conn->query("
    SELECT COUNT(*) n FROM customers
    WHERE MONTH(rdate)=MONTH(CURDATE()) AND YEAR(rdate)=YEAR(CURDATE())
")->fetch_assoc()['n'] ?? 0;

// ── All customers table ──────────────────────────────────────
$stmt = $conn->prepare("
    SELECT c.cus_id, c.cname, c.ph, c.email,
           COUNT(o.ord_id)                 AS order_count,
           COALESCE(SUM(o.total_amount),0) AS total_spent,
           MAX(o.created_at)               AS last_order,
           SUM(CASE WHEN o.order_status='Delivered' THEN o.total_amount ELSE 0 END) AS delivered_amt,
           SUM(CASE WHEN o.order_status='Cancelled' THEN 1 ELSE 0 END)              AS cancelled_count
    FROM customers c
    LEFT JOIN orders o ON c.cus_id = o.cus_id
       AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY c.cus_id
    ORDER BY total_spent DESC
");
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Spend-tier distribution ───────────────────────────────────
$tiers = ['High (₹10k+)'=>0, 'Mid (₹5-10k)'=>0, 'Low (<₹5k)'=>0, 'No Orders'=>0];
foreach ($customers as $c) {
    if ($c['total_spent'] >= 10000)    $tiers['High (₹10k+)']++;
    elseif ($c['total_spent'] >= 5000) $tiers['Mid (₹5-10k)']++;
    elseif ($c['total_spent'] > 0)     $tiers['Low (<₹5k)']++;
    else                                $tiers['No Orders']++;
}
$top5     = array_slice($customers, 0, 5);
$max_spent = $top5[0]['total_spent'] ?? 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customers Report — SENGAM FEEDS Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Mulish:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#0d1117;--surface:#161b22;--surface2:#1e2530;--border:#30363d;
  --accent:#39d353;--accent2:#58a6ff;--warn:#f0a202;--danger:#f85149;
  --text:#e6edf3;--muted:#8b949e;--card-radius:14px
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Mulish',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;overflow-x:hidden}
.shell{display:flex;min-height:100vh}

/* ── SIDEBAR ── */
.sidebar{width:220px;flex-shrink:0;background:var(--surface);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:24px 0;position:fixed;height:100vh;z-index:100}
.sidebar-logo{padding:0 20px 24px;font-family:'Syne',sans-serif;font-size:18px;font-weight:800;color:var(--accent);border-bottom:1px solid var(--border);margin-bottom:16px}
.sidebar-logo span{color:var(--text)}
.nav-item{display:flex;align-items:center;gap:10px;padding:11px 20px;font-size:14px;font-weight:600;color:var(--muted);cursor:pointer;transition:all .18s;border-left:3px solid transparent;border-radius:0 8px 8px 0;margin:2px 8px 2px 0;text-decoration:none}
.nav-item:hover{color:var(--text);background:var(--surface2)}
.nav-item.active{color:var(--accent);border-left-color:var(--accent);background:rgba(57,211,83,.07)}
.nav-icon{font-size:16px}

/* ── MAIN ── */
.main{margin-left:220px;flex:1;padding:32px 36px}
.topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:32px;gap:16px;flex-wrap:wrap}
.page-title{font-family:'Syne',sans-serif;font-size:26px;font-weight:800}
.page-title span{color:var(--accent)}
.topbar-right{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.pill{background:var(--surface2);border:1px solid var(--border);padding:6px 14px;border-radius:20px;font-size:12px;color:var(--muted)}

/* ── FILTER ── */
.filter-bar{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);padding:18px 22px;margin-bottom:28px;display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap}
.filter-bar label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);display:block;margin-bottom:6px}
.filter-bar input{background:var(--surface2);border:1px solid var(--border);color:var(--text);padding:8px 12px;border-radius:8px;font-family:'Mulish',sans-serif;font-size:13px}
.filter-bar input:focus{outline:none;border-color:var(--accent)}
.btn-filter{background:var(--accent);color:#0d1117;border:none;padding:9px 22px;border-radius:8px;font-weight:700;font-size:13px;cursor:pointer;transition:opacity .2s}
.btn-filter:hover{opacity:.85}

/* ── KPI GRID ── */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
.kpi-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);padding:20px;position:relative;overflow:hidden;transition:border-color .2s,transform .18s}
.kpi-card:hover{border-color:#444c56;transform:translateY(-2px)}
.kpi-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;border-radius:var(--card-radius) var(--card-radius) 0 0}
.kpi-card.green::before{background:var(--accent)}
.kpi-card.blue::before{background:var(--accent2)}
.kpi-card.yellow::before{background:var(--warn)}
.kpi-card.red::before{background:var(--danger)}
.kpi-label{font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:10px}
.kpi-val{font-family:'Syne',sans-serif;font-size:32px;font-weight:800;line-height:1}
.kpi-val.green{color:var(--accent)}.kpi-val.blue{color:var(--accent2)}.kpi-val.yellow{color:var(--warn)}.kpi-val.red{color:var(--danger)}
.kpi-sub{font-size:12px;color:var(--muted);margin-top:6px}
.kpi-icon{position:absolute;right:16px;top:16px;font-size:28px;opacity:.15}

/* ── CHARTS ROW ── */
.charts-row{display:grid;grid-template-columns:1fr 1fr 1.6fr;gap:16px;margin-bottom:28px}
.cc-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);padding:22px;overflow:hidden;transition:border-color .2s,transform .2s}
.cc-card:hover{border-color:#444c56;transform:translateY(-2px)}
.cc-label{font-size:10px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);margin-bottom:18px}

/* Radial / Donut */
.radial-wrap{display:flex;align-items:center;gap:18px}
.radial-svg{width:130px;flex-shrink:0;transform:rotate(-90deg)}
.radial-legend{display:flex;flex-direction:column;gap:10px;flex:1}
.rl-item{display:flex;align-items:center;gap:8px}
.rl-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0}
.rl-name{font-size:11px;color:var(--muted);display:block}
.rl-val{font-family:'Syne',sans-serif;font-size:16px;font-weight:800;line-height:1;display:block}

/* Horizontal Bars */
.hbar-wrap{display:flex;flex-direction:column;gap:13px}
.hbar-meta{display:flex;align-items:center;gap:8px;margin-bottom:6px}
.hbar-rank{font-family:'Syne',sans-serif;font-size:13px;font-weight:800;width:16px;flex-shrink:0}
.hbar-name{font-size:12px;font-weight:600;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hbar-amt{font-family:'Syne',sans-serif;font-size:12px;font-weight:800;white-space:nowrap}
.hbar-track{height:7px;background:var(--surface2);border-radius:10px;overflow:hidden}
.hbar-fill{height:100%;border-radius:10px;width:0%;transition:width 1.2s cubic-bezier(.4,0,.2,1)}

/* Summary / Activity Card */
.spark-header{margin-bottom:12px}
.spark-total{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;color:var(--accent);line-height:1}
.spark-sub{font-size:11px;color:var(--muted);margin-top:4px}
.spark-footer{display:flex;gap:0;margin-top:14px;border-top:1px solid var(--border);padding-top:14px}
.sf-item{flex:1;text-align:center}
.sf-item:not(:last-child){border-right:1px solid var(--border)}
.sf-lbl{display:block;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:4px}
.sf-val{font-family:'Syne',sans-serif;font-size:13px;font-weight:800;color:var(--text)}

/* ── TABLE ── */
.tbl-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);overflow:hidden;margin-bottom:24px}
.tbl-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:12px}
.tbl-title{font-family:'Syne',sans-serif;font-size:15px;font-weight:800}
.tbl-count{font-size:12px;color:var(--muted)}
table{width:100%;border-collapse:collapse}
thead tr{background:var(--surface2)}
th{padding:12px 16px;font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);text-align:left;white-space:nowrap}
td{padding:13px 16px;font-size:13px;border-bottom:1px solid rgba(48,54,61,.6)}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:rgba(255,255,255,.02)}

/* Badges */
.badge-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700}
.badge-status.active{background:rgba(57,211,83,.12);color:var(--accent)}
.badge-status.inactive{background:rgba(139,148,158,.12);color:var(--muted)}
.rank-badge{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;font-size:11px;font-weight:800;font-family:'Syne',sans-serif}
.r1{background:rgba(255,215,0,.15);color:#FFD700}
.r2{background:rgba(192,192,192,.15);color:#C0C0C0}
.r3{background:rgba(205,127,50,.15);color:#CD7F32}
.r-{background:var(--surface2);color:var(--muted)}

/* Search */
.search-box{background:var(--surface2);border:1px solid var(--border);color:var(--text);padding:7px 14px;border-radius:8px;font-family:'Mulish',sans-serif;font-size:13px;width:200px}
.search-box:focus{outline:none;border-color:var(--accent)}

/* No-data row */
.no-data{text-align:center;padding:40px;color:var(--muted);font-size:14px}
</style>
</head>
<body>
<div class="shell">

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
  <div class="sidebar-logo">🌾 SENGAM <span>FEEDS</span></div>
  <a class="nav-item" href="admin_dashboard.php"><span class="nav-icon">🏠</span> Dashboard</a>
  <a class="nav-item active" href="customers_report.php"><span class="nav-icon">👥</span> Customers</a>
  <a class="nav-item" href="products_report.php"><span class="nav-icon">📦</span> Products</a>
  <a class="nav-item" href="payments_report.php"><span class="nav-icon">💳</span> Payments</a>
  <a class="nav-item" href="manage_orders.php"><span class="nav-icon">📋</span> Orders</a>
  <a class="nav-item" href="reports.php"><span class="nav-icon">📊</span> Overview</a>
</aside>

<!-- ── MAIN ── -->
<main class="main">

  <!-- TOPBAR -->
  <div class="topbar">
    <div class="page-title">Customers <span>Report</span></div>
    <div class="topbar-right">
      <span class="pill">📅 <?= date('d M Y', strtotime($start_date)) ?> → <?= date('d M Y', strtotime($end_date)) ?></span>
      <span class="pill">👤 <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
    </div>
  </div>

  <!-- FILTER -->
  <form method="GET" class="filter-bar">
    <div>
      <label>Start Date</label>
      <input type="date" name="start_date" value="<?= $start_date ?>">
    </div>
    <div>
      <label>End Date</label>
      <input type="date" name="end_date" value="<?= $end_date ?>">
    </div>
    <button type="submit" class="btn-filter">🔍 Apply Filter</button>
  </form>

  <!-- KPI CARDS -->
  <div class="kpi-grid">
    <div class="kpi-card green">
      <div class="kpi-icon">👥</div>
      <div class="kpi-label">Total Customers</div>
      <div class="kpi-val green"><?= number_format($kpi['total_customers']) ?></div>
      <div class="kpi-sub">Registered on platform</div>
    </div>
    <div class="kpi-card blue">
      <div class="kpi-icon">🛒</div>
      <div class="kpi-label">Active Customers</div>
      <div class="kpi-val blue"><?= number_format($kpi['active_customers']) ?></div>
      <div class="kpi-sub">At least 1 order placed</div>
    </div>
    <div class="kpi-card yellow">
      <div class="kpi-icon">📈</div>
      <div class="kpi-label">Avg. Customer Spend</div>
      <div class="kpi-val yellow">₹<?= number_format($rev_row['avg_spend'] ?? 0, 0) ?></div>
      <div class="kpi-sub">From delivered orders</div>
    </div>
    <div class="kpi-card green">
      <div class="kpi-icon">🏆</div>
      <div class="kpi-label">New This Month</div>
      <div class="kpi-val green"><?= number_format($new_this_month) ?></div>
      <div class="kpi-sub">Newly registered</div>
    </div>
  </div>

  <!-- CHARTS ROW -->
  <div class="charts-row">

    <!-- Spend Tier Donut -->
    <div class="cc-card">
      <div class="cc-label">🎯 Customer Spend Tiers</div>
      <div class="radial-wrap">
        <?php
          $tier_colors = ['#39d353','#58a6ff','#f0a202','#8b949e'];
          $tier_vals   = array_values($tiers);
          $tier_labels = array_keys($tiers);
          $total_c     = max(array_sum($tier_vals), 1);
          $cx = 65; $cy = 65; $r = 52;
          $circ   = 2 * M_PI * $r;
          $offset = 0;
          $segments = [];
          foreach ($tier_vals as $i => $v) {
              $dash       = ($v / $total_c) * $circ;
              $segments[] = ['dash'=>$dash, 'offset'=>$offset, 'color'=>$tier_colors[$i]];
              $offset    += $dash;
          }
        ?>
        <svg class="radial-svg" viewBox="0 0 130 130">
          <circle cx="<?=$cx?>" cy="<?=$cy?>" r="<?=$r?>" fill="none" stroke="#1e2530" stroke-width="18"/>
          <?php foreach ($segments as $seg): ?>
          <circle cx="<?=$cx?>" cy="<?=$cy?>" r="<?=$r?>" fill="none"
            stroke="<?=$seg['color']?>" stroke-width="18"
            stroke-dasharray="<?=$seg['dash']?> <?=$circ?>"
            stroke-dashoffset="-<?=$seg['offset']?>"/>
          <?php endforeach; ?>
        </svg>
        <div class="radial-legend">
          <?php foreach ($tier_labels as $i => $label): ?>
          <div class="rl-item">
            <div class="rl-dot" style="background:<?=$tier_colors[$i]?>"></div>
            <div>
              <span class="rl-name"><?= htmlspecialchars($label) ?></span>
              <span class="rl-val" style="color:<?=$tier_colors[$i]?>"><?= $tier_vals[$i] ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Top 5 Horizontal Bars -->
    <div class="cc-card">
      <div class="cc-label">🏅 Top 5 by Spend</div>
      <div class="hbar-wrap">
        <?php
          $bar_colors = ['#39d353','#58a6ff','#f0a202','#f85149','#a371f7'];
          foreach ($top5 as $i => $c):
        ?>
        <div class="hbar-row">
          <div class="hbar-meta">
            <span class="hbar-rank" style="color:<?=$bar_colors[$i]?>"><?= $i+1 ?></span>
            <span class="hbar-name"><?= htmlspecialchars($c['cname']) ?></span>
            <span class="hbar-amt" style="color:<?=$bar_colors[$i]?>">₹<?= number_format($c['total_spent'],0) ?></span>
          </div>
          <div class="hbar-track">
            <div class="hbar-fill" style="background:<?=$bar_colors[$i]?>"
                 data-w="<?= round(($c['total_spent'] / $max_spent) * 100) ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($top5)): ?>
          <p style="color:var(--muted);font-size:13px">No data for selected period.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Activity Summary Card -->
    <div class="cc-card">
      <div class="cc-label">📊 Customer Activity Summary</div>
      <?php $total_rev = array_sum(array_column($customers, 'total_spent')); ?>
      <div class="spark-header">
        <div class="spark-total">₹<?= number_format($total_rev, 0) ?></div>
        <div class="spark-sub">Total revenue from all customers in period</div>
      </div>
      <?php
        $with_orders = count(array_filter($customers, fn($c) => $c['order_count'] > 0));
        $no_orders   = count($customers) - $with_orders;
        $cancelled_c = count(array_filter($customers, fn($c) => $c['cancelled_count'] > 0));
        $top_spent   = $customers[0]['total_spent'] ?? 0;
      ?>
      <div class="spark-footer">
        <div class="sf-item">
          <span class="sf-lbl">With Orders</span>
          <span class="sf-val" style="color:var(--accent)"><?= $with_orders ?></span>
        </div>
        <div class="sf-item">
          <span class="sf-lbl">No Orders</span>
          <span class="sf-val" style="color:var(--muted)"><?= $no_orders ?></span>
        </div>
        <div class="sf-item">
          <span class="sf-lbl">Had Cancels</span>
          <span class="sf-val" style="color:var(--danger)"><?= $cancelled_c ?></span>
        </div>
        <div class="sf-item">
          <span class="sf-lbl">Top Spent</span>
          <span class="sf-val" style="color:var(--warn)">₹<?= number_format($top_spent, 0) ?></span>
        </div>
      </div>
    </div>

  </div><!-- /charts-row -->

  <!-- CUSTOMERS TABLE -->
  <div class="tbl-card">
    <div class="tbl-head">
      <div>
        <div class="tbl-title">👥 All Customers</div>
        <div class="tbl-count"><?= count($customers) ?> customers found</div>
      </div>
      <input class="search-box" type="text" id="custSearch" placeholder="🔍 Search customer...">
    </div>
    <div style="overflow-x:auto">
      <table id="custTable">
        <thead>
          <tr>
            <th>Rank</th>
            <th>Customer Name</th>
            <th>Phone</th>
            <th>Email</th>
            <th>Orders</th>
            <th>Total Spent</th>
            <th>Last Order</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($customers)): ?>
          <tr><td colspan="8" class="no-data">No customers found for the selected date range.</td></tr>
        <?php else: ?>
          <?php foreach ($customers as $i => $c):
            $rank      = $i + 1;
            $rc        = $rank===1 ? 'r1' : ($rank===2 ? 'r2' : ($rank===3 ? 'r3' : 'r-'));
            $is_active = $c['order_count'] > 0;
          ?>
          <tr>
            <td><span class="rank-badge <?= $rc ?>"><?= $rank ?></span></td>
            <td><strong><?= htmlspecialchars($c['cname']) ?></strong></td>
            <td style="color:var(--muted)"><?= htmlspecialchars($c['ph']) ?></td>
            <td style="color:var(--muted);font-size:12px"><?= htmlspecialchars($c['email'] ?? '—') ?></td>
            <td><strong style="color:var(--accent2)"><?= $c['order_count'] ?></strong></td>
            <td><strong style="color:var(--accent)">₹<?= number_format($c['total_spent'], 2) ?></strong></td>
            <td style="color:var(--muted);font-size:12px">
              <?= $c['last_order'] ? date('d M Y', strtotime($c['last_order'])) : '—' ?>
            </td>
            <td>
              <span class="badge-status <?= $is_active ? 'active' : 'inactive' ?>">
                <span style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block"></span>
                <?= $is_active ? 'Active' : 'No Orders' ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>
</div><!-- /shell -->

<script>
// Animate horizontal bars on load
window.addEventListener('load', () => {
    document.querySelectorAll('.hbar-fill').forEach(el => {
        setTimeout(() => el.style.width = el.dataset.w, 150);
    });
});

// Live search filter
document.getElementById('custSearch').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#custTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
<?php $conn->close(); ?>