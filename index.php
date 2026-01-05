<?php
require_once 'auth.php';
requireLogin();

// Get statistics
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$low_stock = $conn->query("SELECT COUNT(*) as count FROM products WHERE quantity_in_stock <= reorder_level")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'];
$total_value = $conn->query("SELECT COALESCE(SUM(quantity_in_stock * selling_price),0) as total FROM products")->fetch_assoc()['total'];

// Get sales data for today
$today_sales = $conn->query("
    SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total 
    FROM sales 
    WHERE DATE(sale_date) = CURDATE()
")->fetch_assoc();

// Get low stock products
$low_stock_query = "
    SELECT p.product_name, p.quantity_in_stock, p.reorder_level, c.category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.category_id 
    WHERE p.quantity_in_stock <= p.reorder_level 
    ORDER BY p.quantity_in_stock ASC 
    LIMIT 10
";
$low_stock_result = $conn->query($low_stock_query);

// Chart Data: Sales by category
$category_sales = $conn->query("
    SELECT c.category_name, 
           COALESCE(SUM(p.quantity_in_stock * p.selling_price),0) as total_value
    FROM categories c
    LEFT JOIN products p ON c.category_id = p.category_id
    GROUP BY c.category_id
    ORDER BY total_value DESC
    LIMIT 8
");

$category_labels = [];
$category_values = [];
while($row = $category_sales->fetch_assoc()) {
    $category_labels[] = $row['category_name'];
    $category_values[] = $row['total_value'];
}
if (empty($category_labels)) {
    $category_labels = ['No Data'];
    $category_values = [0];
}

// Chart Data: Stock levels
$stock_levels = $conn->query("
    SELECT 
        COALESCE(SUM(CASE WHEN quantity_in_stock = 0 THEN 1 ELSE 0 END),0) as out_of_stock,
        COALESCE(SUM(CASE WHEN quantity_in_stock > 0 AND quantity_in_stock <= reorder_level THEN 1 ELSE 0 END),0) as low_stock,
        COALESCE(SUM(CASE WHEN quantity_in_stock > reorder_level THEN 1 ELSE 0 END),0) as in_stock
    FROM products
")->fetch_assoc();

// Chart Data: Last 7 days sales
$daily_sales = $conn->query("
    SELECT DATE(sale_date) as sale_day, 
           COUNT(*) as sales_count, 
           COALESCE(SUM(total_amount),0) as daily_total
    FROM sales
    WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(sale_date)
    ORDER BY sale_day
");

$sales_dates = [];
$sales_totals = [];
while($row = $daily_sales->fetch_assoc()) {
    $sales_dates[] = date('M d', strtotime($row['sale_day']));
    $sales_totals[] = $row['daily_total'];
}
if (empty($sales_dates)) {
    $sales_dates = ['No Sales'];
    $sales_totals = [0];
}

// Chart Data: Top products
$top_products = $conn->query("
    SELECT product_name, quantity_in_stock, selling_price,
           (quantity_in_stock * selling_price) as stock_value
    FROM products
    ORDER BY stock_value DESC
    LIMIT 5
");

$product_names = [];
$product_values = [];
while($row = $top_products->fetch_assoc()) {
    $product_names[] = substr($row['product_name'], 0, 20);
    $product_values[] = $row['stock_value'];
}
if (empty($product_names)) {
    $product_names = ['No Products'];
    $product_values = [0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - Stock Management</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',Tahoma,Verdana,sans-serif;background:#f5f5f5}
.container{max-width:1400px;margin:auto;padding:20px}

/* stats */
.stats-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-bottom:25px;
}
.stat-card{
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
}
.stat-card h3{font-size:13px;color:#666;margin-bottom:10px}
.stat-card .value{font-size:30px;font-weight:bold;color:#667eea}
.warning{color:#e74c3c;font-weight:bold}

/* charts */
.charts-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(380px,1fr)); /* smaller */
    gap:15px;
    margin-bottom:25px;
}
.chart-card{
    background:#fff;
    padding:15px; /* reduced */
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
}
.chart-card h3{
    font-size:16px;
    margin-bottom:8px; /* reduced */
}
.chart-container{
    position:relative;
    height:220px; /* REDUCED HEIGHT */
}

/* table */
.alert-card{
    background:#fff;
    padding:20px;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,.1);
}
table{width:100%;border-collapse:collapse}
th{background:#667eea;color:#fff;padding:10px}
td{padding:10px;border-bottom:1px solid #eee}
</style>
</head>

<body>
<?php include 'navigation.php'; ?>

<div class="container">

<div class="stats-grid">
    <div class="stat-card"><h3>Total Products</h3><div class="value"><?= $total_products ?></div></div>
    <div class="stat-card"><h3>Low Stock</h3><div class="value warning"><?= $low_stock ?></div></div>
    <div class="stat-card"><h3>Categories</h3><div class="value"><?= $total_categories ?></div></div>
    <div class="stat-card"><h3>Stock Value</h3><div class="value">shs.<?= number_format($total_value) ?></div></div>
    <div class="stat-card"><h3>Today's Sales</h3><div class="value"><?= $today_sales['count'] ?></div></div>
</div>

<div class="charts-grid">
    <div class="chart-card"><h3>Stock Value by Category</h3><div class="chart-container"><canvas id="categoryChart"></canvas></div></div>
    <div class="chart-card"><h3>Stock Status</h3><div class="chart-container"><canvas id="stockStatusChart"></canvas></div></div>
    <div class="chart-card"><h3>Sales Trend</h3><div class="chart-container"><canvas id="salesTrendChart"></canvas></div></div>
    <div class="chart-card"><h3>Top Products</h3><div class="chart-container"><canvas id="topProductsChart"></canvas></div></div>
</div>

<div class="alert-card">
<table>
<tr><th>Product</th><th>Category</th><th>Stock</th><th>Reorder</th></tr>
<?php while($row=$low_stock_result->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($row['product_name']) ?></td>
<td><?= htmlspecialchars($row['category_name'] ?? 'N/A') ?></td>
<td class="warning"><?= $row['quantity_in_stock'] ?></td>
<td><?= $row['reorder_level'] ?></td>
</tr>
<?php endwhile; ?>
</table>
</div>

</div>

<script>
document.addEventListener("DOMContentLoaded",function(){

new Chart(categoryChart,{
type:'bar',
data:{labels:<?= json_encode($category_labels) ?>,
datasets:[{data:<?= json_encode($category_values) ?>,backgroundColor:'#667eea'}]},
options:{responsive:true,maintainAspectRatio:false}
});

new Chart(stockStatusChart,{
type:'doughnut',
data:{labels:['In Stock','Low Stock','Out'],
datasets:[{data:[
<?= $stock_levels['in_stock'] ?>,
<?= $stock_levels['low_stock'] ?>,
<?= $stock_levels['out_of_stock'] ?>
],backgroundColor:['#27ae60','#f39c12','#e74c3c']}]}
});

new Chart(salesTrendChart,{
type:'line',
data:{labels:<?= json_encode($sales_dates) ?>,
datasets:[{data:<?= json_encode($sales_totals) ?>,borderColor:'#667eea',fill:true,tension:.4}]}
});

new Chart(topProductsChart,{
type:'bar',
data:{labels:<?= json_encode($product_names) ?>,
datasets:[{data:<?= json_encode($product_values) ?>,backgroundColor:'#764ba2'}]},
options:{indexAxis:'y'}
});

});
</script>

</body>
</html>
