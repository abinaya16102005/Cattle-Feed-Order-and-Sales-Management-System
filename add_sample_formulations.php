<?php
// FILE: feedms/add_sample_formulations.php
// Add sample ingredient formulations to products

require_once 'config.php';

echo "<h2>Adding Sample Feed Formulations</h2>";

// Sample formulations for common feed types
$formulations = [
    'Dairy Feed' => [
        ['name' => 'Maize (Corn)', 'percentage' => 40],
        ['name' => 'Soybean Meal', 'percentage' => 25],
        ['name' => 'Wheat Bran', 'percentage' => 15],
        ['name' => 'Rice Bran', 'percentage' => 10],
        ['name' => 'Limestone', 'percentage' => 5],
        ['name' => 'Di-Calcium Phosphate (DCP)', 'percentage' => 3],
        ['name' => 'Salt (Sodium Chloride)', 'percentage' => 2]
    ],
    'Layer Feed' => [
        ['name' => 'Maize (Corn)', 'percentage' => 50],
        ['name' => 'Soybean Meal', 'percentage' => 20],
        ['name' => 'Rice Bran', 'percentage' => 12],
        ['name' => 'Limestone', 'percentage' => 8],
        ['name' => 'Fish Meal', 'percentage' => 5],
        ['name' => 'Di-Calcium Phosphate (DCP)', 'percentage' => 3],
        ['name' => 'Salt (Sodium Chloride)', 'percentage' => 2]
    ],
    'Broiler Starter' => [
        ['name' => 'Maize (Corn)', 'percentage' => 45],
        ['name' => 'Soybean Meal', 'percentage' => 30],
        ['name' => 'Fish Meal', 'percentage' => 10],
        ['name' => 'Rice Bran', 'percentage' => 8],
        ['name' => 'Limestone', 'percentage' => 4],
        ['name' => 'Di-Calcium Phosphate (DCP)', 'percentage' => 2],
        ['name' => 'Salt (Sodium Chloride)', 'percentage' => 1]
    ],
    'Cattle Growth Feed' => [
        ['name' => 'Maize (Corn)', 'percentage' => 35],
        ['name' => 'Soybean Meal', 'percentage' => 20],
        ['name' => 'Cotton Seed Cake', 'percentage' => 15],
        ['name' => 'Wheat Bran', 'percentage' => 15],
        ['name' => 'Rice Bran', 'percentage' => 10],
        ['name' => 'Limestone', 'percentage' => 3],
        ['name' => 'Salt (Sodium Chloride)', 'percentage' => 2]
    ]
];

$products_added = 0;
$formulations_added = 0;

foreach ($formulations as $feed_name => $ingredients) {
    // Check if product exists
    $check_product = "SELECT fid FROM feedinventory WHERE fname LIKE '%$feed_name%' LIMIT 1";
    $product_result = $conn->query($check_product);
    
    if ($product_result && $product_result->num_rows > 0) {
        $product = $product_result->fetch_assoc();
        $fid = $product['fid'];
        
        echo "<h3>$feed_name (Product ID: $fid)</h3>";
        
        // Check if already has formulation
        $check_formulation = "SELECT COUNT(*) as cnt FROM product_ingredients WHERE fid = $fid";
        $formulation_check = $conn->query($check_formulation)->fetch_assoc();
        
        if ($formulation_check['cnt'] > 0) {
            echo "<p style='color: orange;'>⚠ Already has formulation (skipping)</p>";
            continue;
        }
        
        // Add ingredients
        echo "<ul>";
        foreach ($ingredients as $ing) {
            // Find ingredient ID
            $find_ing = "SELECT ingredient_id FROM ingredients WHERE ingredient_name = '" . $conn->real_escape_string($ing['name']) . "'";
            $ing_result = $conn->query($find_ing);
            
            if ($ing_result && $ing_result->num_rows > 0) {
                $ing_data = $ing_result->fetch_assoc();
                $ingredient_id = $ing_data['ingredient_id'];
                
                // Insert into product_ingredients
                $insert_sql = "INSERT INTO product_ingredients (fid, ingredient_id, percentage, quantity_per_kg) 
                              VALUES ($fid, $ingredient_id, {$ing['percentage']}, " . ($ing['percentage'] * 10) . ")";
                
                if ($conn->query($insert_sql)) {
                    echo "<li style='color: green;'>✓ Added: {$ing['name']} - {$ing['percentage']}%</li>";
                    $formulations_added++;
                } else {
                    echo "<li style='color: red;'>✗ Error adding {$ing['name']}: " . $conn->error . "</li>";
                }
            } else {
                echo "<li style='color: red;'>✗ Ingredient not found: {$ing['name']}</li>";
            }
        }
        echo "</ul>";
        $products_added++;
        
        // Calculate cost for this product
        echo "<p style='background: #e3f2fd; padding: 10px; border-radius: 5px;'>";
        echo "<strong>Calculating production cost...</strong><br>";
        try {
            $conn->query("CALL calculate_feed_cost($fid)");
            
            // Get result
            $cost_result = $conn->query("SELECT * FROM feed_cost_analysis WHERE fid = $fid ORDER BY analysis_id DESC LIMIT 1");
            if ($cost_result && $cost_result->num_rows > 0) {
                $cost = $cost_result->fetch_assoc();
                echo "Production Cost: ₹" . number_format($cost['total_production_cost'], 2) . "/kg<br>";
                echo "Profit Margin: " . number_format($cost['profit_percentage'], 1) . "%<br>";
                echo "Status: <strong>" . $cost['status'] . "</strong>";
            }
        } catch (Exception $e) {
            echo "<span style='color: red;'>Error calculating: " . $e->getMessage() . "</span>";
        }
        echo "</p>";
        
    } else {
        echo "<p style='color: orange;'>⚠ Product '$feed_name' not found in inventory</p>";
    }
    
    echo "<hr>";
}

echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; margin-top: 20px;'>";
echo "<h3>Summary</h3>";
echo "<p><strong>Products Updated:</strong> $products_added</p>";
echo "<p><strong>Ingredient Formulations Added:</strong> $formulations_added</p>";
echo "</div>";

echo "<div style='margin-top: 20px;'>";
echo "<a href='manage_ingredients.php' style='display: inline-block; background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>View Ingredients</a>";
echo "<a href='cost_analysis.php' style='display: inline-block; background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Cost Analysis</a>";
echo "</div>";

$conn->close();
?>