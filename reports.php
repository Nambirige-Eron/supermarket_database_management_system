<?php
require_once 'auth.php';
requireLogin();

// Overall Statistics
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_stock_value = $conn->query("SELECT SUM(quantity_in_stock * unit_price) as total FROM products")->fetch_assoc()['total'];
$total_selling_value = $conn->query("SELECT SUM(quantity_in_stock * selling_price) as total FROM products")->fetch_assoc()['total'];
$low_stock_count = $conn->query("SELECT COUNT(*) as count FROM products WHERE quantity_in_stock <= reorder_level")->fetch_assoc()['count'];

// Potential profit
$potential_profit = $total_selling_value - $total_stock_value;

// Stock by Category
$category_stock = $conn->query("
    SELECT c.category_name, 
           COUNT(p.product_id) as product_count,
           SUM(p.quantity_in_stock) as total_quantity,
           SUM(p.quantity_in_stock * p.selling_price) as total_value
    FROM categories c
    LEFT JOIN products p ON c.category_id = p.category_id
    GROUP BY c.category_id
    ORDER BY total_value DESC
");

// Top Products by Value
$top_products_value = $conn->query("
    SELECT product_name, quantity_in_stock, selling_price,
           (quantity_in_stock * selling_price) as total_value
    FROM products
    ORDER BY total_value DESC
    LIMIT 10
");

// Low Stock Products
$low_stock_products = $conn->query("
    SELECT p.product_name, c.category_name, p.quantity_in_stock, p.reorder_level
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.quantity_in_stock <= p.reorder_level
    ORDER BY p.quantity_in_stock ASC
");

// Supplier Performance
$supplier_performance = $conn->query("
    SELECT s.supplier_name,
           COUNT(p.product_id) as product_count,
           SUM(p.quantity_in_stock) as total_stock,
           SUM(p.quantity_in_stock * p.selling_price) as stock_value
    FROM suppliers s
    LEFT JOIN products p ON s.supplier_id = p.supplier_id
    GROUP BY s.supplier_id
    ORDER BY stock_value DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Stock Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-card .subtext {
            color: #999;
            font-size: 12px;
            margin-top: 5px;
        }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        th {
            background-color: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background-color: #ecf0f1;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .warning {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .success {
            color: #27ae60;
            font-weight: bold;
        }
        
        .print-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin-bottom: 20px;
        }
        
        @media print {
            .nav, .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <?php include 'navigation.php'; ?>
    
    <div class="container">
        <button onclick="window.print()" class="print-btn">🖨️ Print Report</button>
        
        <h2 style="font-size: 24px; margin-bottom: 20px;">📊 Inventory Reports & Analytics</h2>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>TOTAL PRODUCTS</h3>
                <div class="value"><?php echo $total_products; ?></div>
                <div class="subtext">Unique items in inventory</div>
            </div>
            
            <div class="stat-card">
                <h3>STOCK VALUE (COST)</h3>
                <div class="value">shs.<?php echo number_format($total_stock_value, decimals: 2); ?></div>
                <div class="subtext">Total purchase value</div>
            </div>
            
            <div class="stat-card">
                <h3>STOCK VALUE (SELLING)</h3>
                <div class="value">shs.<?php echo number_format($total_selling_value, 2); ?></div>
                <div class="subtext">Potential sales value</div>
            </div>
            
            <div class="stat-card">
                <h3>POTENTIAL PROFIT</h3>
                <div class="value success">shs.<?php echo number_format($potential_profit, 2); ?></div>
                <div class="subtext"><?php echo $total_stock_value > 0 ? number_format(($potential_profit / $total_stock_value) * 100, 1) : 0; ?>% margin</div>
            </div>
            
            <div class="stat-card">
                <h3>LOW STOCK ALERTS</h3>
                <div class="value warning"><?php echo $low_stock_count; ?></div>
                <div class="subtext">Products need reordering</div>
            </div>
        </div>
        
        <div class="grid-2">
            <div class="card">
                <h2>📦 Stock by Category</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Products</th>
                            <th>Total Qty</th>
                            <th>Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $category_stock->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td><?php echo $row['product_count']; ?></td>
                                <td><?php echo $row['total_quantity']; ?></td>
                                <td>shs.<?php echo number_format($row['total_value'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card">
                <h2>📈 Top 10 Products by Value</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Stock</th>
                            <th>Price</th>
                            <th>Total Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $top_products_value->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo $row['quantity_in_stock']; ?></td>
                                <td>shs.<?php echo number_format($row['selling_price'], 2); ?></td>
                                <td>shs.<?php echo number_format($row['total_value'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="card">
            <h2>⚠️ Low Stock Products (Reorder Needed)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Current Stock</th>
                        <th>Reorder Level</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($low_stock_products->num_rows > 0): ?>
                        <?php while($row = $low_stock_products->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td class="warning"><?php echo $row['quantity_in_stock']; ?></td>
                                <td><?php echo $row['reorder_level']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #27ae60;">All products are well stocked! ✓</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="card">
            <h2>🏢 Supplier Performance</h2>
            <table>
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Products</th>
                        <th>Total Stock</th>
                        <th>Stock Value</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $max_value = 0;
                    $suppliers = [];
                    while($row = $supplier_performance->fetch_assoc()) {
                        $suppliers[] = $row;
                        if ($row['stock_value'] > $max_value) {
                            $max_value = $row['stock_value'];
                        }
                    }
                    
                    foreach($suppliers as $row): 
                        $percentage = $max_value > 0 ? ($row['stock_value'] / $max_value) * 100 : 0;
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                            <td><?php echo $row['product_count']; ?></td>
                            <td><?php echo $row['total_stock']; ?></td>
                            <td>shs.<?php echo number_format($row['stock_value'], 2); ?></td>
                            <td>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>