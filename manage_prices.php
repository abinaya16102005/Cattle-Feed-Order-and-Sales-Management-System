<?php
// ============================================================
// FILE: feedms/manage_prices.php
// PURPOSE: Admin panel to set base prices, trigger sync,
//          and view the price sync history.
// ============================================================
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit();
}

$admin_id = (int)$_SESSION['user_id'];
$msg = $err = '';

// ── POST: Update base price for a single feed ───────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'update_base_price') {
        $fid       = (int)$_POST['fid'];
        $new_base  = (float)$_POST['base_price'];
        $margin    = (float)$_POST['profit_margin_pct'];

        if ($fid > 0 && $new_base > 0 && $margin >= 0) {
            $stmt = $conn->prepare("CALL sp_admin_set_base_price(?, ?, ?, ?)");
            $stmt->bind_param("iddi", $fid, $new_base, $margin, $admin_id);
            if ($stmt->execute()) {
                // Drain extra result sets from CALL chain
                while ($conn->more_results() && $conn->next_result()) {
                    $xtra = $conn->store_result();
                    if ($xtra) $xtra->free();
                }
                $msg = "✅ Base price updated and selling price synced for Feed #$fid.";
            } else {
                $err = "❌ Update failed: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $err = "❌ Invalid input values.";
        }

    } elseif ($_POST['action'] === 'sync_all') {
        // Trigger full sync from browser
        $triggered = 'admin_' . $admin_id;
        $stmt = $conn->prepare("CALL sp_sync_selling_price(NULL, ?)");
        $stmt->bind_param("s", $triggered);
        if ($stmt->execute()) {
            $res     = $stmt->get_result();
            $summary = $res->fetch_assoc();
            while ($conn->more_results() && $conn->next_result()) {
                $xtra = $conn->store_result(); if ($xtra) $xtra->free();
            }
            $msg = "✅ All feeds synced! Updated: " . ($summary['feeds_updated'] ?? 0)
                 . " | Season: " . ($summary['current_season'] ?? '—');
        } else {
            $err = "❌ Sync failed: " . $stmt->error;
        }
        $stmt->close();
    }
}

