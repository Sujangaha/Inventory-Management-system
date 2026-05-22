<!-- admin/categories/delete.php -->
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

// Check if category has products
$check_query = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
$check_stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($check_stmt, "i", $id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);
$product_count = mysqli_fetch_assoc($check_result)['count'];

if ($product_count > 0) {
    $_SESSION['message'] = 'Cannot delete category that contains products!';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

// Delete the category
$delete_query = "DELETE FROM categories WHERE id = ?";
$delete_stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($delete_stmt, "i", $id);

if (mysqli_stmt_execute($delete_stmt)) {
    $_SESSION['message'] = 'Category deleted successfully!';
    $_SESSION['message_type'] = 'success';
} else {
    $_SESSION['message'] = 'Error deleting category!';
    $_SESSION['message_type'] = 'danger';
}

header('Location: index.php');
exit();
?>