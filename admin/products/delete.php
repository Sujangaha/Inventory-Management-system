<!--admin/products/delete.php -->
<?php
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';
$conn = connectDB();
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: /auth/login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// First, get the product details to delete the image if exists
$query = "SELECT image FROM products WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    $_SESSION['message'] = 'Product not found!';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

// Check if product exists in any orders
$check_orders_query = "SELECT COUNT(*) as count FROM order_items WHERE product_id = ?";
$check_stmt = mysqli_prepare($conn, $check_orders_query);
mysqli_stmt_bind_param($check_stmt, "i", $id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);
$order_count = mysqli_fetch_assoc($check_result)['count'];

if ($order_count > 0) {
    $_SESSION['message'] = 'Cannot delete product as it exists in orders!';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

// Delete product dependencies first to satisfy foreign keys
mysqli_begin_transaction($conn);

try {
    $delete_suppliers_query = "DELETE FROM product_suppliers WHERE product_id = ?";
    $delete_suppliers_stmt = mysqli_prepare($conn, $delete_suppliers_query);
    mysqli_stmt_bind_param($delete_suppliers_stmt, "i", $id);
    mysqli_stmt_execute($delete_suppliers_stmt);

    // Delete the product
    $delete_query = "DELETE FROM products WHERE id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($delete_stmt, "i", $id);
    mysqli_stmt_execute($delete_stmt);

    mysqli_commit($conn);

    // Delete the image file if exists
    if ($product['image'] && file_exists('../../uploads/products/' . $product['image'])) {
        unlink('../../uploads/products/' . $product['image']);
    }

    $_SESSION['message'] = 'Product deleted successfully!';
    $_SESSION['message_type'] = 'success';
} catch (Exception $e) {
    mysqli_rollback($conn);
    $_SESSION['message'] = 'Error deleting product!';
    $_SESSION['message_type'] = 'danger';
}

header('Location: index.php');
exit();
?>