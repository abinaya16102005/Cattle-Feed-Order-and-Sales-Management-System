<?php
// FILE: feedms/cost_analysis.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit();
}

// ── Feed cost summary ─────────────────────────────────────────────────────────
$feeds = $conn->query("
    SELECT
        fi.fid,
        CONVERT(fi.fname USING utf8mb4) COLLATE utf8mb4_unicode_ci AS feed_name,
        CONVERT(fi.cat   USING utf8mb4) COLLATE utf8mb4_unicode_ci AS category,
        fi.uprice                                                    AS selling_price,
        fi.stock,
        ROUND(COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0), 2)         AS production_cost,
        5.00                                                                            AS manufacturing_cost,
        ROUND(COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00, 2)  AS total_cost,
        ROUND(fi.uprice - (COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00), 2) AS profit_loss,
        CASE
            WHEN COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00 > 0
            THEN ROUND(
                (fi.uprice - (COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00))
                / (COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00) * 100, 2)
            ELSE 0
        END AS profit_percentage,
        CASE
            WHEN fi.uprice > COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00 THEN 'Profit'
            WHEN fi.uprice < COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00 THEN 'Loss'
            ELSE 'Break-Even'
        END AS status,
        COUNT(DISTINCT pi.ingredient_id) AS ingredient_count
    FROM FeedInventory fi
    LEFT JOIN product_ingredients pi ON fi.fid = pi.fid
    LEFT JOIN ingredients i          ON pi.ingredient_id = i.ingredient_id
    GROUP BY fi.fid, fi.fname, fi.cat, fi.uprice, fi.stock
    ORDER BY profit_percentage DESC
");
if (!$feeds) { die("❌ Feed Query Error: " . $conn->error); }