// ── GET: Load feed list with prices ─────────────────────────
$feeds = $conn->query("
    SELECT fi.fid,
           fi.fname,
           fi.cat,
           COALESCE(fi.base_price, fi.uprice)                AS base_price,
           fi.uprice                                          AS current_price,
           COALESCE(fi.profit_margin_pct, 20.00)             AS margin_pct,
           fi.last_price_update,
           fi.peak_season,
           fi.status,
           ROUND(COALESCE(SUM((pi.percentage/100.0)*i.cost_per_unit),0)+10, 2)
                                                             AS production_cost
    FROM feedinventory fi
    LEFT JOIN product_ingredients pi ON fi.fid = pi.fid
    LEFT JOIN ingredients i          ON pi.ingredient_id = i.ingredient_id
    GROUP BY fi.fid
    ORDER BY fi.status DESC, fi.fname ASC
");

// ── Price sync history (last 30 days) ───────────────────────
$history = $conn->query("
    SELECT psl.log_id, psl.fid, fi.fname,
           psl.old_price, psl.new_price,
           ROUND(psl.new_price - psl.old_price, 2)          AS price_diff,
           psl.production_cost, psl.seasonal_factor,
           psl.change_reason, psl.triggered_by,
           DATE_FORMAT(psl.created_at, '%d %b %Y %H:%i')   AS sync_time
    FROM   price_sync_log psl
    JOIN   feedinventory fi ON psl.fid = fi.fid
    WHERE  psl.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ORDER  BY psl.log_id DESC
    LIMIT  50
");

// ── Current season for display ───────────────────────────────
$season_row = $conn->query("
    SELECT CASE
        WHEN MONTH(CURDATE()) IN (3,4,5)    THEN 'Summer'
        WHEN MONTH(CURDATE()) IN (6,7,8,9)  THEN 'Monsoon'
        WHEN MONTH(CURDATE()) IN (10,11)    THEN 'Post-Harvest'
        ELSE 'Winter'
    END AS current_season
")->fetch_assoc();
$current_season = $season_row['current_season'] ?? 'Winter';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Price Management – Sengam Feeds Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<style>
:root { --g:#155724; --gd:#0c3e1b; }
body { background:#f5f7fa; font-family:'Segoe UI',sans-serif; }
.topbar {
    background:linear-gradient(135deg,var(--g),var(--gd));
    color:#fff; padding:1.2rem 2rem;
    display:flex; justify-content:space-between; align-items:center;
    box-shadow:0 4px 15px rgba(0,0,0,.25); position:sticky; top:0; z-index:999;
}
.topbar h4 { margin:0; font-weight:800; font-size:1.4rem; }
.back-btn { color:#fff; text-decoration:none; background:rgba(255,255,255,.15);
    padding:8px 18px; border-radius:8px; font-size:.9rem; }
.card { border:none; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,.07); }
.card-header { background:linear-gradient(135deg,var(--g),var(--gd)); color:#fff;
    border-radius:14px 14px 0 0!important; font-weight:700; padding:1rem 1.4rem; }
.season-badge { font-size:1rem; padding:.4rem .9rem; border-radius:30px; font-weight:600; }
.table th { background:#f1f5f0; color:var(--gd); font-weight:700; font-size:.8rem; text-transform:uppercase; }
.price-up   { color:#28a745; font-weight:700; }
.price-down { color:#dc3545; font-weight:700; }
.price-same { color:#6c757d; }
.btn-sync-all { background:linear-gradient(135deg,#28a745,#155724); border:none; color:#fff; font-weight:700; }
.btn-sync-all:hover { background:linear-gradient(135deg,#218838,#0c3e1b); color:#fff; }
.inline-form input[type=number] { width:90px; font-size:.85rem; padding:3px 6px; }
.inline-form .btn { padding:3px 10px; font-size:.82rem; }
.profit-badge { font-size:.75rem; padding:.3rem .6rem; border-radius:20px; }
</style>
</head>
<body>

<!-- Topbar -->
<div class="topbar">
    <h4><i class="fas fa-tags me-2"></i>Dynamic Price Management</h4>
    <a href="admin_home.php" class="back-btn"><i class="fas fa-arrow-left me-1"></i>Dashboard</a>
</div>

<div class="container-fluid p-4">

    <!-- Alerts -->
    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($err) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Top controls row -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card p-3 d-flex flex-row align-items-center gap-3">
                <div>
                    <small class="text-muted d-block">Current Season</small>
                    <span class="season-badge badge
                        <?= match($current_season){
                            'Summer'       => 'bg-warning text-dark',
                            'Monsoon'      => 'bg-primary',
                            'Post-Harvest' => 'bg-success',
                            default        => 'bg-info text-dark'
                        } ?>">
                        <i class="fas fa-<?= match($current_season){
                            'Summer'=>'sun','Monsoon'=>'cloud-rain',
                            'Post-Harvest'=>'seedling',default=>'snowflake'
                        } ?> me-1"></i>
                        <?= htmlspecialchars($current_season) ?>
                    </span>
                </div>
                <div class="ms-auto">
                    <small class="text-muted d-block">Prices auto-update</small>
                    <strong class="text-success"><i class="fas fa-check-circle"></i> Daily at 1:00 AM</strong>
                </div>
            </div>
        </div>
        <div class="col-md-6 d-flex align-items-center justify-content-end gap-2">
            <form method="POST">
                <input type="hidden" name="action" value="sync_all">
                <button type="submit" class="btn btn-sync-all btn-lg px-4"
                    onclick="return confirm('Sync all feed prices now based on current costs and season?')">
                    <i class="fas fa-sync-alt me-2"></i>Sync All Prices Now
                </button>
            </form>
            <a href="cost_analysis.php" class="btn btn-outline-success btn-lg">
                <i class="fas fa-chart-bar me-1"></i>Cost Analysis
            </a>
        </div>
    </div>

    <!-- Feed price table -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-boxes me-2"></i>Feed Inventory — Base Price &amp; Sync Control
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Feed Name</th>
                            <th>Category</th>
                            <th>Production Cost</th>
                            <th>Base Price (₹)</th>
                            <th>Current Price (₹)</th>
                            <th>Target Margin %</th>
                            <th>Peak Season</th>
                            <th>Last Synced</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($feeds && $feeds->num_rows > 0): ?>
                        <?php while ($f = $feeds->fetch_assoc()): ?>
                        <tr class="<?= $f['status'] === 'Inactive' ? 'table-secondary opacity-75' : '' ?>">
                            <td><?= $f['fid'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($f['fname']) ?></strong>
                                <?php if ($f['status'] !== 'Active'): ?>
                                    <span class="badge bg-secondary ms-1"><?= $f['status'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td><small><?= htmlspecialchars($f['cat']) ?></small></td>
                            <td class="text-danger fw-bold">₹<?= number_format($f['production_cost'],2) ?></td>
                            <td class="text-muted">₹<?= number_format($f['base_price'],2) ?></td>
                            <td>
                                <span class="fw-bold text-success fs-6">₹<?= number_format($f['current_price'],2) ?></span>
                                <?php $diff = $f['current_price'] - $f['base_price']; ?>
                                <?php if (abs($diff) > 0.01): ?>
                                    <small class="<?= $diff>0?'price-up':'price-down' ?>">
                                        (<?= $diff>0?'+':'' ?><?= number_format($diff,2) ?>)
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($f['margin_pct'],1) ?>%</td>
                            <td>
                                <span class="badge <?= match($f['peak_season']){
                                    'Summer'=>'bg-warning text-dark','Winter'=>'bg-info text-dark',
                                    'Monsoon'=>'bg-primary','Post-Harvest'=>'bg-success',
                                    default=>'bg-secondary'
                                } ?>">
                                    <?= htmlspecialchars($f['peak_season']) ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?= $f['last_price_update']
                                        ? date('d M Y H:i', strtotime($f['last_price_update']))
                                        : 'Never' ?>
                                </small>
                            </td>
                            <td>
                                <!-- Inline edit form -->
                                <form method="POST" class="d-flex gap-1 align-items-center inline-form">
                                    <input type="hidden" name="action" value="update_base_price">
                                    <input type="hidden" name="fid"    value="<?= $f['fid'] ?>">
                                    <input type="number" name="base_price"
                                           value="<?= $f['base_price'] ?>"
                                           min="0" step="0.01" class="form-control form-control-sm"
                                           title="New base price">
                                    <input type="number" name="profit_margin_pct"
                                           value="<?= $f['margin_pct'] ?>"
                                           min="0" max="200" step="0.5" class="form-control form-control-sm"
                                           title="Profit margin %">
                                    <button type="submit" class="btn btn-success btn-sm"
                                            title="Set base price & sync">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="10" class="text-center text-muted py-4">No feeds found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div><!-- /card -->

    <!-- Price sync history -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-history me-2"></i>Price Sync History (Last 30 Days)
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Feed</th>
                            <th>Old ₹</th>
                            <th>New ₹</th>
                            <th>Change</th>
                            <th>Prod. Cost</th>
                            <th>Seasonal Factor</th>
                            <th>Reason</th>
                            <th>By</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($history && $history->num_rows > 0): ?>
                        <?php while ($h = $history->fetch_assoc()): ?>
                        <tr>
                            <td><small><?= $h['sync_time'] ?></small></td>
                            <td><strong><?= htmlspecialchars($h['fname']) ?></strong></td>
                            <td class="text-muted">₹<?= number_format($h['old_price'],2) ?></td>
                            <td class="fw-bold text-success">₹<?= number_format($h['new_price'],2) ?></td>
                            <td>
                                <?php $d = (float)$h['price_diff']; ?>
                                <span class="<?= $d>0?'price-up':($d<0?'price-down':'price-same') ?>">
                                    <?= $d>0?'+':'' ?><?= number_format($d,2) ?>
                                </span>
                            </td>
                            <td class="text-danger">₹<?= number_format($h['production_cost'],2) ?></td>
                            <td>
                                <span class="badge <?= $h['seasonal_factor']>1?'bg-warning text-dark':($h['seasonal_factor']<1?'bg-info text-dark':'bg-secondary') ?>">
                                    ×<?= number_format($h['seasonal_factor'],3) ?>
                                </span>
                            </td>
                            <td><small><?= htmlspecialchars($h['change_reason']) ?></small></td>
                            <td><small class="badge bg-light text-dark border"><?= htmlspecialchars($h['triggered_by']) ?></small></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">
                            No sync history yet. Click "Sync All Prices Now" to begin.
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div><!-- /history card -->

    <!-- How it works info box -->
    <div class="card mt-4 border-0 bg-light">
        <div class="card-body">
            <h6 class="fw-bold text-success mb-3"><i class="fas fa-info-circle me-2"></i>How the Automatic Price Engine Works</h6>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="p-3 bg-white rounded shadow-sm h-100">
                        <strong>Step 1 – Admin sets Base Price &amp; Margin</strong>
                        <p class="small text-muted mt-1 mb-0">You enter the intended price per kg and desired profit % using the table above. The base price is stored safely and never overwritten automatically.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-white rounded shadow-sm h-100">
                        <strong>Step 2 – System Calculates Production Cost</strong>
                        <p class="small text-muted mt-1 mb-0">Every day at 1:00 AM, the engine sums ingredient costs (from your formulations) + ₹10 fixed overhead. It applies a seasonal multiplier (±3%–8%) based on the current season.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-white rounded shadow-sm h-100">
                        <strong>Step 3 – <code>uprice</code> Updated Automatically</strong>
                        <p class="small text-muted mt-1 mb-0">The engine picks the higher of (cost + margin) and (base × seasonal factor), writes it to <code>feedinventory.uprice</code>, and logs the change. Customers instantly see the new price — no manual action needed.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>