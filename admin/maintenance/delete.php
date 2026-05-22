<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: /auth/login.php');
    exit();
}

$conn = connectDB();

// Get the schedule ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id) {
    // Delete the record
    $query = "DELETE FROM replacement_schedule WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header('Location: schedule.php?deleted=1');
    } else {
        header('Location: schedule.php?error=1');
    }
} else {
    header('Location: schedule.php');
}

$conn->close();
?>