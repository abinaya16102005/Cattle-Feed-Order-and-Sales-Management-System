<?php
// FILE: feedms/payments_report.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit();
}

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date   = isset($_GET['end_date'])   ? $_GET['end_date']   : date('Y-m-d');

// ── KPI: revenue stats ───────────────────────────────────────
$stmt = $conn->prepare("
    SELECT
        COUNT(*)                                                           AS total_orders,
        COALESCE(SUM(total_amount),0)                                     AS total_revenue,
        COALESCE(SUM(CASE WHEN order_status='Delivered'  THEN total_amount END),0) AS delivered_rev,
        COALESCE(SUM(CASE WHEN order_status='Pending'    THEN total_amount END),0) AS pending_rev,
        COALESCE(SUM(CASE WHEN order_status='Cancelled'  THEN total_amount END),0) AS cancelled_rev,
        COALESCE(AVG(total_amount),0)                                     AS avg_order
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$kpi = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ── Payment method breakdown ──────────────────────────────────
$stmt2 = $conn->prepare("
    SELECT pay_mode,
           COUNT(*)           AS total_orders,
           SUM(total_amount)  AS revenue,
           AVG(total_amount)  AS avg_value,
           SUM(CASE WHEN order_status='Delivered' THEN total_amount ELSE 0 END) AS confirmed_rev
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY pay_mode
    ORDER BY revenue DESC
");
$stmt2->bind_param("ss", $start_date, $end_date);
$stmt2->execute();
$payment_modes = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt2->close();

// ── Order status breakdown ────────────────────────────────────
$stmt3 = $conn->prepare("
    SELECT order_status,
           COUNT(*)           AS order_count,
           SUM(total_amount)  AS revenue,
           AVG(total_amount)  AS avg_value
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY order_status
    ORDER BY revenue DESC
");
$stmt3->bind_param("ss", $start_date, $end_date);
$stmt3->execute();
$order_statuses = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt3->close();

// ── Recent orders (full table) ────────────────────────────────
$stmt4 = $conn->prepare("
    SELECT o.ord_id, c.cname, o.total_amount, o.pay_mode,
           o.order_status, o.created_at,
           GROUP_CONCAT(f.fname ORDER BY f.fname SEPARATOR ', ') AS items
    FROM orders o
    JOIN customers c ON o.cus_id = c.cus_id
    LEFT JOIN order_items oi ON o.ord_id = oi.ord_id
    LEFT JOIN feedinventory f ON oi.fid = f.fid
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY o.ord_id
    ORDER BY o.created_at DESC
    LIMIT 50
");
$stmt4->bind_param("ss", $start_date, $end_date);
$stmt4->execute();
$orders = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt4->close();

// ── Chart data prep ───────────────────────────────────────────
$pay_colors    = ['#39d353','#58a6ff','#f0a202','#a371f7','#f85149'];
$status_colors = ['Delivered'=>'#39d353','Pending'=>'#f0a202','Processing'=>'#58a6ff',
                  'Shipped'=>'#79c0ff','Cancelled'=>'#f85149','Returned'=>'#8b949e'];
$max_pay_rev   = $payment_modes[0]['revenue'] ?? 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Payments Report — SENGAM FEEDS Admin</title>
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
.kpi-val{font-family:'Syne',sans-serif;font-size:28px;font-weight:800;line-height:1}
.kpi-val.green{color:var(--accent)}.kpi-val.blue{color:var(--accent2)}.kpi-val.yellow{color:var(--warn)}.kpi-val.red{color:var(--danger)}
.kpi-sub{font-size:12px;color:var(--muted);margin-top:6px}
.kpi-icon{position:absolute;right:16px;top:16px;font-size:28px;opacity:.15}

/* 2-column section layout */
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:28px}
.cc-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);padding:22px;overflow:hidden;transition:border-color .2s,transform .2s}
.cc-card:hover{border-color:#444c56;transform:translateY(-2px)}
.cc-label{font-size:10px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);margin-bottom:18px}
.hbar-wrap{display:flex;flex-direction:column;gap:14px}
.hbar-meta{display:flex;align-items:center;gap:8px;margin-bottom:5px}
.hbar-rank{font-family:'Syne',sans-serif;font-size:14px;font-weight:800;flex-shrink:0;min-width:80px}
.hbar-name{font-size:13px;font-weight:600;flex:1}
.hbar-amt{font-family:'Syne',sans-serif;font-size:13px;font-weight:800;white-space:nowrap}
.hbar-track{height:8px;background:var(--surface2);border-radius:10px;overflow:hidden}
.hbar-fill{height:100%;border-radius:10px;width:0%;transition:width 1.2s cubic-bezier(.4,0,.2,1)}
.hbar-sub{font-size:11px;color:var(--muted);margin-top:4px}

/* Status breakdown card */
.status-grid{display:flex;flex-direction:column;gap:12px}
.status-row{display:flex;align-items:center;gap:12px;padding:12px 16px;background:var(--surface2);border-radius:10px;border:1px solid var(--border)}
.status-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0}
.status-name{font-size:13px;font-weight:700;flex:1}
.status-cnt{font-family:'Syne',sans-serif;font-size:15px;font-weight:800;white-space:nowrap}
.status-rev{font-size:12px;color:var(--muted);white-space:nowrap}

