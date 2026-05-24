<?php
// FILE: feedms/check_database.php
// Diagnostic tool to check your database structure

require_once 'config.php';

echo "<html><head><title>Database Check</title>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .warning { color: orange; font-weight: bold; }
    table { border-collapse: collapse; width: 100%; background: white; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background: #155724; color: white; }
    .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h2 { color: #155724; border-bottom: 3px solid #FFD700; padding-bottom: 10px; }
    code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; color: #c7254e; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>🔍 SENGAM FEEDS - Database Diagnostic Tool</h1>";

// Check if ingredients table exists
echo "<h2>1. Check if 'ingredients' table exists</h2>";
$check_table = $conn->query("SHOW TABLES LIKE 'ingredients'");
if ($check_table && $check_table->num_rows > 0) {
    echo "<p class='success'>✅ Table 'ingredients' EXISTS</p>";
    
    // Get table structure
    echo "<h2>2. Current 'ingredients' table structure</h2>";
    $structure = $conn->query("DESCRIBE ingredients");
    
    if ($structure) {
        echo "<table>";
        echo "<tr><th>Column Name</th><th>Data Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        $columns = [];
        while ($col = $structure->fetch_assoc()) {
            $columns[] = $col['Field'];
            echo "<tr>";
            echo "<td><strong>" . $col['Field'] . "</strong></td>";
            echo "<td>" . $col['Type'] . "</td>";
            echo "<td>" . $col['Null'] . "</td>";
            echo "<td>" . $col['Key'] . "</td>";
            echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . $col['Extra'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check for required columns
        echo "<h2>3. Required columns check</h2>";
        $required = [
            'ingredient_id' => 'Primary key',
            'ingredient_name' => 'Ingredient name',
            'ingredient_type' => 'Type (Grain, Protein, etc)',
            'cost_per_unit' => '⚠️ PRICE COLUMN (currently causing error)',
            'stock_available' => '⚠️ STOCK COLUMN (currently causing error)',
            'unit_measure' => 'Unit (kg, liter, etc)',
            'supplier_name' => 'Supplier information',
            'description' => 'Description',
            'nutritional_value' => 'Nutritional info',
            'season_availability' => 'Seasonal data',
            'min_price' => 'Minimum price',
            'max_price' => 'Maximum price',
            'avg_price' => 'Average price'
        ];
        
        echo "<table>";
        echo "<tr><th>Required Column</th><th>Purpose</th><th>Status</th><th>Action Needed</th></tr>";
        
        foreach ($required as $col => $purpose) {
            echo "<tr>";
            echo "<td><code>" . $col . "</code></td>";
            echo "<td>" . $purpose . "</td>";
            
            if (in_array($col, $columns)) {
                echo "<td class='success'>✅ EXISTS</td>";
                echo "<td>None</td>";
            } else {
                echo "<td class='error'>❌ MISSING</td>";
                echo "<td class='error'>Need to add this column</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
        
        // Show similar column names
        echo "<h2>4. Possible column name variations found</h2>";
        echo "<p>Your table might use different names for price/stock columns:</p>";
        echo "<ul>";
        
        $price_variants = ['price', 'unit_price', 'rate', 'cost', 'amount', 'uprice'];
        $stock_variants = ['stock', 'quantity', 'qty', 'stock_qty', 'available'];
        
        foreach ($columns as $col) {
            $col_lower = strtolower($col);
            
            // Check for price-like columns
            foreach ($price_variants as $variant) {
                if (strpos($col_lower, $variant) !== false) {
                    echo "<li class='warning'>Found price-like column: <code>" . $col . "</code> - Rename this to <code>cost_per_unit</code></li>";
                }
            }
            
            // Check for stock-like columns
            foreach ($stock_variants as $variant) {
                if (strpos($col_lower, $variant) !== false && $col !== 'stock_available') {
                    echo "<li class='warning'>Found stock-like column: <code>" . $col . "</code> - Rename this to <code>stock_available</code></li>";
                }
            }
        }
        echo "</ul>";
        
        // Generate fix SQL
        echo "<h2>5. 🔧 SQL Fix Commands (Copy & Run in phpMyAdmin)</h2>";
        echo "<div style='background: #f4f4f4; padding: 20px; border-radius: 5px; border-left: 5px solid #155724;'>";
        echo "<p><strong>Copy these commands and run them in phpMyAdmin SQL tab:</strong></p>";
        echo "<pre style='background: white; padding: 15px; overflow-x: auto;'>";
        
        // Check what needs to be added
        if (!in_array('cost_per_unit', $columns)) {
            // Try to find a price column to rename
            $price_col = null;
            foreach ($columns as $col) {
                if (in_array(strtolower($col), $price_variants)) {
                    $price_col = $col;
                    break;
                }
            }
            
            if ($price_col) {
                echo "-- Rename existing price column\n";
                echo "ALTER TABLE ingredients CHANGE COLUMN `$price_col` cost_per_unit DECIMAL(10,2) DEFAULT 0.00;\n\n";
            } else {
                echo "-- Add missing cost_per_unit column\n";
                echo "ALTER TABLE ingredients ADD COLUMN cost_per_unit DECIMAL(10,2) DEFAULT 0.00 AFTER description;\n\n";
            }
        }
        
        if (!in_array('stock_available', $columns)) {
            // Try to find a stock column to rename
            $stock_col = null;
            foreach ($columns as $col) {
                if (in_array(strtolower($col), $stock_variants)) {
                    $stock_col = $col;
                    break;
                }
            }
            
            if ($stock_col) {
                echo "-- Rename existing stock column\n";
                echo "ALTER TABLE ingredients CHANGE COLUMN `$stock_col` stock_available INT DEFAULT 0;\n\n";
            } else {
                echo "-- Add missing stock_available column\n";
                echo "ALTER TABLE ingredients ADD COLUMN stock_available INT DEFAULT 0 AFTER supplier_name;\n\n";
            }
        }
        
        // Add other missing columns
        foreach ($required as $col => $purpose) {
            if (!in_array($col, $columns) && $col !== 'cost_per_unit' && $col !== 'stock_available') {
                switch ($col) {
                    case 'ingredient_id':
                        echo "ALTER TABLE ingredients ADD COLUMN ingredient_id INT AUTO_INCREMENT PRIMARY KEY FIRST;\n";
                        break;
                    case 'ingredient_name':
                        echo "ALTER TABLE ingredients ADD COLUMN ingredient_name VARCHAR(100) NOT NULL;\n";
                        break;
                    case 'ingredient_type':
                        echo "ALTER TABLE ingredients ADD COLUMN ingredient_type ENUM('Grain', 'Protein', 'Mineral', 'Vitamin', 'Additive', 'Fat', 'Fiber') NOT NULL;\n";
                        break;
                    case 'unit_measure':
                        echo "ALTER TABLE ingredients ADD COLUMN unit_measure VARCHAR(20) DEFAULT 'kg';\n";
                        break;
                    case 'supplier_name':
                        echo "ALTER TABLE ingredients ADD COLUMN supplier_name VARCHAR(100);\n";
                        break;
                    case 'description':
                        echo "ALTER TABLE ingredients ADD COLUMN description TEXT;\n";
                        break;
                    case 'nutritional_value':
                        echo "ALTER TABLE ingredients ADD COLUMN nutritional_value TEXT;\n";
                        break;
                    case 'season_availability':
                        echo "ALTER TABLE ingredients ADD COLUMN season_availability ENUM('All Year', 'Summer', 'Winter', 'Monsoon', 'Post-Harvest') DEFAULT 'All Year';\n";
                        break;
                    case 'min_price':
                        echo "ALTER TABLE ingredients ADD COLUMN min_price DECIMAL(10,2);\n";
                        break;
                    case 'max_price':
                        echo "ALTER TABLE ingredients ADD COLUMN max_price DECIMAL(10,2);\n";
                        break;
                    case 'avg_price':
                        echo "ALTER TABLE ingredients ADD COLUMN avg_price DECIMAL(10,2);\n";
                        break;
                }
            }
        }
        
        echo "</pre>";
        echo "</div>";
        
    }
    
} else {
    echo "<p class='error'>❌ Table 'ingredients' DOES NOT EXIST</p>";
    echo "<p>You need to create the table first. Here's the SQL:</p>";
    echo "<pre style='background: #f4f4f4; padding: 20px; overflow-x: auto;'>";
    echo "CREATE TABLE ingredients (
  ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
  ingredient_name VARCHAR(100) NOT NULL,
  ingredient_type ENUM('Grain', 'Protein', 'Mineral', 'Vitamin', 'Additive', 'Fat', 'Fiber') NOT NULL,
  description TEXT,
  unit_measure VARCHAR(20) DEFAULT 'kg',
  cost_per_unit DECIMAL(10,2) DEFAULT 0.00,
  supplier_name VARCHAR(100),
  stock_available INT DEFAULT 0,
  nutritional_value TEXT,
  season_availability ENUM('All Year', 'Summer', 'Winter', 'Monsoon', 'Post-Harvest') DEFAULT 'All Year',
  min_price DECIMAL(10,2),
  max_price DECIMAL(10,2),
  avg_price DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_ingredient (ingredient_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    echo "</pre>";
}

echo "<hr>";
echo "<h2>6. Next Steps</h2>";
echo "<ol>";
echo "<li>Copy the SQL commands from section 5 above</li>";
echo "<li>Open phpMyAdmin</li>";
echo "<li>Select your 'feedms' database</li>";
echo "<li>Click on 'SQL' tab</li>";
echo "<li>Paste and run the commands</li>";
echo "<li>Refresh this page to verify</li>";
echo "<li>Then try accessing <code>manage_ingredients.php</code></li>";
echo "</ol>";

echo "</div>";
echo "</body></html>";

$conn->close();
?>