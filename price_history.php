<?php
// FILE: feedms/price_history.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit();
}

// ── Filters ───────────────────────────────────────────────────────────────────
$fid_filter        = isset($_GET['fid'])        ? intval($_GET['fid'])               : 0;
$ingredient_filter = isset($_GET['ingredient']) ? intval($_GET['ingredient'])         : 0;
$season_filter     = isset($_GET['season'])     ? $conn->real_escape_string($_GET['season']) : '';
$year_filter       = isset($_GET['year'])       ? intval($_GET['year'])               : 0;
$condition_filter  = isset($_GET['condition'])  ? $conn->real_escape_string($_GET['condition']) : '';

// ── Build WHERE clause ────────────────────────────────────────────────────────
$where_parts = [];
if ($ingredient_filter) $where_parts[] = "ph.ingredient_id = $ingredient_filter";
if ($season_filter)     $where_parts[] = "ph.season = '$season_filter'";
if ($year_filter)       $where_parts[] = "ph.year = $year_filter";
if ($condition_filter)  $where_parts[] = "ph.market_condition LIKE '%$condition_filter%'";
$where = $where_parts ? "WHERE " . implode(" AND ", $where_parts) : "";

// ── Price history records ─────────────────────────────────────────────────────
$history = $conn->query("
    SELECT
        ph.price_history_id,
        CONVERT(i.ingredient_name  USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ingredient_name,
        CONVERT(i.ingredient_type  USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ingredient_type,
        ph.old_price,
        ph.new_price,
        ph.price_change_percent,
        CONVERT(ph.season          USING utf8mb4) COLLATE utf8mb4_unicode_ci AS season,
        CONVERT(ph.month_name      USING utf8mb4) COLLATE utf8mb4_unicode_ci AS month_name,
        ph.year,
        CONVERT(ph.reason          USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reason,
        CONVERT(ph.market_condition USING utf8mb4) COLLATE utf8mb4_unicode_ci AS market_condition,
        ph.change_date
    FROM ingredient_price_history ph
    JOIN ingredients i ON ph.ingredient_id = i.ingredient_id
    $where
    ORDER BY ph.change_date DESC
");
if (!$history) { die("❌ History Query Error: " . $conn->error); }

// ── Summary stats ─────────────────────────────────────────────────────────────
$stats = $conn->query("
    SELECT
        COUNT(*) AS total_changes,
        SUM(CASE WHEN ph.price_change_percent > 0 THEN 1 ELSE 0 END) AS price_increases,
        SUM(CASE WHEN ph.price_change_percent < 0 THEN 1 ELSE 0 END) AS price_decreases,
        ROUND(AVG(ph.price_change_percent), 2) AS avg_change_pct,
        MAX(ph.price_change_percent) AS max_increase,
        MIN(ph.price_change_percent) AS max_decrease,
        COUNT(DISTINCT ph.ingredient_id) AS ingredients_affected
    FROM ingredient_price_history ph
    $where
")->fetch_assoc();

// ── FIX: Only show ingredients that ACTUALLY HAVE price history records ───────
// This prevents "0 changes found" when user picks an ingredient with no history
$all_ingredients = $conn->query("
    SELECT
        i.ingredient_id,
        CONVERT(i.ingredient_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ingredient_name,
        COUNT(ph.price_history_id) AS history_count
    FROM ingredients i
    INNER JOIN ingredient_price_history ph ON i.ingredient_id = ph.ingredient_id
    GROUP BY i.ingredient_id, i.ingredient_name
    ORDER BY ingredient_name
");

// ── FIX: Only show seasons/years/conditions that have actual records ──────────
$seasons = $conn->query("
    SELECT DISTINCT season
    FROM ingredient_price_history
    WHERE season IS NOT NULL AND season != ''
    ORDER BY season
");

$years = $conn->query("
    SELECT DISTINCT year
    FROM ingredient_price_history
    ORDER BY year DESC
");

$conditions = $conn->query("
    SELECT DISTINCT market_condition
    FROM ingredient_price_history
    WHERE market_condition IS NOT NULL AND market_condition != ''
    ORDER BY market_condition
");

// ── Get selected ingredient name for display (if filter applied) ──────────────
$selected_ingredient_name = '';
if ($ingredient_filter) {
    $ing_check = $conn->query("
        SELECT ingredient_name FROM ingredients WHERE ingredient_id = $ingredient_filter
    ");
    if ($ing_check && $ing_row = $ing_check->fetch_assoc()) {
        $selected_ingredient_name = $ing_row['ingredient_name'];
    }
}

// ── Chart: average price change per month/year ───────────────────────────────
$trend_q = $conn->query("
    SELECT CONCAT(month_name, ' ', year) AS period,
           ROUND(AVG(price_change_percent), 2) AS avg_change,
           COUNT(*) AS num_changes,
           year, month_name
    FROM ingredient_price_history
    GROUP BY year, month_name
    ORDER BY year ASC, FIELD(month_name,
        'January','February','March','April','May','June',
        'July','August','September','October','November','December')
    LIMIT 18
");
$trend_labels = $trend_avg = $trend_counts = [];
if ($trend_q) {
    while ($r = $trend_q->fetch_assoc()) {
        $trend_labels[] = $r['period'];
        $trend_avg[]    = (float)$r['avg_change'];
        $trend_counts[] = (int)$r['num_changes'];
    }
}

// ── Chart: price change by season ─────────────────────────────────────────────
$season_q = $conn->query("
    SELECT CONVERT(season USING utf8mb4) COLLATE utf8mb4_unicode_ci AS season,
           ROUND(AVG(price_change_percent), 2) AS avg_change,
           COUNT(*) AS occurrences
    FROM ingredient_price_history
    WHERE season IS NOT NULL
    GROUP BY season
    ORDER BY avg_change DESC
");
$season_labels = $season_vals = $season_counts = [];
if ($season_q) {
    while ($r = $season_q->fetch_assoc()) {
        $season_labels[] = $r['season'];
        $season_vals[]   = (float)$r['avg_change'];
        $season_counts[] = (int)$r['occurrences'];
    }
}

// ── Top movers (largest changes) ─────────────────────────────────────────────
$top_movers = $conn->query("
    SELECT
        CONVERT(i.ingredient_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ingredient_name,
        ph.old_price, ph.new_price, ph.price_change_percent,
        CONVERT(ph.season  USING utf8mb4) COLLATE utf8mb4_unicode_ci AS season,
        ph.month_name, ph.year,
        CONVERT(ph.market_condition USING utf8mb4) COLLATE utf8mb4_unicode_ci AS market_condition,
        ph.change_date
    FROM ingredient_price_history ph
    JOIN ingredients i ON ph.ingredient_id = i.ingredient_id
    ORDER BY ABS(ph.price_change_percent) DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ingredient Price History – Sengam Feeds</title>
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
.stat-card {
    background: #fff;
    border-radius: 16px;
    padding: 1.4rem;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
    border-left: 6px solid;
    transition: transform .3s, box-shadow .3s;
    height: 100%;
}
.stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,.13); }
.stat-card.blue   { border-left-color: #007bff; }
.stat-card.green  { border-left-color: var(--success); }
.stat-card.red    { border-left-color: var(--danger); }
.stat-card.gold   { border-left-color: var(--gold); }
.stat-card.teal   { border-left-color: var(--info); }
.stat-card.orange { border-left-color: #fd7e14; }
.stat-card.purple { border-left-color: #6f42c1; }
.stat-num   { font-size: 2rem; font-weight: 900; line-height: 1.1; }
.stat-label { color: #6c757d; font-size: .85rem; margin-top: 4px; }
.stat-icon  { font-size: 1.8rem; opacity: .22; }
.section-card {
    background: #fff;
    border-radius: 16px;
    padding: 1.8rem;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
    margin-bottom: 1.8rem;
    animation: fadeInUp .45s ease;
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(18px); }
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
.filter-card {
    background: linear-gradient(135deg, #eafaf1, #d5f5e3);
    border: 2px solid #b2dfdb;
    border-radius: 16px;
    padding: 1.4rem;
    margin-bottom: 1.6rem;
}
.filter-card h6 { font-weight: 800; color: var(--g); margin-bottom: .8rem; }
.table th {
    background: linear-gradient(135deg, var(--g), var(--gd));
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.table-hover tbody tr:hover { background: #f0fff4; }
.chg-up   { color: #dc3545; font-weight: 700; }
.chg-down { color: #28a745; font-weight: 700; }
.s-summer      { background:#fff3cd; color:#856404; padding:4px 10px; border-radius:12px; font-size:.78rem; font-weight:700; display:inline-block; }
.s-monsoon     { background:#d1ecf1; color:#0c5460; padding:4px 10px; border-radius:12px; font-size:.78rem; font-weight:700; display:inline-block; }
.s-postharvest { background:#d4edda; color:#155724; padding:4px 10px; border-radius:12px; font-size:.78rem; font-weight:700; display:inline-block; }
.s-winter      { background:#cfe2ff; color:#084298; padding:4px 10px; border-radius:12px; font-size:.78rem; font-weight:700; display:inline-block; }
.s-default     { background:#e2e3e5; color:#383d41; padding:4px 10px; border-radius:12px; font-size:.78rem; font-weight:700; display:inline-block; }
.chg-bar { height: 7px; border-radius: 6px; background: #e9ecef; overflow: hidden; margin-top: 4px; min-width: 60px; }
.chg-fill-pos { height: 100%; background: linear-gradient(90deg,#dc3545,#e83e8c); border-radius: 6px; }
.chg-fill-neg { height: 100%; background: linear-gradient(90deg,#28a745,#20c997); border-radius: 6px; }
.mover-card {
    background: linear-gradient(135deg,#fff,#f8f9fa);
    border-radius: 12px;
    padding: 1rem 1.2rem;
    border-left: 5px solid;
    margin-bottom: .8rem;
    box-shadow: 0 2px 10px rgba(0,0,0,.06);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    transition: transform .2s;
}
.mover-card:hover { transform: translateX(4px); }
.mover-card.up   { border-left-color: #dc3545; }
.mover-card.down { border-left-color: #28a745; }

/* ── FIX: ingredient count badge in dropdown ── */
.ing-count-badge {
    font-size:.72rem;
    background:#d4edda;
    color:#155724;
    border-radius:10px;
    padding:1px 6px;
    margin-left:4px;
}

/* ── Empty state box ── */
.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    background: #f8f9fa;
    border-radius: 12px;
    border: 2px dashed #dee2e6;
}
.empty-state i { font-size: 3rem; color: #ced4da; margin-bottom: 1rem; }
.empty-state h6 { color: #495057; font-weight: 700; }
.empty-state p  { color: #6c757d; font-size: .9rem; margin-bottom: 1rem; }

@media (max-width: 768px) {
    .topbar { flex-direction: column; gap: 10px; text-align: center; }
    .stat-num { font-size: 1.6rem; }
}
</style>
</head>
<body>

<div class="topbar">
    <h4><i class="fas fa-history me-2"></i>Ingredient Price History</h4>
    <div class="d-flex gap-2 flex-wrap justify-content-center">
        <a href="cost_analysis.php"   class="back-btn"><i class="fas fa-chart-line me-1"></i>Cost Analysis</a>
        <a href="seasonal_report.php" class="back-btn"><i class="fas fa-sun me-1"></i>Seasonal Report</a>
        <a href="admin_home.php"      class="back-btn"><i class="fas fa-home me-1"></i>Dashboard</a>
    </div>
</div>

<div class="container-fluid p-4">

    <!-- ── Summary Stats ────────────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card blue">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-primary"><?= $stats['total_changes'] ?? 0 ?></div>
                        <div class="stat-label">Total Changes</div>
                    </div>
                    <i class="fas fa-exchange-alt stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card red">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-danger"><?= $stats['price_increases'] ?? 0 ?></div>
                        <div class="stat-label">Price Increases</div>
                    </div>
                    <i class="fas fa-arrow-up stat-icon text-danger"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card green">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-success"><?= $stats['price_decreases'] ?? 0 ?></div>
                        <div class="stat-label">Price Decreases</div>
                    </div>
                    <i class="fas fa-arrow-down stat-icon text-success"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card teal">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num text-info"><?= $stats['avg_change_pct'] ?? 0 ?>%</div>
                        <div class="stat-label">Avg Change %</div>
                    </div>
                    <i class="fas fa-percent stat-icon text-info"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card orange">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num" style="color:#fd7e14;font-size:1.6rem">+<?= $stats['max_increase'] ?? 0 ?>%</div>
                        <div class="stat-label">Highest Increase</div>
                    </div>
                    <i class="fas fa-fire stat-icon" style="color:#fd7e14"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-card purple">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-num" style="color:#6f42c1;font-size:1.6rem"><?= $stats['ingredients_affected'] ?? 0 ?></div>
                        <div class="stat-label">Ingredients Affected</div>
                    </div>
                    <i class="fas fa-seedling stat-icon" style="color:#6f42c1"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Charts Row ────────────────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="section-card">
                <h5><i class="fas fa-chart-line"></i>Price Change Trend Over Time</h5>
                <canvas id="trendChart" height="110"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="section-card">
                <h5><i class="fas fa-chart-bar"></i>Avg Change by Season</h5>
                <canvas id="seasonChart" height="220"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <!-- Top Movers -->
        <div class="col-lg-5">
            <div class="section-card">
                <h5><i class="fas fa-bolt"></i>Biggest Price Movements</h5>
                <?php if ($top_movers && $top_movers->num_rows > 0):
                    while ($mv = $top_movers->fetch_assoc()):
                        $chp = (float)$mv['price_change_percent'];
                        $dir = $chp >= 0 ? 'up' : 'down';
                ?>
                <div class="mover-card <?= $dir ?>">
                    <div>
                        <strong><?= htmlspecialchars($mv['ingredient_name']) ?></strong>
                        <div class="text-muted" style="font-size:.82rem">
                            <?= htmlspecialchars($mv['month_name']) ?> <?= $mv['year'] ?>
                            <?php if ($mv['market_condition']): ?>
                                · <em><?= htmlspecialchars($mv['market_condition']) ?></em>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="<?= $chp >= 0 ? 'chg-up' : 'chg-down' ?>" style="font-size:1.1rem">
                            <?= $chp >= 0 ? '+' : '' ?><?= $chp ?>%
                        </div>
                        <div class="text-muted" style="font-size:.8rem">
                            ₹<?= $mv['old_price'] ?> → ₹<?= $mv['new_price'] ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; endif; ?>
            </div>
        </div>

        <!-- Filter Panel -->
        <div class="col-lg-7">
            <div class="filter-card">
                <h6><i class="fas fa-filter me-2"></i>Filter Price History</h6>

                <!-- ── FIX: Info note about the dropdown ── -->
                <div class="alert alert-warning py-2 px-3 mb-3" style="font-size:.83rem; border-radius:8px;">
                    <i class="fas fa-info-circle me-1"></i>
                    <strong>Note:</strong> The <em>Ingredient</em> dropdown only shows ingredients that
                    <strong>have recorded price changes</strong>. Ingredients with no history are excluded.
                </div>

                <form method="GET" class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Ingredient</label>
                        <select name="ingredient" class="form-select form-select-sm">
                            <option value="">All Ingredients</option>
                            <?php
                            // FIX: $all_ingredients now only contains ingredients WITH history
                            if ($all_ingredients && $all_ingredients->num_rows > 0):
                                while ($ing = $all_ingredients->fetch_assoc()): ?>
                                <option value="<?= $ing['ingredient_id'] ?>"
                                    <?= $ingredient_filter == $ing['ingredient_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ing['ingredient_name']) ?>
                                    (<?= $ing['history_count'] ?> changes)
                                </option>
                            <?php endwhile;
                            endif; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Season</label>
                        <select name="season" class="form-select form-select-sm">
                            <option value="">All Seasons</option>
                            <?php while ($s = $seasons->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($s['season']) ?>"
                                    <?= $season_filter === $s['season'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['season']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold small">Year</label>
                        <select name="year" class="form-select form-select-sm">
                            <option value="">All Years</option>
                            <?php while ($y = $years->fetch_assoc()): ?>
                                <option value="<?= $y['year'] ?>"
                                    <?= $year_filter == $y['year'] ? 'selected' : '' ?>>
                                    <?= $y['year'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Market Condition</label>
                        <select name="condition" class="form-select form-select-sm">
                            <option value="">All Conditions</option>
                            <?php while ($c = $conditions->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($c['market_condition']) ?>"
                                    <?= $condition_filter === $c['market_condition'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['market_condition']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-sm fw-bold px-4">
                            <i class="fas fa-search me-1"></i>Apply Filters
                        </button>
                        <a href="price_history.php" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-times me-1"></i>Clear
                        </a>
                    </div>
                </form>
            </div>

            <!-- ── FIX: Smarter result feedback ── -->
            <?php if ($where_parts): ?>
                <?php if (($stats['total_changes'] ?? 0) > 0): ?>
                    <div class="alert alert-success py-2 px-3" style="font-size:.88rem; border-radius:8px;">
                        <i class="fas fa-check-circle me-2"></i>
                        Showing filtered results:
                        <strong><?= $stats['total_changes'] ?></strong> change(s) found.
                        <?php if ($selected_ingredient_name): ?>
                            for <strong><?= htmlspecialchars($selected_ingredient_name) ?></strong>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- ── FIX: Helpful message when 0 results ── -->
                    <div class="alert alert-warning py-3 px-3" style="font-size:.88rem; border-radius:8px;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>No records found</strong> for the selected filters.
                        <?php if ($ingredient_filter && $selected_ingredient_name): ?>
                            <br><small class="text-muted mt-1 d-block">
                                <strong>"<?= htmlspecialchars($selected_ingredient_name) ?>"</strong>
                                has no price history recorded yet. Only ingredients with at least one
                                recorded price change appear in the dropdown above.
                                You can record a price change from
                                <a href="manage_ingredients.php" class="alert-link">Manage Ingredients</a>.
                            </small>
                        <?php else: ?>
                            <br><small class="text-muted mt-1 d-block">
                                Try changing or clearing your filters.
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Full History Table ────────────────────────────────────────────────── -->
    <div class="section-card">
        <h5><i class="fas fa-table"></i>Complete Price Change Log
            <?php if ($where_parts): ?>
                <span class="badge bg-success ms-2" style="font-size:.75rem;font-weight:700;">
                    Filtered: <?= $stats['total_changes'] ?? 0 ?> records
                </span>
            <?php endif; ?>
        </h5>

        <?php if ($history && $history->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Ingredient</th>
                        <th>Type</th>
                        <th>Old Price</th>
                        <th>New Price</th>
                        <th>Change %</th>
                        <th>Month</th>
                        <th>Year</th>
                        <th>Season</th>
                        <th>Market Condition</th>
                        <th>Reason</th>
                        <th>Date Logged</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $idx = 1;
                $history->data_seek(0);
                while ($h = $history->fetch_assoc()):
                    $chp = (float)$h['price_change_percent'];
                    $bar = min(abs($chp), 100);
                    $slug = strtolower(str_replace([' ','-','/','_'], '', $h['season'] ?? ''));
                    $season_class = in_array($slug, ['summer','monsoon','postharvest','winter']) ? "s-$slug" : "s-default";
                ?>
                <tr>
                    <td class="text-muted small"><?= $idx++ ?></td>
                    <td><strong><?= htmlspecialchars($h['ingredient_name']) ?></strong></td>
                    <td>
                        <span class="badge bg-secondary">
                            <?= htmlspecialchars($h['ingredient_type']) ?>
                        </span>
                    </td>
                    <td>₹<?= number_format($h['old_price'], 2) ?></td>
                    <td class="fw-bold <?= $chp >= 0 ? 'text-danger' : 'text-success' ?>">
                        ₹<?= number_format($h['new_price'], 2) ?>
                    </td>
                    <td>
                        <span class="<?= $chp >= 0 ? 'chg-up' : 'chg-down' ?>">
                            <?= $chp >= 0 ? '+' : '' ?><?= $chp ?>%
                        </span>
                        <div class="chg-bar">
                            <div class="<?= $chp >= 0 ? 'chg-fill-pos' : 'chg-fill-neg' ?>"
                                 style="width:<?= $bar ?>%"></div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($h['month_name']) ?></td>
                    <td><?= $h['year'] ?></td>
                    <td>
                        <span class="<?= $season_class ?>">
                            <?= htmlspecialchars($h['season'] ?? '—') ?>
                        </span>
                    </td>
                    <td><small class="text-muted"><?= htmlspecialchars($h['market_condition'] ?? '—') ?></small></td>
                    <td>
                        <?php if ($h['reason']): ?>
                            <small><?= htmlspecialchars(substr($h['reason'], 0, 60)) ?><?= strlen($h['reason']) > 60 ? '…' : '' ?></small>
                        <?php else: ?>
                            <small class="text-muted">—</small>
                        <?php endif; ?>
                    </td>
                    <td><small><?= date('d M Y', strtotime($h['change_date'])) ?></small></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>
        <!-- ── FIX: Empty state when no rows at all ── -->
        <div class="empty-state">
            <i class="fas fa-search d-block"></i>
            <h6>No price changes found</h6>
            <?php if ($where_parts): ?>
                <p>No records match your current filters.<br>Try clearing the filters to see all records.</p>
                <a href="price_history.php" class="btn btn-success btn-sm">
                    <i class="fas fa-times me-1"></i>Clear All Filters
                </a>
            <?php else: ?>
                <p>No ingredient price history has been recorded yet.<br>
                   Price changes are logged when you update ingredient costs.</p>
                <a href="manage_ingredients.php" class="btn btn-success btn-sm">
                    <i class="fas fa-seedling me-1"></i>Manage Ingredients
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const trendLabels  = <?= json_encode($trend_labels) ?>;
const trendAvg     = <?= json_encode($trend_avg)    ?>;
const trendCounts  = <?= json_encode($trend_counts) ?>;
const seasonLabels = <?= json_encode($season_labels) ?>;
const seasonVals   = <?= json_encode($season_vals)   ?>;

/* ── Trend Line Chart ── */
if (trendLabels.length > 0) {
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [
                {
                    label: 'Avg Price Change (%)',
                    data: trendAvg,
                    borderColor: 'rgba(21,87,36,1)',
                    backgroundColor: 'rgba(21,87,36,.12)',
                    tension: .4,
                    fill: true,
                    pointBackgroundColor: trendAvg.map(v => v >= 0 ? '#dc3545' : '#28a745'),
                    pointRadius: 5,
                    yAxisID: 'y'
                },
                {
                    label: '# Changes',
                    data: trendCounts,
                    borderColor: 'rgba(255,215,0,.9)',
                    backgroundColor: 'rgba(255,215,0,.2)',
                    tension: .3,
                    fill: false,
                    pointRadius: 4,
                    yAxisID: 'y1',
                    borderDash: [5,3]
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.dataset.yAxisID === 'y'
                            ? (ctx.parsed.y >= 0 ? '+' : '') + ctx.parsed.y + '%'
                            : ctx.parsed.y + ' changes'
                    }
                }
            },
            scales: {
                y:  { position: 'left',  ticks: { callback: v => v + '%' }, grid: { color: '#f0f0f0' } },
                y1: { position: 'right', ticks: { stepSize: 1 }, grid: { display: false } },
                x:  { ticks: { font: { size: 10 }, maxRotation: 45 } }
            }
        }
    });
}

/* ── Season Bar Chart ── */
if (seasonLabels.length > 0) {
    const sColors = seasonLabels.map(s => {
        const sl = s.toLowerCase();
        if (sl.includes('summer'))   return 'rgba(255,193,7,.85)';
        if (sl.includes('monsoon'))  return 'rgba(23,162,184,.85)';
        if (sl.includes('harvest'))  return 'rgba(40,167,69,.85)';
        if (sl.includes('winter'))   return 'rgba(0,123,255,.85)';
        return 'rgba(108,117,125,.85)';
    });

    new Chart(document.getElementById('seasonChart'), {
        type: 'bar',
        data: {
            labels: seasonLabels,
            datasets: [{
                label: 'Avg Change %',
                data: seasonVals,
                backgroundColor: sColors,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => (ctx.parsed.y >= 0 ? '+' : '') + ctx.parsed.y + '%' } }
            },
            scales: {
                y: { ticks: { callback: v => v + '%' }, beginAtZero: false },
                x: { ticks: { font: { size: 11 } } }
            }
        }
    });
}
</script>
</body>
</html>
<?php $conn->close(); ?>