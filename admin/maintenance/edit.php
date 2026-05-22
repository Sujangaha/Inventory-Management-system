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

// Get the schedule ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: schedule.php');
    exit();
}

// Get the schedule details
$query = "SELECT r.*, p.name as product_name 
          FROM replacement_schedule r
          JOIN products p ON r.product_id = p.id
          WHERE r.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: schedule.php');
    exit();
}

$schedule = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last_replacement_date = $_POST['last_replacement_date'];
    $replacement_interval = $_POST['replacement_interval'];
    $notes = $_POST['notes'];
    $status = $_POST['status'];
    
    // Calculate next replacement date
    $next_replacement_date = date('Y-m-d', strtotime($last_replacement_date . ' + ' . $replacement_interval . ' days'));

    $update_query = "UPDATE replacement_schedule 
                    SET last_replacement_date = ?, 
                        next_replacement_date = ?,
                        replacement_interval = ?,
                        notes = ?,
                        status = ?
                    WHERE id = ?";
    
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("ssissi", 
        $last_replacement_date, 
        $next_replacement_date,
        $replacement_interval,
        $notes,
        $status,
        $id
    );
    
    if ($update_stmt->execute()) {
        header('Location: schedule.php?updated=1');
        exit();
    } else {
        $error = "Error updating schedule: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Maintenance Schedule - IMS</title>
    <style>
        .container {
            padding: 20px;
            margin-top: 80px;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(111, 66, 193, 0.2);
        }

        .form-control[readonly] {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 4px;
            font-size: 1rem;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-submit {
            background: var(--primary-color);
            color: white;
            flex: 1;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .btn-submit:hover {
            background: #5a32a3;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        .error-message {
            color: #dc3545;
            padding: 10px;
            background: #f8d7da;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        h2 {
            color: var(--primary-color);
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>

    <div class="container">
        <div class="form-container">
            <h2>Edit Maintenance Schedule</h2>
            
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Product</label>
                    <input type="text" class="form-control" 
                           value="<?php echo htmlspecialchars($schedule['product_name']); ?>" 
                           readonly>
                </div>

                <div class="form-group">
                    <label for="last_replacement_date">Last Replacement Date</label>
                    <input type="date" name="last_replacement_date" id="last_replacement_date" 
                           class="form-control" 
                           value="<?php echo $schedule['last_replacement_date']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="replacement_interval">Replacement Interval (days)</label>
                    <input type="number" name="replacement_interval" id="replacement_interval" 
                           class="form-control" min="1" 
                           value="<?php echo $schedule['replacement_interval']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control" required>
                        <option value="upcoming" <?php echo $schedule['status'] === 'upcoming' ? 'selected' : ''; ?>>
                            Upcoming
                        </option>
                        <option value="overdue" <?php echo $schedule['status'] === 'overdue' ? 'selected' : ''; ?>>
                            Overdue
                        </option>
                        <option value="completed" <?php echo $schedule['status'] === 'completed' ? 'selected' : ''; ?>>
                            Completed
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea name="notes" id="notes" class="form-control" 
                              rows="4"><?php echo htmlspecialchars($schedule['notes']); ?></textarea>
                </div>

                <div class="btn-group">
                    <a href="schedule.php" class="btn btn-cancel">Cancel</a>
                    <button type="submit" class="btn btn-submit">Update Schedule</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>