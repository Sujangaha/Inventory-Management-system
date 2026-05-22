<?php
require_once '../includes/functions.php';
session_start(); // Start the session
// Destroy the session to log the user out
session_unset(); // Unset all session variables
session_destroy(); // Destroy the session

// Redirect to the login page
redirect('../index.php');
exit();
?>
