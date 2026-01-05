<?php
/**
 * Add Product Page
 * 
 * Form to add new products to inventory
 * Restricted to admin and manager roles
 */

require_once 'auth.php';
requireAdminOrManager();

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name = $conn->real_escape_string($_POST['product_name']);
    $category_id = intval($_POST['category_id']);
    $supplier_id = intval($_POST['supplier_id']);
    $barcode = $conn->real_escape_string($_POST['barcode']);
    $unit_price = floatval($_POST['unit_price']);
    $selling_price = floatval($_POST['selling_price']);
    $quantity = intval($_POST['quantity']);
    $reorder_level = intval($_POST['reorder_level']);
    $unit = $conn->real_escape_string($_POST['unit']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $sql = "INSERT INTO products (product_name, category_id, supplier_id, barcode, unit_price, selling_price, quantity_in_stock, reorder_level, unit, description) 
            VALUES ('$product_name', $category_id, $supplier_id, '$barcode', $unit_price, $selling_price, $quantity, $reorder_level, '$unit', '$description')";
    
    if ($conn->query($sql)) {
        $product_id = $conn->insert_id;
        
        // Record initial stock transaction
        $conn->query("INSERT INTO stock_transactions (product_id, transaction_type, quantity, notes, user_name) 
                     VALUES ($product_id, 'IN', $quantity, 'Initial stock', '{$_SESSION['username']}')");
        
        $message = "Product added successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Get categories and suppliers
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY supplier_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Stock Management</title>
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
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: #333;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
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
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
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
        <div class="card">
            <h2>Add New Product</h2>
            
            <?php if ($message): ?>
                <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="product_name" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">Select Category</option>
                            <?php while($cat = $categories->fetch_assoc()): ?>
                                <option value="<?php echo $cat['category_id']; ?>">
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Supplier *</label>
                        <select name="supplier_id" required>
                            <option value="">Select Supplier</option>
                            <?php while($sup = $suppliers->fetch_assoc()): ?>
                                <option value="<?php echo $sup['supplier_id']; ?>">
                                    <?php echo htmlspecialchars($sup['supplier_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Barcode *</label>
                    <input type="text" name="barcode" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Unit Price (shs.) *</label>
                        <input type="number" step="0.01" name="unit_price" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Selling Price (shs.) *</label>
                        <input type="number" step="0.01" name="selling_price" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Initial Quantity *</label>
                        <input type="number" name="quantity" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Reorder Level *</label>
                        <input type="number" name="reorder_level" value="10" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Unit *</label>
                    <select name="unit" required>
                        <option value="pieces">Pieces</option>
                        <option value="bottles">Bottles</option>
                        <option value="cartons">Cartons</option>
                        <option value="cans">Cans</option>
                        <option value="bags">Bags</option>
                        <option value="loaves">Loaves</option>
                        <option value="boxes">Boxes</option>
                        <option value="kg">Kilograms</option>
                        <option value="liters">Liters</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"></textarea>
                </div>
                
                <button type="submit" class="btn-submit">Add Product</button>
            </form>
        </div>
    </div>
</body>
</html>