<?php
require_once 'auth.php';
requireAdminOrManager();

$message = '';
$error = '';

// Get product ID
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id == 0) {
    header("Location: products.php");
    exit;
}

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
    
    // Get old quantity
    $old_qty_result = $conn->query("SELECT quantity_in_stock FROM products WHERE product_id = $product_id");
    $old_qty = $old_qty_result->fetch_assoc()['quantity_in_stock'];
    
    $sql = "UPDATE products SET 
            product_name='$product_name', 
            category_id=$category_id, 
            supplier_id=$supplier_id, 
            barcode='$barcode', 
            unit_price=$unit_price, 
            selling_price=$selling_price, 
            quantity_in_stock=$quantity, 
            reorder_level=$reorder_level, 
            unit='$unit', 
            description='$description' 
            WHERE product_id=$product_id";
    
    if ($conn->query($sql)) {
        // If quantity changed, record adjustment transaction
        if ($old_qty != $quantity) {
            $diff = $quantity - $old_qty;
            $trans_type = $diff > 0 ? 'IN' : 'OUT';
            $abs_diff = abs($diff);
            $conn->query("INSERT INTO stock_transactions (product_id, transaction_type, quantity, notes, user_name) 
                         VALUES ($product_id, '$trans_type', $abs_diff, 'Stock adjustment via edit', '{$_SESSION['username']}')");
        }
        
        $message = "Product updated successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Get product details
$product = $conn->query("SELECT * FROM products WHERE product_id = $product_id")->fetch_assoc();

if (!$product) {
    header("Location: products.php");
    exit;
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
    <title>Edit Product - Stock Management</title>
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
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.3s;
            margin-right: 10px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-cancel {
            background-color: #95a5a6;
            color: white;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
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
            <h2>Edit Product</h2>
            
            <?php if ($message): ?>
                <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">Select Category</option>
                            <?php while($cat = $categories->fetch_assoc()): ?>
                                <option value="<?php echo $cat['category_id']; ?>" 
                                        <?php echo $cat['category_id'] == $product['category_id'] ? 'selected' : ''; ?>>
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
                                <option value="<?php echo $sup['supplier_id']; ?>" 
                                        <?php echo $sup['supplier_id'] == $product['supplier_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sup['supplier_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Barcode *</label>
                    <input type="text" name="barcode" value="<?php echo htmlspecialchars($product['barcode']); ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Unit Price (shs.) *</label>
                        <input type="number" step="0.01" name="unit_price" value="<?php echo $product['unit_price']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Selling Price (shs.) *</label>
                        <input type="number" step="0.01" name="selling_price" value="<?php echo $product['selling_price']; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity in Stock *</label>
                        <input type="number" name="quantity" value="<?php echo $product['quantity_in_stock']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Reorder Level *</label>
                        <input type="number" name="reorder_level" value="<?php echo $product['reorder_level']; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Unit *</label>
                    <select name="unit" required>
                        <option value="pieces" <?php echo $product['unit'] == 'pieces' ? 'selected' : ''; ?>>Pieces</option>
                        <option value="bottles" <?php echo $product['unit'] == 'bottles' ? 'selected' : ''; ?>>Bottles</option>
                        <option value="cartons" <?php echo $product['unit'] == 'cartons' ? 'selected' : ''; ?>>Cartons</option>
                        <option value="cans" <?php echo $product['unit'] == 'cans' ? 'selected' : ''; ?>>Cans</option>
                        <option value="bags" <?php echo $product['unit'] == 'bags' ? 'selected' : ''; ?>>Bags</option>
                        <option value="loaves" <?php echo $product['unit'] == 'loaves' ? 'selected' : ''; ?>>Loaves</option>
                        <option value="boxes" <?php echo $product['unit'] == 'boxes' ? 'selected' : ''; ?>>Boxes</option>
                        <option value="kg" <?php echo $product['unit'] == 'kg' ? 'selected' : ''; ?>>Kilograms</option>
                        <option value="liters" <?php echo $product['unit'] == 'liters' ? 'selected' : ''; ?>>Liters</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-submit">Update Product</button>
                <a href="products.php" class="btn btn-cancel">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>