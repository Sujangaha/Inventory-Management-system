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

// Get the damaged item ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php');
    exit();
}

// Get the damaged item details with product information
$query = "SELECT d.*, p.name as product_name, p.quantity as current_stock,
          p.id as product_id
          FROM damaged_items d
          JOIN products p ON d.product_id = p.id
          WHERE d.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit();
}

$item = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = $_POST['status'];
    $description = $_POST['description'];
    $old_status = $item['status'];

    // Begin transaction
    $conn->begin_transaction();

    try {
        // Update damaged item status and description
        $update_query = "UPDATE damaged_items SET status = ?, description = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ssi", $new_status, $description, $id);
        $update_stmt->execute();

        // If status is changed to 'returned', add the quantity back to product stock
        if ($new_status === 'returned' && $old_status !== 'returned') {
            $restore_query = "UPDATE products 
                            SET quantity = quantity + ? 
                            WHERE id = ?";
            $restore_stmt = $conn->prepare($restore_query);
            $restore_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
            $restore_stmt->execute();
            $success = "Item status updated and stock restored successfully";
        } 
        // If changing from 'returned' to another status, deduct the quantity again
        elseif ($old_status === 'returned' && $new_status !== 'returned') {
            $deduct_query = "UPDATE products 
                           SET quantity = quantity - ? 
                           WHERE id = ?";
            $deduct_stmt = $conn->prepare($deduct_query);
            $deduct_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
            $deduct_stmt->execute();
            $success = "Item status updated and stock adjusted successfully";
        } else {
            $success = "Item status updated successfully";
        }

        // Commit transaction
        $conn->commit();
        
        // Redirect with success message
        header('Location: index.php?updated=1');
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error = "Error updating record: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Damaged Item - IMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .back-button {
            text-decoration: none;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 5px;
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
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-submit {
            background: var(--primary-color);
            color: white;
            flex: 1;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            text-decoration: none;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.9em;
            font-weight: 500;
        }

        .status-pending { background: #ffc107; color: #000; }
        .status-disposed { background: #dc3545; color: #fff; }
        .status-returned { background: #28a745; color: #fff; }

        .message {
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>

    <div class="container">
        <div class="form-container">
            <div class="form-header">
                <h2>Update Damaged Item</h2>
                <a href="index.php" class="back-button">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
            
            <?php if ($error): ?>
                <div class="message error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="message success-message">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Product</label>
                    <input type="text" class="form-control" 
                           value="<?php echo htmlspecialchars($item['product_name']); ?>" 
                           readonly>
                </div>

                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" class="form-control" 
                           value="<?php echo $item['quantity']; ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Damage Type</label>
                    <input type="text" class="form-control" 
                           value="<?php echo ucfirst($item['damage_type']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control" required>
                        <option value="pending" <?php echo $item['status'] === 'pending' ? 'selected' : ''; ?>>
                            Pending Review
                        </option>
                        <option value="disposed" <?php echo $item['status'] === 'disposed' ? 'selected' : ''; ?>>
                            Disposed
                        </option>
                        <option value="returned" <?php echo $item['status'] === 'returned' ? 'selected' : ''; ?>>
                            Returned to Stock
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="description">Description/Notes</label>
                    <textarea name="description" id="description" class="form-control" 
                              rows="4" required><?php echo htmlspecialchars($item['description']); ?></textarea>
                </div>

                <div class="btn-group">
                    <a href="index.php" class="btn btn-cancel">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-submit">
                        <i class="fas fa-save"></i> Update Record
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Add confirmation for status changes
        document.getElementById('status').addEventListener('change', function() {
            const oldStatus = '<?php echo $item['status']; ?>';
            const newStatus = this.value;
            
            if (oldStatus !== newStatus) {
                if (newStatus === 'returned') {
                    if (!confirm('This will return the items to available stock. Continue?')) {
                        this.value = oldStatus;
                    }
                } else if (oldStatus === 'returned') {
                    if (!confirm('This will remove the items from available stock. Continue?')) {
                        this.value = oldStatus;
                    }
                }
            }
        });
    </script>
</body>
</html>
<?php
$conn->close();
?> 