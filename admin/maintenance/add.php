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

// Get all products for the dropdown
$products_query = "SELECT id, name FROM products ORDER BY name";
$products_result = $conn->query($products_query);
$products = [];
while ($row = $products_result->fetch_assoc()) {
    $products[] = $row;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $last_replacement_date = $_POST['last_replacement_date'];
    $replacement_interval = $_POST['replacement_interval'];
    $notes = $_POST['notes'];
    
    // Calculate next replacement date
    $next_replacement_date = date('Y-m-d', strtotime($last_replacement_date . ' + ' . $replacement_interval . ' days'));

    $query = "INSERT INTO replacement_schedule 
              (product_id, last_replacement_date, next_replacement_date, replacement_interval, notes) 
              VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("issis", $product_id, $last_replacement_date, $next_replacement_date, $replacement_interval, $notes);
    
    if ($stmt->execute()) {
        header('Location: schedule.php?success=1');
        exit();
    } else {
        $error = "Error adding maintenance schedule: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Maintenance Schedule - IMS</title>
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
            margin-bottom: 5px;
            color: #333;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(111, 66, 193, 0.2);
        }

        .btn-submit {
            background: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.3s ease;
        }

        .btn-submit:hover {
            background: #5a32a3;
        }

        .error-message {
            color: #dc3545;
            padding: 10px;
            background: #f8d7da;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>

    <div class="container">
        <div class="form-container">
            <h2>Add Maintenance Schedule</h2>
            
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="product_id">Product</label>
                    <select name="product_id" id="product_id" class="form-control" required>
                        <option value="">Select Product</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="last_replacement_date">Last Replacement Date</label>
                    <input type="date" name="last_replacement_date" id="last_replacement_date" 
                           class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="replacement_interval">Replacement Interval (days)</label>
                    <input type="number" name="replacement_interval" id="replacement_interval" 
                           class="form-control" min="1" required>
                </div>

                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea name="notes" id="notes" class="form-control" rows="4"></textarea>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn-submit">Add Schedule</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?> 