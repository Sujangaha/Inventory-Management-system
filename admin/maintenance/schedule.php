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

// First update the statuses based on days remaining
$update_status_query = "UPDATE replacement_schedule 
                       SET status = CASE 
                           WHEN DATEDIFF(next_replacement_date, CURDATE()) < 0 THEN 'overdue'
                           WHEN DATEDIFF(next_replacement_date, CURDATE()) <= 7 THEN 'upcoming'
                           ELSE status 
                       END
                       WHERE status != 'completed'";
$conn->query($update_status_query);

// Get all maintenance items with correct days calculation
$query = "SELECT r.*, p.name as product_name, p.image,
          DATEDIFF(r.next_replacement_date, CURDATE()) as days_remaining
          FROM replacement_schedule r
          JOIN products p ON r.product_id = p.id
          ORDER BY 
            CASE r.status 
                WHEN 'overdue' THEN 1
                WHEN 'upcoming' THEN 2
                WHEN 'completed' THEN 3
            END,
            r.next_replacement_date ASC";

$result = $conn->query($query);

// Check if query was successful
if ($result === false) {
    die("Error executing query: " . $conn->error);
}

// Store results in array
$maintenance_items = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $maintenance_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Schedule - IMS</title>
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
        }

        /* Status Colors */
        .text-danger {
            color: #dc3545;
            font-weight: 500;
        }

        .text-warning {
            color: #ffc107;
            font-weight: 500;
        }

        .text-success {
            color: #28a745;
            font-weight: 500;
        }

        /* Status Badge */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-badge.upcoming {
            background: #cce5ff;
            color: #004085;
        }

        .status-badge.overdue {
            background: #f8d7da;
            color: #721c24;
        }

        .status-badge.completed {
            background: #d4edda;
            color: #155724;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .edit-button, .complete-button, .delete-button {
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }

        .edit-button {
            background: #3498db;
            color: white;
        }

        .complete-button {
            background: #27ae60;
            color: white;
        }

        .delete-button {
            background: #e74c3c;
            color: white;
        }

        .edit-button:hover {
            background: #2980b9;
        }

        .complete-button:hover {
            background: #219a52;
        }

        .delete-button:hover {
            background: #c0392b;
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
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>
    
    <div class="container">
        <div class="header-actions">
            <h2>Replacement Schedule</h2>
            <a href="add.php" class="add-button">Add Replacement Schedule</a>
        </div>

        <?php
        // Display success/error messages
        if (isset($_GET['success'])) {
            echo '<div class="alert alert-success">Maintenance schedule added successfully!</div>';
        } elseif (isset($_GET['updated'])) {
            echo '<div class="alert alert-success">Schedule updated successfully!</div>';
        } elseif (isset($_GET['completed'])) {
            echo '<div class="alert alert-success">Maintenance marked as completed!</div>';
        } elseif (isset($_GET['error'])) {
            echo '<div class="alert alert-danger">An error occurred. Please try again.</div>';
        }
        ?>

<?php if (empty($maintenance_items)): ?>
            <div class="alert alert-info">
                No maintenance schedules found. Add a new schedule using the button above.
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Last Replaced</th>
                        <th>Next Replacement</th>
                        <th>Days Remaining</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($maintenance_items as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($row['last_replacement_date'])); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($row['next_replacement_date'])); ?></td>
                            <td>
                                <span class="<?php echo $row['days_remaining'] < 0 ? 'text-danger' : 
                                                 ($row['days_remaining'] <= 7 ? 'text-warning' : 'text-success'); ?>">
                                    <?php echo $row['days_remaining']; ?> days
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $row['status']; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit.php?id=<?php echo $row['id']; ?>" 
                                       class="edit-button">Edit</a>
                                    <?php if ($row['status'] !== 'completed'): ?>
                                        <button onclick="markCompleted(<?php echo $row['id']; ?>)" 
                                                class="complete-button">Mark Completed</button>
                                    <?php endif; ?>
                                    <button onclick="deleteSchedule(<?php echo $row['id']; ?>)" 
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
        function markCompleted(id) {
            if (confirm('Mark this maintenance task as completed?')) {
                window.location.href = `complete.php?id=${id}`;
            }
        }

        function deleteSchedule(id) {
            if (confirm('Are you sure you want to delete this maintenance schedule?')) {
                window.location.href = `delete.php?id=${id}`;
            }
        }
    </script>
</body>
</html>
<?php
$conn->close();
?>