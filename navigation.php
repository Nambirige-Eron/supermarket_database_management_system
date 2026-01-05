<?php
// This file should be included after auth.php
if (!function_exists('isLoggedIn')) {
    die('Authentication required');
}
?>

<style>
    .header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .user-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .user-info span {
        font-size: 14px;
    }
    
    .btn-logout {
        background-color: rgba(255,255,255,0.2);
        color: white;
        padding: 8px 15px;
        border: 1px solid white;
        border-radius: 5px;
        text-decoration: none;
        font-size: 14px;
        transition: all 0.3s;
    }
    
    .btn-logout:hover {
        background-color: white;
        color: #667eea;
    }
    
    .nav {
        background-color: #fff;
        padding: 15px 20px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    
    .nav a {
        text-decoration: none;
        color: #667eea;
        padding: 10px 20px;
        margin-right: 10px;
        border-radius: 5px;
        font-weight: 500;
        transition: all 0.3s;
    }
    
    .nav a:hover {
        background-color: #667eea;
        color: white;
    }
</style>

<div class="header">
    <div class="header-content">
        <h1>🛒 Supermarket Stock Management System</h1>
        <div class="user-info">
            <span>👤 <?php echo $_SESSION['full_name']; ?></span>
            <?php echo getRoleBadge($_SESSION['role']); ?>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</div>

<div class="nav">
    <a href="index.php">Dashboard</a>
    <a href="products.php">Products</a>
    <?php if (isAdminOrManager()): ?>
        <a href="add_product.php">Add Product</a>
    <?php endif; ?>
    <a href="sales.php">Sales</a>
    <a href="categories.php">Categories</a>
    <a href="suppliers.php">Suppliers</a>
    <a href="transactions.php">Transactions</a>
    <a href="reports.php">Reports</a>
    <?php if (hasRole('admin')): ?>
        <a href="users.php">Users</a>
    <?php endif; ?>
</div>