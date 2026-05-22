<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/db.php';

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$conn = connectDB();

// Fetch low stock items (quantity <= 10)
$low_stock_sql = "SELECT p.*, c.name AS category_name 
                  FROM products p 
                  JOIN categories c ON p.category_id = c.id 
                  WHERE p.quantity <= 10 
                  ORDER BY p.quantity ASC";
$low_stock_result = $conn->query($low_stock_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Low Stock Items - Inventory Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>

    <div class="container">
        <h1>Low Stock Items</h1>
        
        <?php if ($low_stock_result->num_rows > 0): ?>
            <div class="alert alert-warning">
                <strong><?php echo $low_stock_result->num_rows; ?> products are running low on stock!</strong>
            </div>

            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Current Quantity</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $low_stock_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $product['id']; ?></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                            <td class="text-danger"><?php echo $product['quantity']; ?></td>
                            <td>
                                <a href="../products/edit.php?id=<?php echo $product['id']; ?>" class="btn btn-warning btn-sm">Restock</a>
                                <a href="../suppliers/index.php" class="btn btn-primary btn-sm">Order from Supplier</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-success">
                <strong>Great job!</strong> No products are running low on stock.
            </div>
        <?php endif; ?>
    </div>

    <?php include '../../includes/admin_footer.php'; ?>
    <script src="../assets/js/main.js"></script>
</body>
</html>

<?php
$conn->close();
?>