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
$error = '';
$success = '';

// Get all products for the dropdown
$products_query = "SELECT id, name, quantity FROM products ORDER BY name";
$products_result = $conn->query($products_query);
$products = [];
while ($row = $products_result->fetch_assoc()) {
    $products[] = $row;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $damage_type = $_POST['damage_type'];
    $damage_date = $_POST['damage_date'];
    $description = $_POST['description'];
    $reported_by = $_SESSION['user_id'];

    // Get current product quantity
    $product_query = "SELECT quantity FROM products WHERE id = ?";
    $stmt = $conn->prepare($product_query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    if ($quantity <= 0) {
        $error = "Quantity must be greater than 0";
    } elseif ($quantity > $product['quantity']) {
        $error = "Reported damaged quantity cannot be more than available stock (" . $product['quantity'] . " items)";
    } else {
        // Begin transaction
        $conn->begin_transaction();

        try {
            // Insert damaged item record
            $query = "INSERT INTO damaged_items 
                      (product_id, quantity, damage_type, damage_date, description, reported_by, status) 
                      VALUES (?, ?, ?, ?, ?, ?, 'pending')";
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param("iisssi", 
                $product_id, 
                $quantity,
                $damage_type,
                $damage_date,
                $description,
                $reported_by
            );
            
            $stmt->execute();

            // Update product quantity
            $update_query = "UPDATE products SET quantity = quantity - ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ii", $quantity, $product_id);
            $update_stmt->execute();

            // Commit transaction
            $conn->commit();
            $success = "Damaged items reported successfully";

            // Clear form data
            $_POST = array();
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $error = "Error reporting damaged items: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Damaged Items - IMS</title>
    <style>
        .form-container {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            background: white;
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
            margin-bottom: 15px;
            padding: 10px;
            background: #f8d7da;
            border-radius: 4px;
        }

        .success-message {
            color: #28a745;
            margin-bottom: 15px;
            padding: 10px;
            background: #d4edda;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>

    <div class="container">
        <div class="form-container">
            <h2>Report Damaged Items</h2>
            
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="damageForm">
                <div class="form-group">
                    <label for="product_id">Product</label>
                    <select name="product_id" id="product_id" class="form-control" required>
                        <option value="">Select Product</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>" 
                                    data-stock="<?php echo $product['quantity']; ?>">
                                <?php echo htmlspecialchars($product['name']); ?> 
                                (Stock: <?php echo $product['quantity']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input type="number" name="quantity" id="quantity" 
                           class="form-control" min="1" required>
                </div>

                <div class="form-group">
                    <label for="damage_type">Damage Type</label>
                    <select name="damage_type" id="damage_type" class="form-control" required>
                        <option value="">Select Type</option>
                        <option value="physical">Physical Damage</option>
                        <option value="technical">Technical Issue</option>
                        <option value="expired">Expired</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="damage_date">Date</label>
                    <input type="date" name="damage_date" id="damage_date" 
                           class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" 
                              class="form-control" rows="4" required></textarea>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn-submit">Submit Report</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('damageForm').addEventListener('submit', function(e) {
            const productSelect = document.getElementById('product_id');
            const quantityInput = document.getElementById('quantity');
            const selectedOption = productSelect.options[productSelect.selectedIndex];
            const availableStock = parseInt(selectedOption.dataset.stock);
            const reportedQuantity = parseInt(quantityInput.value);

            if (reportedQuantity > availableStock) {
                e.preventDefault();
                alert('Reported damaged quantity cannot be more than available stock (' + availableStock + ' items)');
            }
        });

        document.getElementById('product_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const quantityInput = document.getElementById('quantity');
            const availableStock = parseInt(selectedOption.dataset.stock);
            
            quantityInput.max = availableStock;
            quantityInput.placeholder = 'Max: ' + availableStock;
        });
    </script>
</body>
</html>
<?php
$conn->close();
?> 