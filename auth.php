<?php
/**
 * Authentication & Authorization Functions
 * 
 * Handles user login, logout, session management,
 * and role-based access control
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user has specific role
 * @param string $role
 * @return bool
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    return $_SESSION['role'] === $role;
}

/**
 * Check if user is admin or manager
 * @return bool
 */
function isAdminOrManager() {
    return hasRole('admin') || hasRole('manager');
}

/**
 * Require user to be logged in (redirect to login if not)
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit;
    }
}

/**
 * Require user to have specific role
 * @param string $role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        $_SESSION['error'] = "You don't have permission to access this page.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Require user to be admin or manager
 */
function requireAdminOrManager() {
    requireLogin();
    if (!isAdminOrManager()) {
        $_SESSION['error'] = "You don't have permission to access this page.";
        header("Location: index.php");
        exit;
    }
}

/**
 * Login user with username and password
 * @param string $username
 * @param string $password
 * @return bool
 */
function loginUser($username, $password) {
    global $conn;
    
    $username = $conn->real_escape_string($username);
    
    $query = "SELECT * FROM users WHERE username = '$username' AND is_active = 1";
    $result = $conn->query($query);
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            
            // Update last login
            $user_id = $user['user_id'];
            $conn->query("UPDATE users SET last_login = NOW() WHERE user_id = $user_id");
            
            return true;
        }
    }
    
    return false;
}

/**
 * Logout current user
 */
function logoutUser() {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

/**
 * Register new user (admin only)
 * @param string $username
 * @param string $email
 * @param string $password
 * @param string $full_name
 * @param string $role
 * @return bool
 */
function registerUser($username, $email, $password, $full_name, $role = 'staff') {
    global $conn;
    
    $username = $conn->real_escape_string($username);
    $email = $conn->real_escape_string($email);
    $full_name = $conn->real_escape_string($full_name);
    $role = $conn->real_escape_string($role);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if username or email already exists
    $check = $conn->query("SELECT * FROM users WHERE username = '$username' OR email = '$email'");
    if ($check->num_rows > 0) {
        return false;
    }
    
    $sql = "INSERT INTO users (username, email, password, full_name, role) 
            VALUES ('$username', '$email', '$hashed_password', '$full_name', '$role')";
    
    return $conn->query($sql);
}

/**
 * Get current logged-in user info
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Get HTML for role badge
 * @param string $role
 * @return string
 */
function getRoleBadge($role) {
    $badges = [
        'admin' => '<span style="background-color: #e74c3c; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">ADMIN</span>',
        'manager' => '<span style="background-color: #f39c12; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">MANAGER</span>',
        'staff' => '<span style="background-color: #3498db; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">STAFF</span>'
    ];
    
    return $badges[$role] ?? '';
}
?>