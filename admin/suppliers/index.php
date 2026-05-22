<?php
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';
$conn = connectDB();
// Check if user is logged in and is admin
session_start();
if (!isAdmin()) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all suppliers
$query = "SELECT * FROM suppliers ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Suppliers - Inventory Management System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>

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
        border-collapse: collapse;
    }

    td {
        padding: 6px;
        text-align: center;
        vertical-align: middle;
        height: 10px;
    }

    .status-badge {
        padding: 4px 8px;
        border-radius: 4px;
        color: white;
        font-size: 14px;
    }

    .status-badge.active {
        background-color: #28a745;
    }

    .status-badge.inactive {
        background-color: #dc3545;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
    }

    .edit-button, .delete-button {
        padding: 4px 8px;
        color: white;
        border-radius: 4px;
        font-size: 14px;
        text-decoration: none;
        cursor: pointer;
    }

    .edit-button {
        background: #3498db;
    }

    .delete-button {
        background: #e74c3c;
        border: none;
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
    <div class="container">
    <h1>Manage Suppliers</h1>
    <div class="header-actions">
        <a href="add.php" class="add-button">Add New Supplier</a>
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
                    <th>Name</th>
                    <th>Contact Person</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($supplier = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($supplier['id']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['name']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['contact_person']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['email']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['phone']); ?></td>
                        <td>
                            <span class="status-badge <?php echo $supplier['status']; ?>">
                                <?php echo ucfirst($supplier['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d H:i:s', strtotime($supplier['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit.php?id=<?php echo $supplier['id']; ?>" class="edit-button">Edit</a>
                                <a href="delete.php?id=<?php echo $supplier['id']; ?>" 
                                   class="delete-button" 
                                   onclick="return confirm('Are you sure you want to delete this supplier?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    // Add alert close functionality
    document.querySelectorAll('.close-alert').forEach(button => {
        button.addEventListener('click', () => {
            button.parentElement.style.display = 'none';
        });
    });
</script>
    <?php include '../../includes/admin_footer.php'; ?>
    <script src="../../assets/js/main.js"></script>
</body>
</html>