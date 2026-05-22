<!--admin/categories/index.php -->
<?php
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: /auth/login.php');
    exit();
}
$conn = connectDB();
// Get all categories
$query = "SELECT c.*, COUNT(p.id) as product_count 
          FROM categories c 
          LEFT JOIN products p ON c.id = p.category_id 
          GROUP BY c.id 
          ORDER BY c.name";
$result = mysqli_query($conn, $query);

include '../../includes/admin_header.php';
?>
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
<div class="container mt-4">
    <div class="header-actions d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Categories</h2>
        <a href="add.php" class="add-button">Add New Category</a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show">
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
                    <th>Description</th>
                    <th>Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                        <td><?php echo $row['product_count']; ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit.php?id=<?php echo $row['id']; ?>" class="edit-button">Edit</a>
                                <button onclick="deleteCategory(<?php echo $row['id']; ?>, <?php echo $row['product_count']; ?>)" 
                                        class="delete-button">Delete</button>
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
function deleteCategory(id, productCount) {
    if (productCount > 0) {
        alert('Cannot delete category that contains products. Please remove or reassign products first.');
        return;
    }
    if (confirm('Are you sure you want to delete this category?')) {
        window.location.href = `delete.php?id=${id}`;
    }
}
</script>

<?php include '../../includes/admin_footer.php'; ?>
