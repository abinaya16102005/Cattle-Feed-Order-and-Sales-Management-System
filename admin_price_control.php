<?php
// ================================================================
// FILE: feedms/admin_price_control.php  (NEW FILE — add to project)
// Admin Price Control Centre
// ================================================================
session_start();
require_once 'db_connect.php';
require_once 'price_engine.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// ── Refresh all ────────────────────────────────────────────────
if (isset($_POST['refresh_all'])) {
    $count = recalculate_all_prices($conn, 'admin_bulk_refresh');
    $_SESSION['success_msg'] = "✅ Prices refreshed and published for <strong>$count</strong> products.";
    header("Location: admin_price_control.php"); exit();
}

// ── Refresh single ─────────────────────────────────────────────
if (isset($_POST['refresh_one'])) {
    $fid    = intval($_POST['fid']);
    $result = recalculate_product_price($conn, $fid, 'admin_single_refresh');
    $_SESSION['success_msg'] = "✅ <strong>" . htmlspecialchars($result['fname'] ?? '') . "</strong>: new price ₹" . number_format($result['uprice'] ?? 0, 2);
    header("Location: admin_price_control.php"); exit();
}

// ── Update margin % ────────────────────────────────────────────
if (isset($_POST['update_margin'])) {
    $fid    = intval($_POST['fid']);
    $margin = floatval($_POST['margin_pct']);
    if ($margin < 0 || $margin > 300) {
        $_SESSION['error_msg'] = "Margin must be 0–300%.";
    } else {
        $result = set_product_margin($conn, $fid, $margin);
        $_SESSION['success_msg'] = "✅ Margin set to <strong>{$margin}%</strong> for <strong>" . htmlspecialchars($result['fname'] ?? '') . "</strong>. New price: ₹" . number_format($result['uprice'] ?? 0, 2);
    }
    header("Location: admin_price_control.php"); exit();
}

