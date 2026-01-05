<?php
require_once 'auth.php';
requireLogin();

$message = '';
$error = '';

// Handle new stock transaction
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_transaction'])) {
    $product_id = intval($_POST['product_id']);
    $transaction_type = $_POST['transaction_type'];
    $quantity = intval($_POST['quantity']);
    $notes = $conn->real_escape_string($_POST['notes']);
    $user_name = $conn->real_escape_string($_POST['user_name']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert transaction
        $sql = "INSERT INTO stock_transactions (product_id, transaction_type, quantity, notes, user_name) 
                VALUES ($product_id, '$transaction_type', $quantity, '$notes', '$user_name')";
        $conn->query($sql);
        
        // Update product quantity
        if ($transaction_type == 'IN') {
            $conn->query("UPDATE products SET quantity_in_stock = quantity_in_stock + $quantity WHERE product_id = $product_id");
        } elseif ($transaction_type == 'OUT') {
            $conn->query("UPDATE products SET quantity_in_stock = quantity_in_stock - $quantity WHERE product_id = $product_id");
        } elseif ($transaction_type == 'ADJUSTMENT') {
            // Adjustment can be positive or negative based on notes
            $conn->query("UPDATE products SET quantity_in_stock = $quantity WHERE product_id = $product_id");
        }
        
        $conn->commit();
        $message = "Transaction recorded successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}

// Get filter parameters
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_product = isset($_GET['product']) ? intval($_GET['product']) : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with filters
$where_clauses = [];
if ($filter_type) {
    $where_clauses[] = "st.transaction_type = '$filter_type'";
}
if ($filter_product) {
    $where_clauses[] = "st.product_id = $filter_product";
}
if ($date_from) {
    $where_clauses[] = "DATE(st.transaction_date) >= '$date_from'";
}
if ($date_to) {
    $where_clauses[] = "DATE(st.transaction_date) <= '$date_to'";
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$query = "SELECT st.*, p.product_name, p.barcode 
          FROM stock_transactions st 
          LEFT JOIN products p ON st.product_id = p.product_id 
          $where_sql
          ORDER BY st.transaction_date DESC 
          LIMIT 100";
$result = $conn->query($query);

// Get products for dropdown
$products = $conn->query("SELECT product_id, product_name FROM products ORDER BY product_name");
$products_dropdown = $conn->query("SELECT product_id, product_name FROM products ORDER BY product_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Stock Management</title>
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
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-filter {
            background-color: #3498db;
            color: white;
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
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-in {
            background-color: #d4edda;
            color: #155724;
        }
        
        .badge-out {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .badge-adjustment {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <?php include 'navigation.php'; ?>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Add Stock Transaction</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Product *</label>
                        <select name="product_id" required>
                            <option value="">Select Product</option>
                            <?php while($p = $products->fetch_assoc()): ?>
                                <option value="<?php echo $p['product_id']; ?>">
                                    <?php echo htmlspecialchars($p['product_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Transaction Type *</label>
                        <select name="transaction_type" required>
                            <option value="IN">Stock In</option>
                            <option value="OUT">Stock Out</option>
                            <option value="ADJUSTMENT">Adjustment</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantity *</label>
                        <input type="number" name="quantity" required>
                    </div>
                    
                    <div class="form-group">
                        <label>User Name *</label>
                        <input type="text" name="user_name" value="<?php echo $_SESSION['username']; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="2"></textarea>
                </div>
                
                <button type="submit" name="add_transaction" class="btn btn-primary">Add Transaction</button>
            </form>
        </div>
        
        <div class="card">
            <h2>Filter Transactions</h2>
            <form method="GET" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Transaction Type</label>
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="IN" <?php echo $filter_type == 'IN' ? 'selected' : ''; ?>>Stock In</option>
                            <option value="OUT" <?php echo $filter_type == 'OUT' ? 'selected' : ''; ?>>Stock Out</option>
                            <option value="ADJUSTMENT" <?php echo $filter_type == 'ADJUSTMENT' ? 'selected' : ''; ?>>Adjustment</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Product</label>
                        <select name="product">
                            <option value="">All Products</option>
                            <?php while($p = $products_dropdown->fetch_assoc()): ?>
                                <option value="<?php echo $p['product_id']; ?>" <?php echo $filter_product == $p['product_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['product_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Date From</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Date To</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-filter">Apply Filters</button>
                <a href="transactions.php" class="btn" style="background-color: #95a5a6; color: white; text-decoration: none;">Clear Filters</a>
            </form>
        </div>
        
        <div class="card">
            <h2>Transaction History (Last 100)</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date & Time</th>
                        <th>Product</th>
                        <th>Barcode</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>User</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['transaction_id']; ?></td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($row['transaction_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['barcode']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo strtolower($row['transaction_type']); ?>">
                                        <?php echo $row['transaction_type']; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['quantity']; ?></td>
                                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['notes']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">No transactions found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>