// ── Summary stats ─────────────────────────────────────────────────────────────
$sum_q = $conn->query("
    SELECT
        COUNT(*) AS total_feeds,
        SUM(CASE WHEN fi.uprice > COALESCE(sub.prod_cost,0)+5 THEN 1 ELSE 0 END) AS profitable,
        SUM(CASE WHEN fi.uprice < COALESCE(sub.prod_cost,0)+5 THEN 1 ELSE 0 END) AS loss_making,
        SUM(CASE WHEN fi.uprice = COALESCE(sub.prod_cost,0)+5 THEN 1 ELSE 0 END) AS break_even,
        ROUND(AVG(fi.uprice - (COALESCE(sub.prod_cost,0)+5)), 2)                  AS avg_profit,
        ROUND(SUM((fi.uprice - (COALESCE(sub.prod_cost,0)+5)) * fi.stock), 2)     AS total_potential_profit
    FROM FeedInventory fi
    LEFT JOIN (
        SELECT pi2.fid, SUM((pi2.percentage / 100.0) * i2.cost_per_unit) AS prod_cost
        FROM product_ingredients pi2
        JOIN ingredients i2 ON pi2.ingredient_id = i2.ingredient_id
        GROUP BY pi2.fid
    ) sub ON fi.fid = sub.fid
");
if (!$sum_q) { die("❌ Summary Query Error: " . $conn->error); }
$summary = $sum_q->fetch_assoc();

// ── Top 5 most expensive ingredients ─────────────────────────────────────────
$top_ingredients = $conn->query("
    SELECT
        CONVERT(ingredient_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ingredient_name,
        CONVERT(ingredient_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ingredient_type,
        cost_per_unit,
        IFNULL(min_price, cost_per_unit) AS min_price,
        IFNULL(max_price, cost_per_unit) AS max_price
    FROM ingredients
    ORDER BY cost_per_unit DESC
    LIMIT 5
");

// ── Recent price changes ──────────────────────────────────────────────────────
$recent_changes = $conn->query("
    SELECT
        CONVERT(i.ingredient_name   USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ingredient_name,
        ph.old_price, ph.new_price, ph.price_change_percent,
        CONVERT(ph.season           USING utf8mb4) COLLATE utf8mb4_unicode_ci AS season,
        CONVERT(ph.market_condition USING utf8mb4) COLLATE utf8mb4_unicode_ci AS market_condition,
        ph.change_date
    FROM ingredient_price_history ph
    JOIN ingredients i ON ph.ingredient_id = i.ingredient_id
    ORDER BY ph.change_date DESC
    LIMIT 8
");

// ── Chart data ────────────────────────────────────────────────────────────────
$chart_q = $conn->query("
    SELECT
        CONVERT(fi.fname USING utf8mb4) COLLATE utf8mb4_unicode_ci AS feed_name,
        ROUND(COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00, 2) AS total_cost,
        fi.uprice AS selling_price,
        ROUND(fi.uprice - (COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) + 5.00), 2) AS profit_loss
    FROM FeedInventory fi
    LEFT JOIN product_ingredients pi ON fi.fid = pi.fid
    LEFT JOIN ingredients i          ON pi.ingredient_id = i.ingredient_id
    GROUP BY fi.fid, fi.fname, fi.uprice
    ORDER BY fi.fid
");

$chart_labels = $chart_costs = $chart_prices = $chart_profits = [];
if ($chart_q) {
    while ($r = $chart_q->fetch_assoc()) {
        $chart_labels[]  = $r['feed_name'];
        $chart_costs[]   = (float)$r['total_cost'];
        $chart_prices[]  = (float)$r['selling_price'];
        $chart_profits[] = (float)$r['profit_loss'];
    }
}

// ── Category breakdown for pie chart ─────────────────────────────────────────
$cat_q = $conn->query("
    SELECT
        CONVERT(fi.cat USING utf8mb4) COLLATE utf8mb4_unicode_ci AS category,
        COUNT(*) AS feed_count,
        ROUND(AVG(fi.uprice - (COALESCE(sub.pc,0)+5)), 2) AS avg_profit
    FROM FeedInventory fi
    LEFT JOIN (
        SELECT pi3.fid, SUM((pi3.percentage/100.0)*i3.cost_per_unit) AS pc
        FROM product_ingredients pi3
        JOIN ingredients i3 ON pi3.ingredient_id=i3.ingredient_id
        GROUP BY pi3.fid
    ) sub ON fi.fid=sub.fid
    GROUP BY fi.cat
");
$cat_labels = $cat_profits = [];
if ($cat_q) {
    while ($r = $cat_q->fetch_assoc()) {
        $cat_labels[]  = $r['category'];
        $cat_profits[] = (float)$r['avg_profit'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cost & Profit Analysis – Sengam Feeds</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
:root {
    --g:  #155724;
    --gd: #0c3e1b;
    --gold: #FFD700;
    --danger: #dc3545;
    --success: #28a745;
    --info: #17a2b8;
    --warning: #ffc107;
}

* { box-sizing: border-box; margin: 0; padding: 0; }

body {
    background: linear-gradient(135deg, #f5f7fa 0%, #e8eef3 100%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height: 100vh;
}

/* ── Topbar ── */
.topbar {
    background: linear-gradient(135deg, var(--g), var(--gd));
    color: #fff;
    padding: 1.2rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 4px 15px rgba(0,0,0,.25);
    position: sticky;
    top: 0;
    z-index: 999;
}
.topbar h4 { margin: 0; font-weight: 800; font-size: 1.4rem; }
.back-btn {
    color: #fff;
    text-decoration: none;
    background: rgba(255,255,255,.15);
    padding: 8px 18px;
    border-radius: 8px;
    font-size: .9rem;
    transition: background .3s;
}
.back-btn:hover { background: rgba(255,255,255,.3); color: #fff; }

/* ── Stat Cards ── */
.stat-card {
    background: #fff;
    border-radius: 16px;
    padding: 1.6rem;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
    border-left: 6px solid;
    transition: transform .3s, box-shadow .3s;
    height: 100%;
}
.stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,.13); }
.stat-card.green  { border-left-color: var(--success); }
.stat-card.red    { border-left-color: var(--danger); }
.stat-card.blue   { border-left-color: #007bff; }
.stat-card.gold   { border-left-color: var(--gold); }
.stat-card.teal   { border-left-color: var(--info); }
.stat-card.purple { border-left-color: #6f42c1; }
.stat-num { font-size: 2.2rem; font-weight: 900; line-height: 1.1; }
.stat-label { color: #6c757d; font-size: .88rem; margin-top: 4px; }
.stat-icon { font-size: 2rem; opacity: .25; }

/* ── Section Cards ── */
.section-card {
    background: #fff;
    border-radius: 16px;
    padding: 1.8rem;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
    margin-bottom: 1.8rem;
    animation: fadeInUp .5s ease;
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
.section-card h5 {
    font-weight: 800;
    color: var(--g);
    border-bottom: 3px solid var(--gold);
    padding-bottom: .6rem;
    margin-bottom: 1.2rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ── Table ── */
.table th {
    background: linear-gradient(135deg, var(--g), var(--gd));
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.table-hover tbody tr:hover { background: #f0fff4; }

/* ── Status Badges ── */
.badge-profit {
    background: linear-gradient(135deg,#d4edda,#c3e6cb);
    color: #155724;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 700;
    font-size: .8rem;
    display: inline-block;
}
.badge-loss {
    background: linear-gradient(135deg,#f8d7da,#f5c6cb);
    color: #721c24;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 700;
    font-size: .8rem;
    display: inline-block;
}
.badge-break {
    background: linear-gradient(135deg,#fff3cd,#ffe69c);
    color: #856404;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 700;
    font-size: .8rem;
    display: inline-block;
}

/* ── Profit Bar ── */
.profit-bar { height: 8px; border-radius: 6px; background: #e9ecef; overflow: hidden; margin-top: 5px; }
.profit-fill-pos { height: 100%; background: linear-gradient(90deg,#28a745,#20c997); border-radius: 6px; }
.profit-fill-neg { height: 100%; background: linear-gradient(90deg,#dc3545,#e83e8c); border-radius: 6px; }

/* ── Price Change ── */
.price-up   { color: #dc3545; font-weight: 700; }
.price-down { color: #28a745; font-weight: 700; }

/* ── Season Badge ── */
.s-summer       { background:#fff3cd; color:#856404; padding:4px 10px; border-radius:12px; font-size:.8rem; font-weight:700; }
.s-monsoon      { background:#d1ecf1; color:#0c5460; padding:4px 10px; border-radius:12px; font-size:.8rem; font-weight:700; }
.s-postharvest  { background:#d4edda; color:#155724; padding:4px 10px; border-radius:12px; font-size:.8rem; font-weight:700; }
.s-winter       { background:#cfe2ff; color:#084298; padding:4px 10px; border-radius:12px; font-size:.8rem; font-weight:700; }

/* ── Quick action buttons ── */
.action-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 1.5rem;
}
.action-bar a {
    padding: 10px 22px;
    border-radius: 10px;
    font-weight: 700;
    text-decoration: none;
    transition: all .3s;
    font-size: .9rem;
    display: flex;
    align-items: center;
    gap: 8px;
}
.btn-green  { background:linear-gradient(135deg,var(--g),#27ae60); color:#fff; }
.btn-blue   { background:linear-gradient(135deg,#007bff,#0056b3); color:#fff; }
.btn-orange { background:linear-gradient(135deg,#fd7e14,#e0660a); color:#fff; }
.btn-purple { background:linear-gradient(135deg,#6f42c1,#5a32a3); color:#fff; }
.action-bar a:hover { transform:translateY(-3px); box-shadow:0 6px 18px rgba(0,0,0,.2); color:#fff; }

/* ── Responsive ── */
@media (max-width: 768px) {
    .topbar { flex-direction: column; gap: 10px; text-align: center; }
    .stat-num { font-size: 1.8rem; }
}
</style>
</head>
<body>

<!-- ── Topbar ───────────────────────────────────────────────────────────────── -->
<div class="topbar">
    <h4><i class="fas fa-chart-line me-2"></i>Feed Cost &amp; Profit Analysis</h4>
    <div class="d-flex gap-2 flex-wrap justify-content-center">
        <a href="price_history.php"  class="back-btn"><i class="fas fa-history me-1"></i>Price History</a>
        <a href="seasonal_report.php" class="back-btn"><i class="fas fa-sun me-1"></i>Seasonal Report</a>
        <a href="admin_home.php"     class="back-btn"><i class="fas fa-home me-1"></i>Dashboard</a>
    </div>
</div>

<div class="container-fluid p-4">

    <!-- ── Quick Action Bar ──────────────────────────────────────────────────── -->
    <div class="action-bar">
        <a href="price_history.php"   class="btn-blue">
            <i class="fas fa-history"></i>View Price History
        </a>
        <a href="seasonal_report.php" class="btn-orange">
            <i class="fas fa-cloud-sun"></i>Seasonal Analysis
        </a>
        <a href="manage_manufacturing.php" class="btn-purple">
            <i class="fas fa-industry"></i>Manufacturing Steps
        </a>
        <a href="manage_products.php"  class="btn-green">
            <i class="fas fa-box"></i>Manage Products
        </a>
    </div>

    <!-- ── Summary Stat Cards ────────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card blue">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-primary"><?= $summary['total_feeds'] ?? 0 ?></div>
                        <div class="stat-label">Total Feeds</div>
                    </div>
                    <i class="fas fa-boxes stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card green">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-success"><?= $summary['profitable'] ?? 0 ?></div>
                        <div class="stat-label">Profitable</div>
                    </div>
                    <i class="fas fa-arrow-trend-up stat-icon text-success"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card red">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-danger"><?= $summary['loss_making'] ?? 0 ?></div>
                        <div class="stat-label">Loss-Making</div>
                    </div>
                    <i class="fas fa-arrow-trend-down stat-icon text-danger"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card gold">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num" style="color:#856404"><?= $summary['break_even'] ?? 0 ?></div>
                        <div class="stat-label">Break-Even</div>
                    </div>
                    <i class="fas fa-equals stat-icon" style="color:#856404"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card teal">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-info">₹<?= $summary['avg_profit'] ?? 0 ?></div>
                        <div class="stat-label">Avg Profit/kg</div>
                    </div>
                    <i class="fas fa-chart-pie stat-icon text-info"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card purple">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-purple" style="color:#6f42c1;font-size:1.5rem">
                            ₹<?= number_format($summary['total_potential_profit'] ?? 0, 0) ?>
                        </div>
                        <div class="stat-label">Potential Profit</div>
                    </div>
                    <i class="fas fa-sack-dollar stat-icon" style="color:#6f42c1"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Charts Row ────────────────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="section-card">
                <h5><i class="fas fa-chart-bar"></i>Cost vs Selling Price per Feed</h5>
                <canvas id="costChart" height="110"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="section-card">
                <h5><i class="fas fa-chart-pie"></i>Profit / Loss per Feed</h5>
                <canvas id="profitPie" height="220"></canvas>
            </div>
        </div>
    </div>

    <!-- ── Detailed Feed Table ───────────────────────────────────────────────── -->
    <div class="section-card">
        <h5><i class="fas fa-table"></i>Detailed Feed Cost Breakdown</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Feed Name</th>
                        <th>Category</th>
                        <th>Production Cost</th>
                        <th>Mfg Cost</th>
                        <th>Total Cost</th>
                        <th>Selling Price</th>
                        <th>Profit / Loss</th>
                        <th>Profit %</th>
                        <th>Ingredients</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $i = 1;
                $feeds->data_seek(0);
                while ($f = $feeds->fetch_assoc()):
                    $pl      = (float)$f['profit_loss'];
                    $pp      = (float)$f['profit_percentage'];
                    $bar_pct = min(abs($pp), 100);
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= htmlspecialchars($f['feed_name']) ?></strong></td>
                    <td>
                        <span class="badge"
                              style="background:<?= strtolower($f['category'])==='cattle'?'#856404':'#0c5460' ?>;
                                     color:#fff;padding:6px 12px;border-radius:20px;">
                            <?= htmlspecialchars($f['category']) ?>
                        </span>
                    </td>
                    <td>₹<?= $f['production_cost'] ?></td>
                    <td>₹<?= $f['manufacturing_cost'] ?></td>
                    <td><strong>₹<?= $f['total_cost'] ?></strong></td>
                    <td class="text-primary fw-bold">₹<?= $f['selling_price'] ?></td>
                    <td>
                        <span class="<?= $pl >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">
                            <?= $pl >= 0 ? '+' : '' ?>₹<?= $pl ?>
                        </span>
                        <div class="profit-bar">
                            <div class="<?= $pl >= 0 ? 'profit-fill-pos' : 'profit-fill-neg' ?>"
                                 style="width:<?= $bar_pct ?>%"></div>
                        </div>
                    </td>
                    <td>
                        <span class="fw-bold <?= $pp >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= $pp >= 0 ? '+' : '' ?><?= $pp ?>%
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-info text-dark"><?= $f['ingredient_count'] ?></span>
                    </td>
                    <td>
                        <?php if ($f['status'] === 'Profit'): ?>
                            <span class="badge-profit"><i class="fas fa-arrow-up me-1"></i>Profit</span>
                        <?php elseif ($f['status'] === 'Loss'): ?>
                            <span class="badge-loss"><i class="fas fa-arrow-down me-1"></i>Loss</span>
                        <?php else: ?>
                            <span class="badge-break"><i class="fas fa-minus me-1"></i>Break-Even</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="price_history.php?fid=<?= $f['fid'] ?>"
                           class="btn btn-sm btn-outline-primary"
                           title="View price history">
                            <i class="fas fa-history"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Bottom Row: Top Ingredients + Recent Changes ─────────────────────── -->
    <div class="row g-3">

        <!-- Top 5 costly ingredients -->
        <div class="col-md-5">
            <div class="section-card">
                <h5><i class="fas fa-fire"></i>Top 5 Costly Ingredients</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Ingredient</th>
                                <th>Type</th>
                                <th>Current</th>
                                <th>Min</th>
                                <th>Max</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $ri = 1; while ($ing = $top_ingredients->fetch_assoc()): ?>
                            <tr>
                                <td><?= $ri++ ?></td>
                                <td><strong><?= htmlspecialchars($ing['ingredient_name']) ?></strong></td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($ing['ingredient_type']) ?>
                                    </span>
                                </td>
                                <td class="fw-bold text-danger">₹<?= $ing['cost_per_unit'] ?></td>
                                <td class="text-success small">₹<?= $ing['min_price'] ?></td>
                                <td class="text-danger small">₹<?= $ing['max_price'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <a href="price_history.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-chart-line me-1"></i>Full Price History
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent price changes -->
        <div class="col-md-7">
            <div class="section-card">
                <h5><i class="fas fa-clock-rotate-left"></i>Recent Ingredient Price Changes</h5>
                <?php if ($recent_changes && $recent_changes->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Ingredient</th>
                                    <th>Old ₹</th>
                                    <th>New ₹</th>
                                    <th>Change %</th>
                                    <th>Season</th>
                                    <th>Condition</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while ($ch = $recent_changes->fetch_assoc()):
                                $chp = (float)$ch['price_change_percent'];
                                $season_slug = strtolower(str_replace([' ','-'],'',$ch['season'] ?? ''));
                            ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($ch['ingredient_name']) ?></strong></td>
                                    <td>₹<?= $ch['old_price'] ?></td>
                                    <td>₹<?= $ch['new_price'] ?></td>
                                    <td class="<?= $chp >= 0 ? 'price-up' : 'price-down' ?>">
                                        <?= $chp >= 0 ? '+' : '' ?><?= $chp ?>%
                                    </td>
                                    <td>
                                        <span class="s-<?= $season_slug ?>">
                                            <?= htmlspecialchars($ch['season'] ?? '—') ?>
                                        </span>
                                    </td>
                                    <td><small><?= htmlspecialchars($ch['market_condition'] ?? '—') ?></small></td>
                                    <td><small><?= date('d M y', strtotime($ch['change_date'])) ?></small></td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        No price changes logged yet. History is auto-logged when you update
                        an ingredient price in the database.
                    </div>
                <?php endif; ?>
                <div class="mt-3 d-flex gap-2 flex-wrap">
                    <a href="price_history.php"   class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-history me-1"></i>Full History
                    </a>
                    <a href="seasonal_report.php"  class="btn btn-outline-warning btn-sm">
                        <i class="fas fa-sun me-1"></i>Seasonal Report
                    </a>
                </div>
            </div>
        </div>

    </div><!-- /row -->

</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── Chart.js data passed from PHP ─────────────────────────────────────────── */
const labels  = <?= json_encode($chart_labels)  ?>;
const costs   = <?= json_encode($chart_costs)   ?>;
const prices  = <?= json_encode($chart_prices)  ?>;
const profits = <?= json_encode($chart_profits) ?>;

/* ── Bar Chart: Cost vs Selling Price ──────────────────────────────────────── */
new Chart(document.getElementById('costChart'), {
    type: 'bar',
    data: {
        labels,
        datasets: [
            {
                label: 'Total Cost (₹)',
                data: costs,
                backgroundColor: 'rgba(220,53,69,.75)',
                borderRadius: 6
            },
            {
                label: 'Selling Price (₹)',
                data: prices,
                backgroundColor: 'rgba(40,167,69,.75)',
                borderRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' },
            tooltip: {
                callbacks: {
                    label: ctx => '₹' + ctx.parsed.y.toFixed(2)
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { callback: v => '₹' + v }
            },
            x: {
                ticks: { font: { size: 11 } }
            }
        }
    }
});

/* ── Doughnut Chart: Profit per feed ───────────────────────────────────────── */
const pieColors = profits.map(p =>
    p > 0 ? 'rgba(40,167,69,.8)' : 'rgba(220,53,69,.8)'
);

new Chart(document.getElementById('profitPie'), {
    type: 'doughnut',
    data: {
        labels,
        datasets: [{
            data: profits.map(Math.abs),
            backgroundColor: pieColors,
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: { boxWidth: 12, font: { size: 11 } }
            },
            tooltip: {
                callbacks: {
                    label: ctx => ctx.label + ': ₹' + ctx.parsed.toFixed(2)
                }
            }
        }
    }
});
</script>
</body>
</html>
<?php $conn->close(); ?>