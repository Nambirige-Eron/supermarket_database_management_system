<?php
require_once 'auth.php';
requireLogin();

$message = '';
$error = '';

// Handle add supplier
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_supplier'])) {
    $supplier_name = $conn->real_escape_string($_POST['supplier_name']);
    $contact_person = $conn->real_escape_string($_POST['contact_person']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $email = $conn->real_escape_string($_POST['email']);
    $address = $conn->real_escape_string($_POST['address']);
    
    $sql = "INSERT INTO suppliers (supplier_name, contact_person, phone, email, address) 
            VALUES ('$supplier_name', '$contact_person', '$phone', '$email', '$address')";
    if ($conn->query($sql)) {
        $message = "Supplier added successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Handle delete supplier
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $check = $conn->query("SELECT COUNT(*) as count FROM products WHERE supplier_id = $id")->fetch_assoc();
    if ($check['count'] > 0) {
        $error = "Cannot delete supplier with existing products!";
    } else {
        $conn->query("DELETE FROM suppliers WHERE supplier_id = $id");
        $message = "Supplier deleted successfully!";
    }
}

// Handle edit supplier
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_supplier'])) {
    $id = intval($_POST['supplier_id']);
    $supplier_name = $conn->real_escape_string($_POST['supplier_name']);
    $contact_person = $conn->real_escape_string($_POST['contact_person']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $email = $conn->real_escape_string($_POST['email']);
    $address = $conn->real_escape_string($_POST['address']);
    
    $sql = "UPDATE suppliers SET supplier_name='$supplier_name', contact_person='$contact_person', 
            phone='$phone', email='$email', address='$address' WHERE supplier_id=$id";
    if ($conn->query($sql)) {
        $message = "Supplier updated successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Get all suppliers with product count
$query = "SELECT s.*, COUNT(p.product_id) as product_count 
          FROM suppliers s 
          LEFT JOIN products p ON s.supplier_id = p.supplier_id 
          GROUP BY s.supplier_id 
          ORDER BY s.supplier_name";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppliers - Stock Management</title>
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
        
        .grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
        }
        
        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: #333;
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
        
        input, textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            resize: vertical;
            min-height: 60px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            margin-right: 5px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-edit {
            background-color: #3498db;
            color: white;
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .btn-delete {
            background-color: #e74c3c;
            color: white;
            padding: 6px 12px;
            font-size: 12px;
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
            background-color: #667eea;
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
    </style>
    <script>
        function confirmDelete(id, name) {
            if (confirm('Are you sure you want to delete "' + name + '"?')) {
                window.location.href = 'suppliers.php?delete=' + id;
            }
        }
        
        function editSupplier(id, name, contact, phone, email, address) {
            document.getElementById('supplier_id').value = id;
            document.getElementById('supplier_name').value = name;
            document.getElementById('contact_person').value = contact;
            document.getElementById('phone').value = phone;
            document.getElementById('email').value = email;
            document.getElementById('address').value = address;
            document.getElementById('form_title').innerText = 'Edit Supplier';
            document.getElementById('submit_btn').name = 'edit_supplier';
            document.getElementById('submit_btn').value = 'Update Supplier';
        }
        
        function resetForm() {
            document.getElementById('supplier_id').value = '';
            document.getElementById('supplier_name').value = '';
            document.getElementById('contact_person').value = '';
            document.getElementById('phone').value = '';
            document.getElementById('email').value = '';
            document.getElementById('address').value = '';
            document.getElementById('form_title').innerText = 'Add New Supplier';
            document.getElementById('submit_btn').name = 'add_supplier';
            document.getElementById('submit_btn').value = 'Add Supplier';
        }
    </script>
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
        
        <div class="grid">
            <div class="card">
                <h2 id="form_title">Add New Supplier</h2>
                <form method="POST" action="">
                    <input type="hidden" id="supplier_id" name="supplier_id">
                    
                    <div class="form-group">
                        <label>Supplier Name *</label>
                        <input type="text" id="supplier_name" name="supplier_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Contact Person</label>
                        <input type="text" id="contact_person" name="contact_person">
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" id="phone" name="phone">
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label>Address</label>
                        <textarea id="address" name="address"></textarea>
                    </div>
                    
                    <button type="submit" id="submit_btn" name="add_supplier" class="btn btn-primary">Add Supplier</button>
                    <button type="button" onclick="resetForm()" class="btn" style="background-color: #95a5a6; color: white;">Reset</button>
                </form>
            </div>
            
            <div class="card">
                <h2>Suppliers List</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Supplier Name</th>
                            <th>Contact Person</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Products</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['supplier_id']; ?></td>
                                <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['contact_person']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><span class="badge"><?php echo $row['product_count']; ?></span></td>
                                <td>
                                    <a href="javascript:void(0);" 
                                       onclick="editSupplier(<?php echo $row['supplier_id']; ?>, '<?php echo addslashes($row['supplier_name']); ?>', '<?php echo addslashes($row['contact_person']); ?>', '<?php echo addslashes($row['phone']); ?>', '<?php echo addslashes($row['email']); ?>', '<?php echo addslashes($row['address']); ?>')" 
                                       class="btn btn-edit">Edit</a>
                                    <button onclick="confirmDelete(<?php echo $row['supplier_id']; ?>, '<?php echo addslashes($row['supplier_name']); ?>')" 
                                            class="btn btn-delete">Delete</button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>