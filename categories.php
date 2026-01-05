<?php
require_once 'auth.php';
requireLogin();

$message = '';
$error = '';

// Handle add category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $category_name = $conn->real_escape_string($_POST['category_name']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $sql = "INSERT INTO categories (category_name, description) VALUES ('$category_name', '$description')";
    if ($conn->query($sql)) {
        $message = "Category added successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Handle delete category
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $check = $conn->query("SELECT COUNT(*) as count FROM products WHERE category_id = $id")->fetch_assoc();
    if ($check['count'] > 0) {
        $error = "Cannot delete category with existing products!";
    } else {
        $conn->query("DELETE FROM categories WHERE category_id = $id");
        $message = "Category deleted successfully!";
    }
}

// Handle edit category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_category'])) {
    $id = intval($_POST['category_id']);
    $category_name = $conn->real_escape_string($_POST['category_name']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $sql = "UPDATE categories SET category_name='$category_name', description='$description' WHERE category_id=$id";
    if ($conn->query($sql)) {
        $message = "Category updated successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Get all categories with product count
$query = "SELECT c.*, COUNT(p.product_id) as product_count 
          FROM categories c 
          LEFT JOIN products p ON c.category_id = p.category_id 
          GROUP BY c.category_id 
          ORDER BY c.category_name";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Stock Management</title>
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
            min-height: 80px;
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
                window.location.href = 'categories.php?delete=' + id;
            }
        }
        
        function editCategory(id, name, description) {
            document.getElementById('category_id').value = id;
            document.getElementById('category_name').value = name;
            document.getElementById('description').value = description;
            document.getElementById('form_title').innerText = 'Edit Category';
            document.getElementById('submit_btn').name = 'edit_category';
            document.getElementById('submit_btn').value = 'Update Category';
        }
        
        function resetForm() {
            document.getElementById('category_id').value = '';
            document.getElementById('category_name').value = '';
            document.getElementById('description').value = '';
            document.getElementById('form_title').innerText = 'Add New Category';
            document.getElementById('submit_btn').name = 'add_category';
            document.getElementById('submit_btn').value = 'Add Category';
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
                <h2 id="form_title">Add New Category</h2>
                <form method="POST" action="">
                    <input type="hidden" id="category_id" name="category_id">
                    
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" id="category_name" name="category_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="description" name="description"></textarea>
                    </div>
                    
                    <button type="submit" id="submit_btn" name="add_category" class="btn btn-primary">Add Category</button>
                    <button type="button" onclick="resetForm()" class="btn" style="background-color: #95a5a6; color: white;">Reset</button>
                </form>
            </div>
            
            <div class="card">
                <h2>Categories List</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Products</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['category_id']; ?></td>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td><span class="badge"><?php echo $row['product_count']; ?></span></td>
                                <td>
                                    <a href="javascript:void(0);" 
                                       onclick="editCategory(<?php echo $row['category_id']; ?>, '<?php echo addslashes($row['category_name']); ?>', '<?php echo addslashes($row['description']); ?>')" 
                                       class="btn btn-edit">Edit</a>
                                    <button onclick="confirmDelete(<?php echo $row['category_id']; ?>, '<?php echo addslashes($row['category_name']); ?>')" 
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