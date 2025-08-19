<?php
// Import necessary classes and functions
require_once '../models/Admin.php';
require_once '../includes/conf.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
session_start();

// Check if the admin_id and token are set in session
if (isset($_SESSION['admin_id']) && isset($_SESSION['token'])) {
    $admin_id = $_SESSION['admin_id'];
    $token = $_SESSION['token'];
    
} else {
    header("Location: ../admin/logout.php");
    exit;
}

// Secret key for JWT verification
try {
    // Decode the JWT token
    $decoded = JWT::decode($token, new Key($secret_key, 'HS256'));
    
    // Verify token and admin_id
    if ($decoded->id !== $admin_id) {
        header("Location: ../admin/logout.php");
        exit;
    }

    // Optionally check token expiration
    $current_time = time();
    if ($decoded->exp < $current_time) {
        header("Location: ../admin/logout.php");
        exit;
    }
} catch (Exception $e) {
    // Log the error message for debugging purposes
    error_log("JWT decoding error: " . $e->getMessage());

    // Redirect to logout on error
    header("Location: ../admin/logout.php");
    exit;
}
?>