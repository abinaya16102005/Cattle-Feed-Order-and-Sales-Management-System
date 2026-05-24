<?php
// FILE: feedms/fix_stored_procedure.php
// Run this once to fix the stored procedure

require_once 'config.php';

echo "<h2>Fixing Stored Procedure...</h2>";

// Drop existing procedure
$drop_sql = "DROP PROCEDURE IF EXISTS calculate_feed_cost";
if ($conn->query($drop_sql)) {
    echo "<p style='color: green;'>✓ Old procedure dropped</p>";
} else {
    echo "<p style='color: red;'>✗ Error dropping procedure: " . $conn->error . "</p>";
}

// Create new fixed procedure
$create_sql = "
CREATE PROCEDURE calculate_feed_cost(IN feed_id INT)
BEGIN
    DECLARE total_ing_cost DECIMAL(10,2) DEFAULT 0;
    DECLARE selling_price DECIMAL(10,2) DEFAULT 0;
    DECLARE prod_cost DECIMAL(10,2) DEFAULT 0;
    DECLARE profit_amt DECIMAL(10,2) DEFAULT 0;
    DECLARE profit_pct DECIMAL(5,2) DEFAULT 0;
    DECLARE status_result VARCHAR(20) DEFAULT 'Pending';
    DECLARE ingredient_count INT DEFAULT 0;
    
    -- Check if product has ingredients
    SELECT COUNT(*) INTO ingredient_count
    FROM product_ingredients
    WHERE fid = feed_id;
    
    -- Only calculate if product has ingredients
    IF ingredient_count > 0 THEN
        -- Calculate total ingredient cost per kg
        SELECT COALESCE(SUM((pi.percentage / 100) * i.cost_per_kg), 0)
        INTO total_ing_cost
        FROM product_ingredients pi
        JOIN ingredients i ON pi.ingredient_id = i.ingredient_id
        WHERE pi.fid = feed_id;
        
        -- Get current selling price
        SELECT COALESCE(uprice, 0) INTO selling_price FROM feedinventory WHERE fid = feed_id;
        
        -- Only proceed if we have valid data
        IF total_ing_cost > 0 AND selling_price > 0 THEN
            -- Calculate total production cost
            SET prod_cost = total_ing_cost + 5.00 + 2.00 + 3.00;
            
            -- Calculate profit
            SET profit_amt = selling_price - prod_cost;
            
            -- Safely calculate profit percentage
            IF prod_cost > 0 THEN
                SET profit_pct = (profit_amt / prod_cost) * 100;
            ELSE
                SET profit_pct = 0;
            END IF;
            
            -- Determine status
            IF profit_amt > 0 THEN
                SET status_result = 'Profit';
            ELSEIF profit_amt < 0 THEN
                SET status_result = 'Loss';
            ELSE
                SET status_result = 'Break-Even';
            END IF;
            
            -- Insert analysis record
            INSERT INTO feed_cost_analysis 
            (fid, calculation_date, total_ingredient_cost, processing_cost, packaging_cost, 
             overhead_cost, total_production_cost, current_selling_price, profit_per_kg, 
             profit_percentage, status, season)
            VALUES 
            (feed_id, CURDATE(), total_ing_cost, 5.00, 2.00, 3.00, prod_cost, 
             selling_price, profit_amt, profit_pct, status_result, 
             CASE 
                 WHEN MONTH(CURDATE()) IN (3,4,5) THEN 'Summer'
                 WHEN MONTH(CURDATE()) IN (6,7,8,9) THEN 'Monsoon'
                 ELSE 'Winter'
             END);
            
            -- Create alert if loss or low profit
            IF status_result = 'Loss' OR profit_pct < 10 THEN
                INSERT INTO profit_loss_alerts (fid, alert_type, current_profit_percentage, suggested_selling_price, message)
                VALUES (feed_id, 
                        IF(status_result = 'Loss', 'Loss Making', 'Low Profit'),
                        profit_pct,
                        prod_cost * 1.15,
                        CONCAT('Current selling price: ₹', selling_price, ', Production cost: ₹', prod_cost));
            END IF;
        END IF;
    END IF;
END
";

if ($conn->query($create_sql)) {
    echo "<p style='color: green;'>✓ New procedure created successfully!</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating procedure: " . $conn->error . "</p>";
}

echo "<h3>Testing the procedure...</h3>";

// Test with a product that has ingredients
$test_sql = "SELECT fid FROM product_ingredients LIMIT 1";
$test_result = $conn->query($test_sql);

if ($test_result && $test_result->num_rows > 0) {
    $test_row = $test_result->fetch_assoc();
    $test_fid = $test_row['fid'];
    
    try {
        $conn->query("CALL calculate_feed_cost($test_fid)");
        echo "<p style='color: green;'>✓ Procedure test passed!</p>";
        
        // Show result
        $result_sql = "SELECT * FROM feed_cost_analysis WHERE fid = $test_fid ORDER BY analysis_id DESC LIMIT 1";
        $result = $conn->query($result_sql);
        if ($result && $result->num_rows > 0) {
            $data = $result->fetch_assoc();
            echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; margin-top: 10px;'>";
            echo "<strong>Test Result:</strong><br>";
            echo "Product ID: " . $data['fid'] . "<br>";
            echo "Production Cost: ₹" . number_format($data['total_production_cost'], 2) . "<br>";
            echo "Profit/kg: ₹" . number_format($data['profit_per_kg'], 2) . "<br>";
            echo "Profit %: " . number_format($data['profit_percentage'], 1) . "%<br>";
            echo "Status: <strong>" . $data['status'] . "</strong>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Procedure test failed: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠ No products with ingredients found for testing</p>";
}

echo "<hr>";
echo "<h3>Fix Complete!</h3>";
echo "<p><a href='update_ingredient_prices.php' style='display: inline-block; background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Update Prices</a></p>";
echo "<p><a href='recalculate_costs.php' style='display: inline-block; background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Recalculate Costs</a></p>";

$conn->close();
?>