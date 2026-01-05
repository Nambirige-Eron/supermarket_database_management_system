<?php
require_once 'config.php';
require_once 'auth.php';
requireLogin();

$sale_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($sale_id == 0) {
    header("Location: sales.php");
    exit;
}

// Get sale details
$sale = $conn->query("SELECT * FROM sales WHERE sale_id = $sale_id")->fetch_assoc();

if (!$sale) {
    die("Receipt not found!");
}

// Get sale items
$items_query = "SELECT si.*, p.product_name, p.unit 
                FROM sale_items si 
                JOIN products p ON si.product_id = p.product_id 
                WHERE si.sale_id = $sale_id";
$items = $conn->query($items_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo $sale_id; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .receipt {
            max-width: 400px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border: 2px solid #333;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 12px;
        }
        
        .info-section {
            margin-bottom: 15px;
            font-size: 12px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 12px;
        }
        
        th {
            border-bottom: 1px solid #333;
            padding: 8px 4px;
            text-align: left;
        }
        
        td {
            padding: 8px 4px;
            border-bottom: 1px dashed #ccc;
        }
        
        .total-section {
            border-top: 2px solid #333;
            padding-top: 15px;
            margin-top: 15px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .grand-total {
            font-size: 18px;
            font-weight: bold;
            margin-top: 10px;
        }
        
        .footer {
            text-align: center;
            margin-top: 20px;
            border-top: 2px dashed #333;
            padding-top: 15px;
            font-size: 11px;
        }
        
        .no-print {
            text-align: center;
            margin-top: 20px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin: 0 5px;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-back {
            background-color: #95a5a6;
            color: white;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .no-print {
                display: none;
            }
            
            .receipt {
                border: none;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h1>🛒 SUPERMARKET</h1>
            <p>Stock Management System</p>
            <p>Thank You For Your Purchase!</p>
        </div>
        
        <div class="info-section">
            <div class="info-row">
                <span><strong>Receipt #:</strong></span>
                <span><?php echo str_pad($sale_id, 6, '0', STR_PAD_LEFT); ?></span>
            </div>
            <div class="info-row">
                <span><strong>Date:</strong></span>
                <span><?php echo date('Y-m-d H:i:s', strtotime($sale['sale_date'])); ?></span>
            </div>
            <div class="info-row">
                <span><strong>Cashier:</strong></span>
                <span><?php echo htmlspecialchars($sale['cashier']); ?></span>
            </div>
            <div class="info-row">
                <span><strong>Customer:</strong></span>
                <span><?php echo htmlspecialchars($sale['customer_name']); ?></span>
            </div>
            <?php if ($sale['customer_phone']): ?>
            <div class="info-row">
                <span><strong>Phone:</strong></span>
                <span><?php echo htmlspecialchars($sale['customer_phone']); ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php while($item = $items->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td>shs.<?php echo number_format($item['unit_price'], 2); ?></td>
                    <td>shs.<?php echo number_format($item['subtotal'], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        
        <div class="total-section">
            <div class="total-row grand-total">
                <span>TOTAL:</span>
                <span>shs.<?php echo number_format($sale['total_amount'], 2); ?></span>
            </div>
            <div class="info-row">
                <span><strong>Payment Method:</strong></span>
                <span><?php echo htmlspecialchars($sale['payment_method']); ?></span>
            </div>
        </div>
        
        <div class="footer">
            <p>*** Thank You! Come Again! ***</p>
            <p>For inquiries, please contact us</p>
            <p>www.supermarket.com</p>
        </div>
    </div>
    
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-print">🖨️ Print Receipt</button>
        <button onclick="location.href='sales.php'" class="btn btn-back">← Back to Sales</button>
    </div>
</body>
</html>