/* Table */
.tbl-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--card-radius);overflow:hidden;margin-bottom:24px}
.tbl-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:10px}
.tbl-title{font-family:'Syne',sans-serif;font-size:15px;font-weight:800}
.tbl-count{font-size:12px;color:var(--muted)}
table{width:100%;border-collapse:collapse}
thead tr{background:var(--surface2)}
th{padding:12px 16px;font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);text-align:left;white-space:nowrap}
td{padding:13px 16px;font-size:13px;border-bottom:1px solid rgba(48,54,61,.6)}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:rgba(255,255,255,.02)}
.pay-badge{display:inline-block;padding:3px 10px;border-radius:6px;font-size:11px;font-weight:700}
.pay-cash{background:rgba(57,211,83,.12);color:var(--accent)}
.pay-upi{background:rgba(88,166,255,.12);color:var(--accent2)}
.pay-card{background:rgba(240,162,2,.12);color:var(--warn)}
.pay-other{background:rgba(139,148,158,.12);color:var(--muted)}
.os-Delivered{color:var(--accent);font-weight:700}
.os-Pending{color:var(--warn);font-weight:700}
.os-Processing{color:var(--accent2);font-weight:700}
.os-Cancelled{color:var(--danger);font-weight:700}
.os-Shipped{color:#79c0ff;font-weight:700}
.os-Returned{color:var(--muted);font-weight:700}
.search-box{background:var(--surface2);border:1px solid var(--border);color:var(--text);padding:7px 14px;border-radius:8px;font-family:'Mulish',sans-serif;font-size:13px;width:200px}
.search-box:focus{outline:none;border-color:var(--accent)}
.order-id{font-family:monospace;color:var(--muted);font-size:12px}
.items-cell{font-size:11px;color:var(--muted);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
</style>
</head>
<body>
<div class="shell">

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-logo">🌾 SENGAM <span>FEEDS</span></div>
  <a class="nav-item" href="admin_dashboard.php"><span>🏠</span> Dashboard</a>
  <a class="nav-item" href="customers_report.php"><span>👥</span> Customers</a>
  <a class="nav-item" href="products_report.php"><span>📦</span> Products</a>
  <a class="nav-item active" href="payments_report.php"><span>💳</span> Payments</a>
  <a class="nav-item" href="manage_orders.php"><span>📋</span> Orders</a>
  <a class="nav-item" href="reports.php"><span>📊</span> Overview</a>
</aside>

<!-- MAIN -->
<main class="main">

  <div class="topbar">
    <div class="page-title">Payments <span>Report</span></div>
    <div class="topbar-right">
      <span class="pill">📅 <?=date('d M Y',strtotime($start_date))?> → <?=date('d M Y',strtotime($end_date))?></span>
      <span class="pill">👤 <?=$_SESSION['username']??'Admin'?></span>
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
    <div class="kpi-card blue">
      <div class="kpi-icon">🛒</div>
      <div class="kpi-label">Total Orders</div>
      <div class="kpi-val blue"><?=number_format($kpi['total_orders'])?></div>
      <div class="kpi-sub">In selected period</div>
    </div>
    <div class="kpi-card green">
      <div class="kpi-icon">💰</div>
      <div class="kpi-label">Total Revenue</div>
      <div class="kpi-val green">₹<?=number_format($kpi['total_revenue'],0)?></div>
      <div class="kpi-sub">All order amounts</div>
    </div>
    <div class="kpi-card yellow">
      <div class="kpi-icon">✅</div>
      <div class="kpi-label">Confirmed Revenue</div>
      <div class="kpi-val yellow">₹<?=number_format($kpi['delivered_rev'],0)?></div>
      <div class="kpi-sub">From delivered orders</div>
    </div>
    <div class="kpi-card red">
      <div class="kpi-icon">❌</div>
      <div class="kpi-label">Cancelled Amount</div>
      <div class="kpi-val red">₹<?=number_format($kpi['cancelled_rev'],0)?></div>
      <div class="kpi-sub">Lost revenue</div>
    </div>
  </div>

  <!-- PAYMENT MODE + ORDER STATUS (2-col) -->
  <div class="two-col">

    <!-- Payment Method Horizontal Bars -->
    <div class="cc-card">
      <div class="cc-label">💳 Payment Method Breakdown</div>
      <div class="hbar-wrap">
        <?php foreach ($payment_modes as $i => $pm):
          $clr = $pay_colors[$i % count($pay_colors)];
          $pct = round(($pm['revenue'] / max($kpi['total_revenue'],1)) * 100, 1);
          $bar_pct = round(($pm['revenue'] / max($max_pay_rev,1)) * 100);
        ?>
        <div class="hbar-row">
          <div class="hbar-meta">
            <span class="hbar-rank" style="color:<?=$clr?>"><?=htmlspecialchars($pm['pay_mode'])?></span>
            <span class="hbar-amt" style="color:<?=$clr?>">₹<?=number_format($pm['revenue'],0)?></span>
          </div>
          <div class="hbar-track">
            <div class="hbar-fill" style="background:<?=$clr?>" data-w="<?=$bar_pct?>%"></div>
          </div>
          <div class="hbar-sub"><?=$pm['total_orders']?> orders · <?=$pct?>% of revenue · Avg ₹<?=number_format($pm['avg_value'],0)?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Order Status Breakdown -->
    <div class="cc-card">
      <div class="cc-label">📦 Order Status Breakdown</div>
      <div class="status-grid">
        <?php foreach ($order_statuses as $os):
          $dot_clr = $status_colors[$os['order_status']] ?? '#8b949e';
          $pct = round(($os['order_count'] / max($kpi['total_orders'],1)) * 100, 1);
        ?>
        <div class="status-row">
          <div class="status-dot" style="background:<?=$dot_clr?>"></div>
          <div class="status-name" style="color:<?=$dot_clr?>"><?=htmlspecialchars($os['order_status'])?></div>
          <div class="status-cnt" style="color:<?=$dot_clr?>"><?=number_format($os['order_count'])?></div>
          <div class="status-rev">₹<?=number_format($os['revenue'],0)?> · <?=$pct?>%</div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

  </div>

  <!-- PAYMENT METHOD TABLE -->
  <div class="tbl-card" style="margin-bottom:24px">
    <div class="tbl-head">
      <div>
        <div class="tbl-title">💳 Payment Methods — Summary Table</div>
        <div class="tbl-count"><?=count($payment_modes)?> payment modes</div>
      </div>
    </div>
    <div style="overflow-x:auto">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Payment Mode</th>
          <th>Total Orders</th>
          <th>Total Revenue</th>
          <th>Confirmed Revenue</th>
          <th>Avg. Order Value</th>
          <th>% of Revenue</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($payment_modes as $i => $pm):
        $pct = round(($pm['revenue'] / max($kpi['total_revenue'],1))*100, 1);
        $pm_class = 'pay-'.strtolower(str_replace(' ','',$pm['pay_mode']));
        if (!in_array($pm_class,['pay-cash','pay-upi','pay-card'])) $pm_class='pay-other';
      ?>
        <tr>
          <td style="color:var(--muted)"><?=$i+1?></td>
          <td><span class="pay-badge <?=$pm_class?>"><?=htmlspecialchars($pm['pay_mode'])?></span></td>
          <td><strong style="color:var(--accent2)"><?=number_format($pm['total_orders'])?></strong></td>
          <td><strong style="color:var(--text)">₹<?=number_format($pm['revenue'],2)?></strong></td>
          <td><strong style="color:var(--accent)">₹<?=number_format($pm['confirmed_rev'],2)?></strong></td>
          <td style="color:var(--muted)">₹<?=number_format($pm['avg_value'],2)?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="flex:1;height:6px;background:var(--surface2);border-radius:4px;overflow:hidden">
                <div style="height:100%;width:<?=$pct?>%;background:var(--accent);border-radius:4px"></div>
              </div>
              <span style="font-size:12px;color:var(--muted);white-space:nowrap"><?=$pct?>%</span>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <!-- TOTAL ROW -->
      <tr style="background:rgba(57,211,83,.05);border-top:1px solid var(--border)">
        <td colspan="2"><strong style="color:var(--accent)">TOTAL</strong></td>
        <td><strong style="color:var(--accent2)"><?=number_format($kpi['total_orders'])?></strong></td>
        <td><strong style="color:var(--text)">₹<?=number_format($kpi['total_revenue'],2)?></strong></td>
        <td><strong style="color:var(--accent)">₹<?=number_format($kpi['delivered_rev'],2)?></strong></td>
        <td style="color:var(--muted)">₹<?=number_format($kpi['avg_order'],2)?></td>
        <td><strong style="color:var(--accent)">100%</strong></td>
      </tr>
      </tbody>
    </table>
    </div>
  </div>

  <!-- RECENT ORDERS TABLE -->
  <div class="tbl-card">
    <div class="tbl-head">
      <div>
        <div class="tbl-title">📋 Recent Orders</div>
        <div class="tbl-count"><?=count($orders)?> orders in period</div>
      </div>
      <input class="search-box" type="text" id="orderSearch" placeholder="🔍 Search orders...">
    </div>
    <div style="overflow-x:auto">
    <table id="orderTable">
      <thead>
        <tr>
          <th>Order ID</th>
          <th>Customer</th>
          <th>Items</th>
          <th>Payment Mode</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($orders as $o):
        $pm_class = 'pay-'.strtolower(str_replace(' ','',$o['pay_mode']));
        if (!in_array($pm_class,['pay-cash','pay-upi','pay-card'])) $pm_class='pay-other';
        $sc = 'os-'.str_replace(' ','',$o['order_status']);
      ?>
        <tr>
          <td class="order-id">#<?=$o['ord_id']?></td>
          <td><strong><?=htmlspecialchars($o['cname'])?></strong></td>
          <td class="items-cell" title="<?=htmlspecialchars($o['items']??'')?>">
            <?=htmlspecialchars($o['items'] ?? '—')?>
          </td>
          <td><span class="pay-badge <?=$pm_class?>"><?=htmlspecialchars($o['pay_mode'])?></span></td>
          <td><strong style="color:var(--accent)">₹<?=number_format($o['total_amount'],2)?></strong></td>
          <td><span class="<?=$sc?>"><?=htmlspecialchars($o['order_status'])?></span></td>
          <td style="color:var(--muted);font-size:12px"><?=date('d M Y', strtotime($o['created_at']))?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

</main>
</div>

<script>
// Animate bars
document.querySelectorAll('.hbar-fill').forEach(el => {
    setTimeout(() => el.style.width = el.dataset.w, 100);
});

// Search
document.getElementById('orderSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#orderTable tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
<?php $conn->close(); ?>