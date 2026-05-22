<!-- admin/products/index.php -->
<?php
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';
$conn = connectDB();
// Check if user is logged in and is admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: /auth/login.php');
    exit();
}

// Get all products with their categories
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.id ASC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html>
<head>
    <style>
   * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: system-ui, -apple-system, sans-serif;
        line-height: 1.5;
        background: #f5f5f5;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 2rem;
    }

    .header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }


.order-details {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    padding: 20px;
}

.add-button {
    padding: 8px 16px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    border: none;
    cursor: pointer;
}

.add-button:hover {
    background: #2980b9;
}

.alert {
    padding: 12px;
    border-radius: 4px;
    margin-bottom: 20px;
    position: relative;
}

.alert-success {
    background: #d4edda;
    color: #155724;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
}

.close-alert {
    position: absolute;
    right: 12px;
    top: 12px;
    cursor: pointer;
    background: none;
    border: none;
    font-size: 18px;
    color: inherit;
}

.table-container {
    overflow-x: auto;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #6f42c1;
    font-weight: 600;
    color: white;
}

tr:nth-child(even) {
    background-color: rgba(111, 66, 193, 0.1);
}

tr:hover {
    background-color: rgba(111, 66, 193, 0.15);
}

table {
    width: 100%;
    border-collapse: collapse; /* Ensure no extra space between table cells */
}

td {
    padding: 6px; /* Remove padding inside table cells */
    text-align: center; /* Center the content horizontally */
    vertical-align: middle; /* Center the content vertically */
    height: 10px; /* Set a fixed height for the table row */
}

td img {
    height: 50px; /* Reduce the height */
    width: auto; /* Keep the width proportional */
    object-fit: contain; /* Maintain the aspect ratio */
    display: block;
    margin: 0 auto; /* Center the image horizontally */
}


/* Product Image Styles */
.product-image {
    flex: 1;
    min-height: 300px;
    background: #f8f8f8;
    display: flex;
    align-items: center;
    justify-content: center;
}

.product-image img {
    max-width: 100%;
    max-height: 400px;
    object-fit: contain;
}


.action-buttons {
    display: flex;
    gap: 8px;
}

.edit-button {
    padding: 4px 8px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    font-size: 14px;
}

.delete-button {
    padding: 4px 8px;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
}

.edit-button:hover {
    background: #2980b9;
}

.delete-button:hover {
    background: #c0392b;
}

@media (max-width: 768px) {
    .table-container {
        margin: 0 -20px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php';?>
    <div class="container">
        <div class="order-details">
            <div class="header-actions">
                <h2>Manage Products</h2>
                <a href="add.php" class="add-button">Add New Product</a>
            </div>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                    <?php
                        echo $_SESSION['message'];
                        unset($_SESSION['message']);
                        unset($_SESSION['message_type']);
                    ?>
                    <button type="button" class="close-alert">&times;</button>
                </div>
            <?php endif; ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id']); ?></td>
                                <td>
                                    <?php if ($row['image']): ?>
                                        <img src="/uploads/products/<?php echo htmlspecialchars($row['image']); ?>"
                                             alt="<?php echo htmlspecialchars($row['name']); ?>"
                                             class="product-image">
                                    <?php else: ?>
                                        <img src="/assets/images/no-image.jpg" alt="No Image" class="product-image">
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                <td>$<?php echo number_format($row['price'], 2); ?></td>
                                <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="edit-button">Edit</a>
                                        <button onclick="deleteProduct(<?php echo $row['id']; ?>)"
                                                class="delete-button">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function deleteProduct(id) {
            if (confirm('Are you sure you want to delete this product?')) {
                window.location.href = `delete.php?id=${id}`;
            }
        }

        // Add alert close functionality
        document.querySelectorAll('.close-alert').forEach(button => {
            button.addEventListener('click', () => {
                button.parentElement.style.display = 'none';
            });
        });
    </script>

<?php include '../../includes/admin_footer.php'; ?>
