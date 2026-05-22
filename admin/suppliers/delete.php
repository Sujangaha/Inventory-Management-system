<?php
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';
$conn = connectDB();
// Check if user is logged in and is admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

// Check if supplier ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Invalid supplier ID";
    header('Location: index.php');
    exit();
}

$supplier_id = intval($_GET['id']);

try {
    // Begin transaction
    $pdo->beginTransaction();
    
    // First, check if the supplier exists
    $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->execute([$supplier_id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception("Supplier not found");
    }
    
    // Delete from product_suppliers first (due to foreign key constraint)
    $stmt = $pdo->prepare("DELETE FROM product_suppliers WHERE supplier_id = ?");
    $stmt->execute([$supplier_id]);
    
    // Then delete the supplier
    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
    $stmt->execute([$supplier_id]);
    
    // Commit transaction
    $pdo->commit();
    
    $_SESSION['success'] = "Supplier deleted successfully";
    header('Location: index.php');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    
    $_SESSION['error'] = "Error deleting supplier: " . $e->getMessage();
    header('Location: index.php');
    exit();
}
?>