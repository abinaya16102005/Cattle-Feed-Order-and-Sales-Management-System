<?php
// ============================================================
// FILE: feedms/cron_price_sync.php
// PURPOSE: Daily price sync via PHP cron job (alternative to
//          MySQL Event if event_scheduler is disabled on host).
//
// SETUP (cPanel / Linux cron):
//   Add this cron job (runs every day at 1 AM):
//   0 1 * * * php /var/www/html/feedms/cron_price_sync.php >> /var/log/feedms_price_sync.log 2>&1
//
// ALSO accessible manually by admin via admin_home.php button.
// ============================================================

// ── Security: allow CLI or admin session only ───────────────
$is_cli = (php_sapi_name() === 'cli');

if (!$is_cli) {
    // If called from browser, require admin session
    session_start();
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit();
    }
}

require_once __DIR__ . '/db_connect.php';

$log = [];
$log[] = "[" . date('Y-m-d H:i:s') . "] === Price Sync Started ===";

// ── 1. Call the stored procedure ────────────────────────────
$triggered_by = $is_cli ? 'cron_php' : 'admin_manual';

$stmt = $conn->prepare("CALL sp_sync_selling_price(NULL, ?)");
if (!$stmt) {
    $err = "PREPARE failed: " . $conn->error;
    $log[] = "[ERROR] " . $err;
    finish($log, false, $err);
}

$stmt->bind_param("s", $triggered_by);
$stmt->execute();

// ── 2. Collect result set ────────────────────────────────────
$result = $stmt->get_result();
$summary = $result->fetch_assoc();
$stmt->close();

// MySQL stored proc may leave extra result sets – drain them
while ($conn->more_results() && $conn->next_result()) {
    $extra = $conn->store_result();
    if ($extra) $extra->free();
}

$feeds_updated  = $summary['feeds_updated']   ?? 0;
$current_season = $summary['current_season']  ?? 'Unknown';
$executed_at    = $summary['executed_at']      ?? date('Y-m-d H:i:s');

$log[] = "[INFO] Season detected : {$current_season}";
$log[] = "[INFO] Feeds updated   : {$feeds_updated}";
$log[] = "[INFO] Executed at     : {$executed_at}";

// ── 3. Log to DB activity_log if table exists ───────────────
$action = "Auto price sync: {$feeds_updated} feeds updated | Season: {$current_season}";
$admin_id = $is_cli ? 0 : (int)$_SESSION['user_id'];
$role_name = $is_cli ? 'system' : 'admin';

$log_stmt = $conn->prepare(
    "INSERT INTO activity_log (user_id, role, action) VALUES (?, ?, ?)"
);
if ($log_stmt) {
    $log_stmt->bind_param("iss", $admin_id, $role_name, $action);
    $log_stmt->execute();
    $log_stmt->close();
}

// ── 4. Show recent sync log ──────────────────────────────────
$recent = $conn->query("
    SELECT psl.fid, fi.fname, psl.old_price, psl.new_price,
           psl.production_cost, psl.seasonal_factor, psl.change_reason
    FROM   price_sync_log psl
    JOIN   feedinventory fi ON psl.fid = fi.fid
    WHERE  DATE(psl.created_at) = CURDATE()
    ORDER  BY psl.log_id DESC
    LIMIT  30
");

$changes = [];
if ($recent) {
    while ($row = $recent->fetch_assoc()) {
        $changes[] = $row;
        $log[] = sprintf(
            "[CHANGE] %s | ₹%.2f → ₹%.2f | Cost: ₹%.2f | Factor: %.3f | %s",
            $row['fname'],
            $row['old_price'],
            $row['new_price'],
            $row['production_cost'],
            $row['seasonal_factor'],
            $row['change_reason']
        );
    }
}

$log[] = "[" . date('Y-m-d H:i:s') . "] === Price Sync Completed ===\n";

// ── 5. Output ────────────────────────────────────────────────
finish($log, true, null, $feeds_updated, $current_season, $changes);

// ────────────────────────────────────────────────────────────
function finish($log, $success, $error = null,
                $feeds_updated = 0, $season = '', $changes = [])
{
    $is_cli = (php_sapi_name() === 'cli');
    $log_text = implode("\n", $log);

    if ($is_cli) {
        echo $log_text . "\n";
        exit($success ? 0 : 1);
    } else {
        // JSON response for AJAX call from admin panel
        header('Content-Type: application/json');
        echo json_encode([
            'success'       => $success,
            'error'         => $error,
            'feeds_updated' => $feeds_updated,
            'season'        => $season,
            'changes'       => $changes,
            'log'           => $log_text,
        ]);
        exit();
    }
}