<?php
// FILE: feedms/update_ingredient_prices.php
// Bulk ingredient price update — now correctly updates feedinventory.uprice

session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php"); exit();
}
$admin_id = (int)$_SESSION['user_id'];

// ── Handle bulk price update ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_prices'])) {
    $updates          = $_POST['ingredients'] ?? [];
    $season           = $_POST['season']           ?? 'All Year';
    $market_condition = $_POST['market_condition'] ?? 'Normal';
    $reason           = trim($_POST['reason']      ?? 'Market price adjustment');

    $success_count    = 0;
    $affected_products = [];

    try {
        $conn->begin_transaction();

        foreach ($updates as $ingredient_id => $data) {
            $ingredient_id = (int)$ingredient_id;
            $new_price     = floatval($data['new_price'] ?? 0);

            if ($ingredient_id <= 0 || $new_price <= 0) continue;

            // ── FIX: use cost_per_unit (not cost_per_kg) ──────
            $stmt = $conn->prepare(
                "SELECT cost_per_unit, ingredient_name FROM ingredients WHERE ingredient_id = ?"
            );
            $stmt->bind_param("i", $ingredient_id);
            $stmt->execute();
            $old_data  = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$old_data) continue;

            $old_price = (float)$old_data['cost_per_unit'];
            if ($new_price == $old_price) continue;   // no change

            // ── Update ingredient cost_per_unit ───────────────
            $stmt = $conn->prepare(
                "UPDATE ingredients
                 SET    cost_per_unit = ?, last_price_update = CURDATE()
                 WHERE  ingredient_id = ?"
            );
            $stmt->bind_param("di", $new_price, $ingredient_id);
            $stmt->execute();
            $stmt->close();

            // ── Log to ingredient_price_history ──────────────
            $price_change = (($new_price - $old_price) / $old_price) * 100;
            $month_name   = date('F');
            $year_val     = (int)date('Y');

            $stmt = $conn->prepare(
                "INSERT INTO ingredient_price_history
                    (ingredient_id, old_price, new_price, price_change_percent,
                     season, month_name, year, reason, market_condition,
                     changed_by, change_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())"
            );
            $stmt->bind_param(
                "idddsssisi",
                $ingredient_id, $old_price, $new_price, $price_change,
                $season, $month_name, $year_val, $reason, $market_condition, $admin_id
            );
            $stmt->execute();
            $stmt->close();

            // ── Find all products that use this ingredient ────
            $stmt = $conn->prepare(
                "SELECT DISTINCT fi.fid, fi.fname
                 FROM feedinventory fi
                 JOIN product_ingredients pi ON fi.fid = pi.fid
                 WHERE pi.ingredient_id = ? AND fi.status = 'Active'"
            );
            $stmt->bind_param("i", $ingredient_id);
            $stmt->execute();
            $products_result = $stmt->get_result();
            $stmt->close();

            while ($product = $products_result->fetch_assoc()) {
                $affected_products[] = $product['fname'];

                // ── Recalculate & UPDATE feedinventory.uprice ─
                // calculate_feed_cost now has the UPDATE inside it
                $conn->query("CALL calculate_feed_cost({$product['fid']})");

                // Drain extra result sets from the procedure call
                while ($conn->more_results() && $conn->next_result()) {
                    $extra = $conn->store_result();
                    if ($extra) $extra->free();
                }
            }

            $success_count++;
        }

        $conn->commit();

        $products_list = !empty($affected_products)
            ? implode(', ', array_unique($affected_products))
            : 'None';

        $_SESSION['success_msg'] =
            "✅ Updated <strong>$success_count</strong> ingredient price(s). " .
            "Affected products (prices recalculated): <strong>$products_list</strong>";

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_msg'] = "❌ Error updating prices: " . $e->getMessage();
    }

    header("Location: update_ingredient_prices.php");
    exit();
}

