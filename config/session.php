<?php
// Session configuration
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user has specific role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        // Determine the correct login path based on current directory
        if (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
            $loginPath = '../auth/login.php';
        } elseif (strpos($_SERVER['REQUEST_URI'], '/auth/') !== false) {
            $loginPath = 'login.php';
        } else {
            $loginPath = 'auth/login.php';
        }
        header('Location: ' . $loginPath);
        exit();
    }
}

// Require specific role
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        // Determine the correct index path based on current directory
        $indexPath = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? '../index.php' : 'index.php';
        header('Location: ' . $indexPath);
        exit();
    }
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user role
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

// Get current username
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

// Get current full name
function getCurrentFullName() {
    return $_SESSION['full_name'] ?? null;
}

// Logout function
function logout() {
    session_unset();
    session_destroy();
    // Determine the correct login path based on current directory
    if (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) {
        $loginPath = '../auth/login.php';
    } elseif (strpos($_SERVER['REQUEST_URI'], '/auth/') !== false) {
        $loginPath = 'login.php';
    } else {
        $loginPath = 'auth/login.php';
    }
    header('Location: ' . $loginPath);
    exit();
}
?>

