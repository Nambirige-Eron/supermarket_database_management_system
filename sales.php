<?php
require_once 'config.php';
require_once 'auth.php';
requireLogin();

$message = '';
$error = '';
$receipt_id = null;

// Handle sale submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_sale'])) {
    $customer_name = $conn->real_escape_string($_POST['customer_name']);
    $customer_phone = $conn->real_escape_string($_POST['customer_phone']);
    $payment_method = $conn->real_escape_string($_POST['payment_method']);
    $products = $_POST['products'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    
    if (empty($products)) {
        $error = "Please select at least one product!";
    } else {
        try {
            $conn->begin_transaction();
            
            $total_amount = 0;
            $sale_items = [];
            
            // Validate and calculate
            foreach ($products as $index => $product_id) {
                $product_id = intval($product_id);
                $quantity = intval($quantities[$index]);
                
                if ($quantity <= 0) continue;
                
                // Get product details
                $product = $conn->query("SELECT * FROM products WHERE product_id = $product_id")->fetch_assoc();
                
                if (!$product) {
                    throw new Exception("Product not found!");
                }
                
                if ($product['quantity_in_stock'] < $quantity) {
                    throw new Exception("Insufficient stock for {$product['product_name']}!");
                }
                
                $subtotal = $product['selling_price'] * $quantity;
                $total_amount += $subtotal;
                
                $sale_items[] = [
                    'product_id' => $product_id,
                    'product_name' => $product['product_name'],
                    'quantity' => $quantity,
                    'unit_price' => $product['selling_price'],
                    'subtotal' => $subtotal
                ];
                
                // Update stock
                $conn->query("UPDATE products SET quantity_in_stock = quantity_in_stock - $quantity WHERE product_id = $product_id");
                
                // Record transaction
                $conn->query("INSERT INTO stock_transactions (product_id, transaction_type, quantity, notes, user_name) 
                             VALUES ($product_id, 'OUT', $quantity, 'Sale to: $customer_name', '{$_SESSION['username']}')");
            }
            
            if (empty($sale_items)) {
                throw new Exception("No valid items to sell!");
            }
            
            // Create sale record
            $sale_sql = "INSERT INTO sales (customer_name, customer_phone, total_amount, payment_method, sale_date, cashier) 
                        VALUES ('$customer_name', '$customer_phone', $total_amount, '$payment_method', NOW(), '{$_SESSION['username']}')";
            $conn->query($sale_sql);
            $receipt_id = $conn->insert_id;
            
            // Save sale items
            foreach ($sale_items as $item) {
                $conn->query("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) 
                             VALUES ($receipt_id, {$item['product_id']}, {$item['quantity']}, {$item['unit_price']}, {$item['subtotal']})");
            }
            
            $conn->commit();
            $message = "Sale completed successfully! Receipt #$receipt_id";
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get all products for sale
$products_result = $conn->query("SELECT product_id, product_name, selling_price, quantity_in_stock, unit FROM products WHERE quantity_in_stock > 0 ORDER BY product_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales - Point of Sale</title>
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
            max-width: 1200px;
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
            margin-bottom: 20px;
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
        
        input, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .items-container {
            border: 2px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .item-row {
            display: grid;
            grid-template-columns: 3fr 1fr 1fr auto;
            gap: 10px;
            margin-bottom: 10px;
            align-items: end;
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
        
        .btn-add {
            background-color: #27ae60;
            color: white;
        }
        
        .btn-remove {
            background-color: #e74c3c;
            color: white;
            padding: 10px 15px;
        }
        
        .btn-print {
            background-color: #3498db;
            color: white;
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
        
        .total-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
            text-align: right;
        }
        
        @media print {
            body * {
                visibility: hidden;
            }
            #receipt, #receipt * {
                visibility: visible;
            }
            #receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
    </style>
    <script>
        let itemCount = 1;
        
        function addItem() {
            itemCount++;
            const container = document.getElementById('itemsContainer');
            const newRow = document.createElement('div');
            newRow.className = 'item-row';
            newRow.id = 'item-' + itemCount;
            newRow.innerHTML = `
                <div class="form-group">
                    <select name="products[]" required>
                        <option value="">Select Product</option>
                        <?php while($p = $products_result->fetch_assoc()): ?>
                            <option value="<?php echo $p['product_id']; ?>">
                                <?php echo htmlspecialchars($p['product_name']); ?> 
                                (shs.<?php echo number_format($p['selling_price'], 2); ?>) 
                                - Stock: <?php echo $p['quantity_in_stock']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <input type="number" name="quantities[]" min="1" value="1" required>
                </div>
                <button type="button" class="btn btn-remove" onclick="removeItem(${itemCount})">Remove</button>
            `;
            container.appendChild(newRow);
        }
        
        function removeItem(id) {
            const item = document.getElementById('item-' + id);
            if (item) {
                item.remove();
            }
        }
        
        function printReceipt() {
            window.print();
        }
    </script>
</head>
<body>
    <?php include 'navigation.php'; ?>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message success">
                <?php echo $message; ?>
                <button onclick="location.href='print_receipt.php?id=<?php echo $receipt_id; ?>'" class="btn btn-print" style="float: right;">
                    🖨️ Print Receipt
                </button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>🛒 Point of Sale</h2>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Customer Name *</label>
                        <input type="text" name="customer_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Customer Phone</label>
                        <input type="text" name="customer_phone">
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method *</label>
                        <select name="payment_method" required>
                            <option value="Cash">Cash</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Debit Card">Debit Card</option>
                            <option value="Mobile Money">Mobile Money</option>
                        </select>
                    </div>
                </div>
                
                <h3 style="margin-bottom: 15px;">Items to Sell</h3>
                <div class="items-container" id="itemsContainer">
                    <div class="item-row" id="item-1">
                        <div class="form-group">
                            <label>Product *</label>
                            <select name="products[]" required>
                                <option value="">Select Product</option>
                                <?php 
                                $products_result->data_seek(0);
                                while($p = $products_result->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $p['product_id']; ?>">
                                        <?php echo htmlspecialchars($p['product_name']); ?> 
                                        (shs.<?php echo number_format($p['selling_price'], 2); ?>) 
                                        - Stock: <?php echo $p['quantity_in_stock']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Quantity *</label>
                            <input type="number" name="quantities[]" min="1" value="1" required>
                        </div>
                        <div></div>
                    </div>
                </div>
                
                <button type="button" class="btn btn-add" onclick="addItem()">+ Add Item</button>
                
                <div class="total-section">
                    <button type="submit" name="process_sale" class="btn btn-primary" style="font-size: 16px; padding: 15px 30px;">
                        💳 Process Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>