// ── Fetch all ingredients with current prices ─────────────────────────────────
// FIX: select cost_per_unit (not cost_per_kg)
$ingredients = $conn->query("
    SELECT
        i.ingredient_id,
        CONVERT(i.ingredient_name  USING utf8mb4) AS ingredient_name,
        CONVERT(i.ingredient_type  USING utf8mb4) AS ingredient_type,
        i.cost_per_unit                            AS current_price,
        i.supplier_name,
        i.season_availability,
        i.last_price_update,
        (SELECT new_price FROM ingredient_price_history ph2
         WHERE ph2.ingredient_id = i.ingredient_id
         ORDER BY ph2.change_date DESC LIMIT 1)    AS last_recorded_price,
        (SELECT change_date FROM ingredient_price_history ph3
         WHERE ph3.ingredient_id = i.ingredient_id
         ORDER BY ph3.change_date DESC LIMIT 1)    AS last_change_date
    FROM ingredients i
    ORDER BY i.ingredient_type, i.ingredient_name
");

// Dropdown options
$seasons    = ['Summer', 'Monsoon', 'Post-Harvest', 'Winter', 'All Year'];
$conditions = ['Normal Market', 'High Demand', 'Low Supply', 'Surplus Supply',
               'Seasonal Peak', 'Off Season', 'Festival Season'];

// How many products will be affected per ingredient?
$impact_map = [];
$impact_q = $conn->query("
    SELECT pi.ingredient_id, COUNT(DISTINCT pi.fid) AS product_count
    FROM product_ingredients pi
    JOIN feedinventory fi ON pi.fid = fi.fid
    WHERE fi.status = 'Active'
    GROUP BY pi.ingredient_id
");
if ($impact_q) {
    while ($r = $impact_q->fetch_assoc()) {
        $impact_map[$r['ingredient_id']] = $r['product_count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Update Ingredient Prices – Sengam Feeds</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<style>
:root { --g:#155724; --gd:#0c3e1b; --gold:#FFD700; }
* { box-sizing:border-box; margin:0; padding:0; }
body { background:linear-gradient(135deg,#f5f7fa,#e8eef3); font-family:'Segoe UI',sans-serif; min-height:100vh; }

.topbar {
    background:linear-gradient(135deg,var(--g),var(--gd));
    color:#fff; padding:1.2rem 2rem;
    display:flex; justify-content:space-between; align-items:center;
    box-shadow:0 4px 15px rgba(0,0,0,.25); position:sticky; top:0; z-index:999;
}
.topbar h4 { margin:0; font-weight:800; font-size:1.4rem; }
.back-btn { color:#fff; text-decoration:none; background:rgba(255,255,255,.15);
    padding:8px 18px; border-radius:8px; font-size:.9rem; transition:background .3s; }
.back-btn:hover { background:rgba(255,255,255,.3); color:#fff; }

.card { border:none; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,.07); margin-bottom:1.5rem; }
.card-header { background:linear-gradient(135deg,var(--g),var(--gd)); color:#fff;
    border-radius:14px 14px 0 0!important; font-weight:700; padding:1rem 1.4rem; }

.table th { background:#f1f5f0; color:var(--gd); font-weight:700; font-size:.8rem;
    text-transform:uppercase; white-space:nowrap; }
.table-hover tbody tr:hover { background:#f0fff4; }

.price-input { width:100px; font-size:.88rem; padding:4px 8px; }
.price-input.changed { border-color:#28a745; background:#f0fff4; }

.impact-badge { font-size:.72rem; padding:2px 7px; border-radius:10px;
    background:#d4edda; color:#155724; font-weight:700; }
.impact-zero  { background:#f8d7da; color:#721c24; }

/* Live price change indicator */
.chg-indicator { font-size:.78rem; font-weight:700; margin-left:4px; }
.chg-up   { color:#dc3545; }
.chg-down { color:#28a745; }

/* How it works box */
.info-box { background:#eafaf1; border:2px solid #b2dfdb; border-radius:12px;
    padding:1.2rem; margin-bottom:1.5rem; font-size:.88rem; }
.info-box h6 { color:var(--g); font-weight:800; margin-bottom:.5rem; }
.info-step { display:flex; align-items:flex-start; gap:10px; margin-bottom:.5rem; }
.step-num { background:var(--g); color:#fff; width:22px; height:22px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-size:.75rem; font-weight:700; flex-shrink:0; }
</style>
</head>
<body>

<!-- Topbar -->
<div class="topbar">
    <h4><i class="fas fa-rupee-sign me-2"></i>Update Ingredient Prices</h4>
    <div class="d-flex gap-2">
        <a href="cost_analysis.php"  class="back-btn"><i class="fas fa-chart-bar me-1"></i>Cost Analysis</a>
        <a href="manage_prices.php"  class="back-btn"><i class="fas fa-tags me-1"></i>Price Manager</a>
        <a href="admin_home.php"     class="back-btn"><i class="fas fa-home me-1"></i>Dashboard</a>
    </div>
</div>

<div class="container-fluid p-4">

    <!-- Alerts -->
    <?php if (isset($_SESSION['success_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $_SESSION['success_msg'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success_msg']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_msg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= $_SESSION['error_msg'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error_msg']); ?>
    <?php endif; ?>

    <!-- How it works -->
    <div class="info-box">
        <h6><i class="fas fa-info-circle me-2"></i>How Price Updates Work Now</h6>
        <div class="info-step">
            <span class="step-num">1</span>
            <div>Enter new ingredient cost in the <strong>New Price</strong> column below and click <strong>Update All Changed Prices</strong>.</div>
        </div>
        <div class="info-step">
            <span class="step-num">2</span>
            <div>The system updates <code>ingredients.cost_per_unit</code> and logs the change to price history.</div>
        </div>
        <div class="info-step">
            <span class="step-num">3</span>
            <div><strong>feedinventory.uprice is automatically recalculated</strong> (ingredient cost + ₹10 overhead + 20% margin) for every Active product that uses this ingredient.</div>
        </div>
        <div class="info-step">
            <span class="step-num">4</span>
            <div>Customers see the updated price <strong>immediately</strong> on the next page load — no extra steps needed.</div>
        </div>
    </div>

    <!-- Update Form -->
    <form method="POST" id="priceForm">
        <input type="hidden" name="update_prices" value="1">

        <!-- Context fields -->
        <div class="card">
            <div class="card-header"><i class="fas fa-sliders-h me-2"></i>Update Context</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Season</label>
                        <select name="season" class="form-select form-select-sm">
                            <?php foreach ($seasons as $s): ?>
                            <option value="<?= $s ?>"
                                <?= $s === 'Summer' && date('n') >= 3 && date('n') <= 5 ? 'selected' : '' ?>
                                <?= $s === 'Monsoon' && date('n') >= 6 && date('n') <= 9 ? 'selected' : '' ?>
                                <?= $s === 'Post-Harvest' && in_array(date('n'),[10,11]) ? 'selected' : '' ?>
                                <?= $s === 'Winter' && in_array(date('n'),[12,1,2]) ? 'selected' : '' ?>>
                                <?= $s ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Market Condition</label>
                        <select name="market_condition" class="form-select form-select-sm">
                            <?php foreach ($conditions as $c): ?>
                            <option value="<?= $c ?>"><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Reason for Update</label>
                        <input type="text" name="reason" class="form-control form-control-sm"
                               value="Market price adjustment" placeholder="e.g. Seasonal price increase">
                    </div>
                </div>
            </div>
        </div>

        <!-- Ingredient price table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-seedling me-2"></i>Ingredient Prices</span>
                <span class="badge bg-light text-dark">
                    <?= $ingredients ? $ingredients->num_rows : 0 ?> ingredients
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="ingTable">
                        <thead>
                            <tr>
                                <th>Ingredient</th>
                                <th>Type</th>
                                <th>Current Price (₹/kg)</th>
                                <th>New Price (₹/kg)</th>
                                <th>Change</th>
                                <th>Affects Products</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($ingredients && $ingredients->num_rows > 0):
                            while ($ing = $ingredients->fetch_assoc()):
                                $cur = (float)$ing['current_price'];
                                $affected = $impact_map[$ing['ingredient_id']] ?? 0;
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($ing['ingredient_name']) ?></strong></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($ing['ingredient_type']) ?></span></td>
                            <td class="fw-bold text-success" id="cur_<?= $ing['ingredient_id'] ?>">
                                ₹<?= number_format($cur, 2) ?>
                            </td>
                            <td>
                                <input type="number"
                                       name="ingredients[<?= $ing['ingredient_id'] ?>][new_price]"
                                       class="form-control form-control-sm price-input"
                                       value="<?= $cur ?>"
                                       min="0" step="0.01"
                                       data-original="<?= $cur ?>"
                                       data-id="<?= $ing['ingredient_id'] ?>"
                                       oninput="showChange(this)">
                            </td>
                            <td>
                                <span class="chg-indicator" id="chg_<?= $ing['ingredient_id'] ?>">—</span>
                            </td>
                            <td>
                                <span class="impact-badge <?= $affected === 0 ? 'impact-zero' : '' ?>">
                                    <?= $affected ?> product<?= $affected != 1 ? 's' : '' ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?= $ing['last_price_update']
                                        ? date('d M Y', strtotime($ing['last_price_update']))
                                        : 'Never' ?>
                                </small>
                            </td>
                        </tr>
                        <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="d-flex gap-2 align-items-center">
            <button type="submit" class="btn btn-success btn-lg px-5 fw-bold"
                    onclick="return confirmUpdate()">
                <i class="fas fa-sync-alt me-2"></i>Update All Changed Prices
            </button>
            <button type="button" class="btn btn-outline-secondary"
                    onclick="resetAll()">
                <i class="fas fa-undo me-1"></i>Reset
            </button>
            <span id="changedCount" class="text-muted small ms-2"></span>
        </div>
    </form>

</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showChange(input) {
    const original = parseFloat(input.dataset.original);
    const newVal   = parseFloat(input.value) || 0;
    const id       = input.dataset.id;
    const span     = document.getElementById('chg_' + id);
    const diff     = newVal - original;
    const pct      = original > 0 ? ((diff / original) * 100).toFixed(2) : 0;

    if (Math.abs(diff) < 0.001) {
        input.classList.remove('changed');
        span.textContent = '—';
        span.className = 'chg-indicator';
    } else {
        input.classList.add('changed');
        span.textContent = (diff > 0 ? '+' : '') + pct + '%';
        span.className = 'chg-indicator ' + (diff > 0 ? 'chg-up' : 'chg-down');
    }
    updateChangedCount();
}

function updateChangedCount() {
    const changed = document.querySelectorAll('.price-input.changed').length;
    const el = document.getElementById('changedCount');
    el.textContent = changed > 0
        ? changed + ' ingredient(s) will be updated'
        : '';
}

function confirmUpdate() {
    const changed = document.querySelectorAll('.price-input.changed').length;
    if (changed === 0) {
        alert('No prices have been changed. Edit at least one New Price field first.');
        return false;
    }
    return confirm(
        changed + ' ingredient price(s) will be updated.\n' +
        'Affected product selling prices will be recalculated automatically.\n\n' +
        'Continue?'
    );
}

function resetAll() {
    document.querySelectorAll('.price-input').forEach(input => {
        input.value = input.dataset.original;
        input.classList.remove('changed');
        const span = document.getElementById('chg_' + input.dataset.id);
        if (span) { span.textContent = '—'; span.className = 'chg-indicator'; }
    });
    updateChangedCount();
}
</script>
</body>
</html>
<?php $conn->close(); ?>