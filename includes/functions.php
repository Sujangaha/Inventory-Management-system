<?php
// includes/functions.php
// session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Redirect user
function redirect($path) {
    header("Location: $path");
    exit();
}

// Display success message
function showSuccess($message) {
    return "<div class='alert alert-success'>$message</div>";
}

// Display error message
function showError($message) {
    return "<div class='alert alert-danger'>$message</div>";
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Format price
function formatPrice($price) {
    return '$' . number_format($price, 2);
}

function getStatusClass($status) {
    switch (strtolower($status)) {
        case 'pending':
            return 'warning';
        case 'processing':
            return 'info';
        case 'completed':
            return 'success';
        case 'cancelled':
            return 'danger';
        default:
            return 'secondary';
    }
}