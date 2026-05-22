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
    // Get current schedule details
    $query = "SELECT * FROM replacement_schedule WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $schedule = $result->fetch_assoc();
        
        // Update the schedule
        $today = date('Y-m-d');
        $next_replacement_date = date('Y-m-d', strtotime($today . ' + ' . $schedule['replacement_interval'] . ' days'));
        
        // Simply update the current record
        $update_query = "UPDATE replacement_schedule 
                        SET status = 'completed',
                            last_replacement_date = ?,
                            next_replacement_date = ?
                        WHERE id = ?";
        
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ssi", $today, $next_replacement_date, $id);
        
        if ($update_stmt->execute()) {
            header('Location: schedule.php?completed=1');
        } else {
            header('Location: schedule.php?error=1');
        }
    } else {
        header('Location: schedule.php?error=1');
    }
} else {
    header('Location: schedule.php');
}

$conn->close();
?> 