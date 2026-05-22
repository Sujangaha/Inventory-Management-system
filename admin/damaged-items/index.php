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

// Get all damaged items with product details
$query = "SELECT d.*, p.name as product_name, p.image, 
          u.username as reported_by_name
          FROM damaged_items d
          JOIN products p ON d.product_id = p.id
          JOIN users u ON d.reported_by = u.id
          ORDER BY d.created_at DESC";

$result = $conn->query($query);

// Check if query was successful
if ($result === false) {
    die("Error executing query: " . $conn->error);
}

// Store results in array
$damaged_items = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $damaged_items[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Damaged Items Tracking - IMS</title>
    <style>
        .container {
            padding: 20px;
            margin-top: 80px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }

        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .header-actions h2 {
            color: var(--primary-color);
            margin: 0;
        }

        .add-button {
            background: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .add-button:hover {
            background: #5a32a3;
            transform: translateY(-2px);
        }

        /* Table Styles */
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .table th {
            background: var(--primary-color);
            color: white;
            padding: 15px;
            text-align: left;
        }

        .table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .table tr:hover {
            background-color: #f8f9fa;
        }

        /* Product Thumbnail */
        .product-thumbnail {
            width: 60px;
            height: 60px;
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f8f8;
        }

        .product-thumbnail img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* Status Badge */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.disposed {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.returned {
            background: #cce5ff;
            color: #004085;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .edit-button, .delete-button {
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .edit-button {
            background: #3498db;
            color: white;
        }

        .delete-button {
            background: #e74c3c;
            color: white;
            border: none;
        }

        .edit-button:hover {
            background: #2980b9;
        }

        .delete-button:hover {
            background: #c0392b;
        }

        /* Alert Messages */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }

        .alert-info {
            color: #004085;
            background-color: #cce5ff;
            border-color: #b8daff;
        }

        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }

        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .table {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .header-actions {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .action-buttons {
                flex-direction: column;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container {
            animation: fadeIn 0.5s ease-out;
        }
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>
    
    <div class="container">
        <div class="header-actions">
            <h2>Damaged Items Tracking</h2>
            <a href="report.php" class="add-button">Report Damaged Item</a>
        </div>

        <?php
        // Display success/error messages
        if (isset($_GET['success'])) {
            echo '<div class="alert alert-success">Damaged item reported successfully!</div>';
        } elseif (isset($_GET['updated'])) {
            echo '<div class="alert alert-success">Record updated successfully!</div>';
        } elseif (isset($_GET['deleted'])) {
            echo '<div class="alert alert-success">Record deleted successfully!</div>';
        } elseif (isset($_GET['error'])) {
            echo '<div class="alert alert-danger">An error occurred. Please try again.</div>';
        }
        ?>

        <?php if (empty($damaged_items)): ?>
            <div class="alert alert-info">
                No damaged items reported yet. Use the "Report Damaged Item" button to add a new report.
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Image</th>
                        <th>Quantity</th>
                        <th>Damage Type</th>
                        <th>Date Reported</th>
                        <th>Status</th>
                        <th>Reported By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($damaged_items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td>
                                <div class="product-thumbnail">
                                    <?php if($item['image']): ?>
                                        <img src="/uploads/products/<?php echo htmlspecialchars($item['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                    <?php else: ?>
                                        <img src="/assets/images/no-image.png" alt="No Image">
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo ucfirst($item['damage_type']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($item['damage_date'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $item['status']; ?>">
                                    <?php echo ucfirst($item['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($item['reported_by_name']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="update.php?id=<?php echo $item['id']; ?>" 
                                       class="edit-button">Update</a>
                                    <button onclick="deleteDamagedItem(<?php echo $item['id']; ?>)" 
                                            class="delete-button">Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <script>
        function deleteDamagedItem(id) {
            if (confirm('Are you sure you want to delete this damaged item record?')) {
                window.location.href = `delete.php?id=${id}`;
            }
        }
    </script>
</body>
</html>
<?php
$conn->close();
?>