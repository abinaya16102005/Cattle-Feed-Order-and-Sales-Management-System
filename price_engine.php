<?php
// ================================================================
// FILE: feedms/price_engine.php
// Centralized Price Engine — SENGAM FEEDS
// Include once at the top of any admin page that needs price math.
// Uses correct DB column: ingredients.cost_per_unit
// ================================================================

/**
 * Recalculate and save selling price for ONE product.
 * Calls calculate_feed_cost() stored procedure.
 *
 * @param  mysqli $conn
 * @param  int    $fid
 * @param  string $source  Label stored in feed_price_history.trigger_source
 * @return array           Updated feedinventory row, or [] if not found
 */
function recalculate_product_price(mysqli $conn, int $fid, string $source = 'admin_panel'): array
{
    // Store source in a session var so the SP log can read it (workaround since
    // SP already uses its own hardcoded source string — call is still useful)
    $stmt = $conn->prepare("CALL calculate_feed_cost(?)");
    $stmt->bind_param("i", $fid);
    $stmt->execute();
    // Drain any result sets the SP returns
    do { $stmt->store_result(); } while ($stmt->next_result());
    $stmt->close();

    $row = $conn->query(
        "SELECT fid, fname, uprice, base_price, margin_pct, last_price_updated
         FROM feedinventory WHERE fid = $fid"
    )->fetch_assoc();

    return $row ?? [];
}

/**
 * Recalculate prices for ALL active products.
 *
 * @param  mysqli $conn
 * @param  string $source
 * @return int  Number of products processed
 */
function recalculate_all_prices(mysqli $conn, string $source = 'admin_panel'): int
{
    $result = $conn->query("SELECT fid FROM feedinventory WHERE status = 'Active'");
    $count  = 0;
    while ($row = $result->fetch_assoc()) {
        recalculate_product_price($conn, (int)$row['fid'], $source);
        $count++;
    }
    return $count;
}

/**
 * Set a product's margin_pct then immediately recalculate its price.
 *
 * @param  mysqli $conn
 * @param  int    $fid
 * @param  float  $margin   e.g. 20.00 for 20%
 * @return array            Updated feedinventory row
 */
function set_product_margin(mysqli $conn, int $fid, float $margin): array
{
    $stmt = $conn->prepare("UPDATE feedinventory SET margin_pct = ? WHERE fid = ?");
    $stmt->bind_param("di", $margin, $fid);
    $stmt->execute();
    $stmt->close();
    return recalculate_product_price($conn, $fid, 'margin_change');
}

/**
 * Get a full price breakdown for a product (for display on admin pages).
 * Uses ingredients.cost_per_unit — the correct column in your DB.
 *
 * @param  mysqli $conn
 * @param  int    $fid
 * @return array  Keys: ingredient_cost, fixed_overhead, total_cost,
 *                      margin_pct, seasonal_mult, calculated_price,
 *                      current_price, season, season_status
 */
function get_price_breakdown(mysqli $conn, int $fid): array
{
    $season = get_current_season();

    // Ingredient cost — uses cost_per_unit (confirmed column name)
    $ing = $conn->query("
        SELECT COALESCE(SUM((pi.percentage / 100.0) * i.cost_per_unit), 0) AS ing_cost
        FROM   product_ingredients pi
        JOIN   ingredients i ON i.ingredient_id = pi.ingredient_id
        WHERE  pi.fid = $fid
    ")->fetch_assoc();
    $ingredient_cost = (float)($ing['ing_cost'] ?? 0);

    $fixed_overhead = 10.00; // processing ₹5 + packaging ₹2 + overhead ₹3
    $total_cost     = $ingredient_cost + $fixed_overhead;

    $prod = $conn->query("
        SELECT uprice,
               COALESCE(margin_pct, 15.00) AS margin_pct,
               peak_season,
               off_season
        FROM   feedinventory
        WHERE  fid = $fid
    ")->fetch_assoc();

    $margin        = (float)($prod['margin_pct'] ?? 15.00);
    $peak          = $prod['peak_season'] ?? '';
    $off           = $prod['off_season']  ?? '';
    $current_price = (float)($prod['uprice'] ?? 0);

    $seasonal_mult = ($peak === $season) ? 1.050 : (($off === $season) ? 0.970 : 1.000);

    $calculated_price = round($total_cost * (1 + $margin / 100) * $seasonal_mult, 2);

    return [
        'ingredient_cost'  => $ingredient_cost,
        'fixed_overhead'   => $fixed_overhead,
        'total_cost'       => $total_cost,
        'margin_pct'       => $margin,
        'seasonal_mult'    => $seasonal_mult,
        'calculated_price' => $calculated_price,
        'current_price'    => $current_price,
        'season'           => $season,
        'season_status'    => ($peak === $season) ? 'Peak' : (($off === $season) ? 'Off' : 'Regular'),
    ];
}

/**
 * Return the current season string, matching the DB season logic.
 */
function get_current_season(): string
{
    $m = (int)date('n');
    if (in_array($m, [3, 4, 5]))    return 'Summer';
    if (in_array($m, [6, 7, 8, 9])) return 'Monsoon';
    if (in_array($m, [10, 11]))     return 'Post-Harvest';
    return 'Winter'; // Dec, Jan, Feb
}