// ── Manual base price override ─────────────────────────────────
if (isset($_POST['set_base_price'])) {
    $fid        = intval($_POST['fid']);
    $base_price = floatval($_POST['base_price']);
    $margin     = floatval($_POST['margin_pct']);

    if ($base_price <= 0) {
        $_SESSION['error_msg'] = "Base price must be greater than 0.";
    } else {
        $season = get_current_season();
        $prod   = $conn->query("SELECT peak_season, off_season, fname FROM feedinventory WHERE fid = $fid")->fetch_assoc();
        $mult   = ($prod['peak_season'] === $season) ? 1.050 : (($prod['off_season'] === $season) ? 0.970 : 1.000);
        $new_px = round($base_price * (1 + $margin / 100) * $mult, 2);
        $old_px = (float)$conn->query("SELECT uprice FROM feedinventory WHERE fid = $fid")->fetch_assoc()['uprice'];
        $chg    = $old_px > 0 ? round(($new_px - $old_px) / $old_px * 100, 2) : 0;

        $conn->query("UPDATE feedinventory SET uprice=$new_px, base_price=$base_price, margin_pct=$margin, last_price_updated=NOW() WHERE fid=$fid");

        $conn->query("INSERT INTO feed_price_history (fid,old_price,new_price,cost_base,margin_pct,price_change_pct,season,trigger_source)
                      VALUES ($fid,$old_px,$new_px,$base_price,$margin,$chg,'$season','admin_manual_override')");

        $conn->query("INSERT INTO feed_cost_analysis (fid,production_cost,selling_price,manufacturing_cost,total_cost,profit_loss,profit_percentage,status,season,analysis_date)
                      VALUES ($fid,$base_price,$new_px,0,$base_price," . ($new_px - $base_price) . "," . round(($new_px - $base_price) / $base_price * 100, 2) . ",'" . ($new_px >= $base_price ? 'Profit' : 'Loss') . "','$season',NOW())");

        $_SESSION['success_msg'] = "✅ Manual price set for <strong>" . htmlspecialchars($prod['fname']) . "</strong>. Selling price: ₹{$new_px}/kg";
    }
    header("Location: admin_price_control.php"); exit();
}

// ── Load product data ──────────────────────────────────────────
$season = get_current_season();

$products_q = $conn->query("
    SELECT fi.fid, fi.fname, fi.cat, fi.uprice, fi.stock,
           fi.base_price,
           COALESCE(fi.margin_pct, 15.00) AS margin_pct,
           fi.last_price_updated, fi.status,
           fi.peak_season, fi.off_season,
           (SELECT COUNT(*) FROM product_ingredients WHERE fid = fi.fid) AS recipe_count,
           (SELECT COALESCE(SUM((pi.percentage/100)*i.cost_per_unit),0)
            FROM product_ingredients pi
            JOIN ingredients i ON i.ingredient_id = pi.ingredient_id
            WHERE pi.fid = fi.fid) AS live_ing_cost
    FROM feedinventory fi
    WHERE fi.status = 'Active'
    ORDER BY fi.cat, fi.fname
");

$rows = []; $total = 0; $synced = 0; $needs = 0;
while ($r = $products_q->fetch_assoc()) {
    $total++;
    $live    = (float)$r['live_ing_cost'] + 10.00; // + fixed overhead
    $mult    = ($r['peak_season'] === $season) ? 1.05 : (($r['off_season'] === $season) ? 0.97 : 1.0);
    $expected= $r['recipe_count'] > 0 ? round($live * (1 + $r['margin_pct'] / 100) * $mult, 2) : null;
    $synced_flag = $expected !== null && abs($expected - $r['uprice']) < 1.00;
    if ($r['recipe_count'] > 0) { $synced_flag ? $synced++ : $needs++; }
    $r['live_cost'] = $live; $r['expected'] = $expected; $r['synced'] = $synced_flag;
    $rows[] = $r;
}

$history_q = $conn->query("
    SELECT h.*, fi.fname
    FROM   feed_price_history h
    JOIN   feedinventory fi ON fi.fid = h.fid
    ORDER  BY h.changed_at DESC LIMIT 25
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Price Control Centre — SENGAM FEEDS</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
:root{--green:#155724;--gold:#FFD700;}
body{font-family:'Inter',sans-serif;background:#f0f4f8;}
.topbar{background:linear-gradient(135deg,var(--green),#27ae60);color:white;padding:1.5rem 2rem;}
.topbar h2{font-weight:900;margin:0;}
.wrap{max-width:1350px;margin:0 auto;padding:2rem;}
.kpi{background:white;border-radius:14px;padding:1.5rem;text-align:center;box-shadow:0 2px 12px rgba(0,0,0,.06);}
.kpi .num{font-size:2rem;font-weight:900;}
.kpi .lbl{color:#6c757d;font-size:.82rem;font-weight:600;text-transform:uppercase;}
.panel{background:white;border-radius:14px;padding:1.75rem;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:2rem;}
.panel h4{font-weight:800;border-bottom:2px solid #e9ecef;padding-bottom:.75rem;margin-bottom:1.25rem;}
table{width:100%;border-collapse:collapse;}
th{background:#f8f9fa;color:#495057;font-weight:700;font-size:.78rem;text-transform:uppercase;letter-spacing:.4px;padding:.65rem 1rem;}
td{padding:.65rem 1rem;border-bottom:1px solid #f0f0f0;font-size:.88rem;vertical-align:middle;}
tr:hover td{background:#fafafa;}
.synced{background:#d4edda;color:#155724;padding:.25rem .65rem;border-radius:20px;font-size:.73rem;font-weight:700;}
.outdated{background:#f8d7da;color:#721c24;padding:.25rem .65rem;border-radius:20px;font-size:.73rem;font-weight:700;}
.no-recipe{background:#e2e3e5;color:#383d41;padding:.25rem .65rem;border-radius:20px;font-size:.73rem;font-weight:700;}
.peak-chip{background:#d4edda;color:#155724;padding:.2rem .55rem;border-radius:12px;font-size:.7rem;font-weight:700;}
.off-chip{background:#fff3cd;color:#856404;padding:.2rem .55rem;border-radius:12px;font-size:.7rem;font-weight:700;}
.num-input{width:88px;padding:.3rem .5rem;border:1px solid #dee2e6;border-radius:6px;font-size:.83rem;}
.btn-g{background:var(--green);color:white;border:none;padding:.32rem .7rem;border-radius:6px;font-size:.78rem;font-weight:600;cursor:pointer;}
.btn-g:hover{background:#27ae60;color:white;}
.btn-b{background:#0d6efd;color:white;border:none;padding:.32rem .7rem;border-radius:6px;font-size:.78rem;font-weight:600;cursor:pointer;}
.btn-b:hover{background:#0b5ed7;color:white;}
.up{color:#27ae60;font-size:.72rem;}
.dn{color:#dc3545;font-size:.72rem;}
.season-chip{background:#e8f5e9;color:#155724;padding:.2rem .55rem;border-radius:10px;font-size:.72rem;font-weight:600;}
.src-chip{background:#e3f2fd;color:#0d47a1;padding:.2rem .55rem;border-radius:10px;font-size:.72rem;}
</style>
</head>
<body>
<div class="topbar">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2><i class="fas fa-sliders-h me-2"></i>Price Control Centre</h2>
            <small class="opacity-80">Season: <strong><?= $season ?></strong> &nbsp;|&nbsp; <?= date('d M Y, h:i A') ?></small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="update_ingredient_prices.php" class="btn btn-light btn-sm"><i class="fas fa-coins me-1"></i>Ingredient Prices</a>
            <a href="recalculate_costs.php"        class="btn btn-light btn-sm"><i class="fas fa-calculator me-1"></i>Recalculate</a>
            <a href="cost_analysis.php"            class="btn btn-outline-light btn-sm"><i class="fas fa-chart-bar me-1"></i>Cost Analysis</a>
            <a href="admin_home.php"               class="btn btn-outline-light btn-sm"><i class="fas fa-home me-1"></i>Dashboard</a>
        </div>
    </div>
</div>

<div class="wrap">

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success_msg'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php unset($_SESSION['success_msg']); endif; ?>
<?php if (isset($_SESSION['error_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?= $_SESSION['error_msg'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php unset($_SESSION['error_msg']); endif; ?>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="kpi"><div class="num text-success"><?= $total ?></div><div class="lbl">Active Products</div></div></div>
    <div class="col-6 col-md-3"><div class="kpi"><div class="num text-success"><?= $synced ?></div><div class="lbl">Prices In Sync</div></div></div>
    <div class="col-6 col-md-3"><div class="kpi"><div class="num text-danger"><?= $needs ?></div><div class="lbl">Needs Update</div></div></div>
    <div class="col-6 col-md-3"><div class="kpi"><div class="num" style="color:var(--green);"><?= $season ?></div><div class="lbl">Current Season</div></div></div>
</div>

<!-- Bulk refresh -->
<div class="panel">
    <h4><i class="fas fa-sync-alt me-2 text-success"></i>Bulk Actions</h4>
    <div class="d-flex gap-3 flex-wrap align-items-center">
        <form method="POST">
            <button type="submit" name="refresh_all" class="btn btn-success px-4"
                    onclick="return confirm('Refresh ALL active product prices now?')">
                <i class="fas fa-sync-alt me-2"></i>Refresh All Prices Now
            </button>
        </form>
        <span class="text-muted small">
            <i class="fas fa-clock me-1"></i>
            Auto-refresh also runs every night at 1:00 AM via MySQL Event Scheduler.
            Prices also update <strong>instantly</strong> whenever any ingredient cost changes.
        </span>
    </div>
</div>

<!-- Product table -->
<div class="panel">
    <h4><i class="fas fa-tags me-2 text-success"></i>Product Prices</h4>
    <p class="text-muted small mt-n3 mb-3">
        Change the <strong>Margin %</strong> column to set your profit target per product,
        then click <strong>Set</strong>. Use the <i class="fas fa-sync-alt"></i> button to
        recalculate from live ingredient costs. Use the <i class="fas fa-pencil-alt"></i>
        button to manually override the base cost.
    </p>
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Current Price</th>
                <th>Live Cost</th>
                <th>Expected Price</th>
                <th>Margin %</th>
                <th>Season</th>
                <th>Status</th>
                <th>Last Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $season_chip = '';
            if ($r['peak_season'] === $season) $season_chip = '<span class="peak-chip">🌟 Peak</span>';
            if ($r['off_season']  === $season) $season_chip = '<span class="off-chip">Off Season</span>';

            if (!$r['recipe_count']) {
                $status_badge = '<span class="no-recipe">No Recipe</span>';
            } elseif ($r['synced']) {
                $status_badge = '<span class="synced"><i class="fas fa-check me-1"></i>Synced</span>';
            } else {
                $status_badge = '<span class="outdated"><i class="fas fa-exclamation me-1"></i>Outdated</span>';
            }

            $diff = $r['expected'] !== null ? $r['expected'] - $r['uprice'] : null;
            $lu   = !empty($r['last_price_updated'])
                  ? date('d M, H:i', strtotime($r['last_price_updated']))
                  : '<span class="text-muted">Never</span>';
        ?>
        <tr>
            <td>
                <strong><?= htmlspecialchars($r['fname']) ?></strong>
                <div class="text-muted" style="font-size:.73rem;"><?= htmlspecialchars($r['cat']) ?></div>
            </td>
            <td><strong class="text-success">₹<?= number_format($r['uprice'], 2) ?></strong></td>
            <td>
                <?= $r['recipe_count'] ? '₹'.number_format($r['live_cost'], 2) : '<span class="text-muted">—</span>' ?>
                <?php if ($r['recipe_count']): ?>
                    <div class="text-muted" style="font-size:.7rem;">ingr + ₹10 overhead</div>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($r['expected'] !== null): ?>
                    <strong>₹<?= number_format($r['expected'], 2) ?></strong>
                    <?php if ($diff !== null && abs($diff) >= 1): ?>
                        <div class="<?= $diff > 0 ? 'up' : 'dn' ?>">
                            <?= $diff > 0 ? '▲' : '▼' ?> ₹<?= number_format(abs($diff), 2) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-muted">—</span>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST" style="display:inline-flex;align-items:center;gap:.3rem;">
                    <input type="hidden" name="fid" value="<?= $r['fid'] ?>">
                    <input type="number" name="margin_pct" value="<?= $r['margin_pct'] ?>"
                           min="0" max="300" step="0.5" class="num-input" title="Margin %">
                    <span style="font-size:.78rem;">%</span>
                    <button type="submit" name="update_margin" class="btn-g">Set</button>
                </form>
            </td>
            <td><?= $season_chip ?></td>
            <td><?= $status_badge ?></td>
            <td style="font-size:.78rem;"><?= $lu ?></td>
            <td>
                <div class="d-flex gap-1">
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="fid" value="<?= $r['fid'] ?>">
                        <button type="submit" name="refresh_one" class="btn-g" title="Recalculate from live costs">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </form>
                    <button class="btn-b" title="Manual override"
                        onclick="openManual(<?= $r['fid'] ?>,'<?= addslashes($r['fname']) ?>',<?= $r['uprice'] ?>,<?= $r['margin_pct'] ?>)">
                        <i class="fas fa-pencil-alt"></i>
                    </button>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Price history -->
<div class="panel">
    <h4><i class="fas fa-history me-2 text-success"></i>Recent Price Changes</h4>
    <?php if ($history_q && $history_q->num_rows > 0): ?>
    <div class="table-responsive">
    <table>
        <thead>
            <tr><th>Product</th><th>Old</th><th>New</th><th>Change</th><th>Season</th><th>Triggered By</th><th>When</th></tr>
        </thead>
        <tbody>
        <?php while ($h = $history_q->fetch_assoc()):
            $c = (float)$h['price_change_pct'];
        ?>
        <tr>
            <td><strong><?= htmlspecialchars($h['fname']) ?></strong></td>
            <td>₹<?= number_format($h['old_price'], 2) ?></td>
            <td><strong class="text-success">₹<?= number_format($h['new_price'], 2) ?></strong></td>
            <td class="<?= $c >= 0 ? 'up' : 'dn' ?>"><?= ($c >= 0 ? '+' : '') . number_format($c, 2) ?>%</td>
            <td><span class="season-chip"><?= htmlspecialchars($h['season'] ?? '—') ?></span></td>
            <td><span class="src-chip"><?= htmlspecialchars($h['trigger_source']) ?></span></td>
            <td style="font-size:.78rem;"><?= date('d M Y, H:i', strtotime($h['changed_at'])) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?>
        <p class="text-muted text-center py-3">No history yet. Run a refresh to generate history.</p>
    <?php endif; ?>
</div>
</div>

<!-- Manual override modal -->
<div class="modal fade" id="manualModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-700"><i class="fas fa-pencil-alt me-2"></i>Manual Price Override</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="fid" id="m_fid">
          <p class="text-muted small"><strong id="m_name"></strong><br>
          Set base cost + margin. System applies seasonal factor automatically.</p>
          <div class="mb-3">
            <label class="form-label fw-600 small">Base Cost (₹/kg)</label>
            <input type="number" name="base_price" id="m_base" class="form-control form-control-sm"
                   min="0.01" step="0.01" required oninput="calcPreview()">
          </div>
          <div class="mb-3">
            <label class="form-label fw-600 small">Margin %</label>
            <input type="number" name="margin_pct" id="m_margin" class="form-control form-control-sm"
                   min="0" max="300" step="0.5" required oninput="calcPreview()">
          </div>
          <div class="alert alert-success p-2 small" id="m_preview"></div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="set_base_price" class="btn btn-sm btn-success">
            <i class="fas fa-save me-1"></i>Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openManual(fid, name, price, margin) {
    document.getElementById('m_fid').value    = fid;
    document.getElementById('m_name').textContent = name;
    document.getElementById('m_base').value   = price;
    document.getElementById('m_margin').value = margin;
    calcPreview();
    new bootstrap.Modal(document.getElementById('manualModal')).show();
}
function calcPreview() {
    const b = parseFloat(document.getElementById('m_base').value)   || 0;
    const m = parseFloat(document.getElementById('m_margin').value) || 0;
    document.getElementById('m_preview').innerHTML =
        '<i class="fas fa-tag me-1"></i>Selling price ≈ <strong>₹' + (b*(1+m/100)).toFixed(2) + '/kg</strong> <span class="text-muted">(before seasonal factor)</span>';
}
</script>
</body>
</html>
<?php $conn->close(); ?>