<?php
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';
$conn = connectDB();

// Start session and check admin access
session_start();
if (!isAdmin()) {
    header('Location: ../../auth/login.php');
    exit();
}

// Initialize variables
$errors = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$supplier = null;

// Fetch supplier data for editing
if ($id > 0) {
    $query = "SELECT * FROM suppliers WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $supplier = mysqli_fetch_assoc($result);

    if (!$supplier) {
        $_SESSION['message'] = "Supplier not found";
        $_SESSION['message_type'] = "error";
        header('Location: index.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate input
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $contact_person = mysqli_real_escape_string($conn, $_POST['contact_person']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // Validation
    $errors = [];
    if (empty($name) || !preg_match("/^[A-Za-z ]{1,20}$/", $name)) {
        $errors[] = "Supplier name should only contain letters and spaces, and be no more than 20 characters long.";
    }

    if (!empty($contact_person) && !preg_match("/^[A-Za-z ]{1,20}$/", $contact_person)) {
        $errors[] = "Contact person should only contain letters and spaces, and be no more than 20 characters long.";
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (!empty($phone) && !preg_match("/^(98|97)\d{8}$/", $phone)) {
        $errors[] = "Phone number should be 10 digits and start with 98 or 97.";
    }

    if (empty($address)) {
        $errors[] = "Address is required.";
    }

    // If no errors, update supplier
    if (empty($errors)) {
        if ($id > 0) {
            // Update existing supplier
            $query = "UPDATE suppliers SET 
                      name = ?, 
                      contact_person = ?, 
                      email = ?, 
                      phone = ?, 
                      address = ?, 
                      status = ? 
                      WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssssssi", $name, $contact_person, $email, $phone, $address, $status, $id);
        } else {
            // Insert new supplier
            $query = "INSERT INTO suppliers (name, contact_person, email, phone, address, status) 
                      VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssssss", $name, $contact_person, $email, $phone, $address, $status);
        }

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = $id > 0 ? "Supplier updated successfully" : "Supplier added successfully";
            $_SESSION['message_type'] = "success";
            header('Location: index.php');
            exit();
        } else {
            $errors[] = "Error saving supplier: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id > 0 ? 'Edit' : 'Add'; ?> Supplier - Inventory Management System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php include '../../includes/admin_header.php'; ?>

    <div class="container">
        <h1><?php echo $id > 0 ? 'Edit' : 'Add'; ?> Supplier</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Supplier Name *</label>
                <input type="text" id="name" name="name" class="form-control" required
                       pattern="^[A-Za-z ]{1,20}$" 
                       title="Supplier name should only contain letters and spaces, and be no more than 20 characters long."
                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ($supplier ? htmlspecialchars($supplier['name']) : ''); ?>">
            </div>

            <div class="form-group">
                <label for="contact_person">Contact Person</label>
                <input type="text" id="contact_person" name="contact_person" class="form-control"
                       pattern="^[A-Za-z ]{1,20}$" 
                       title="Contact person should only contain letters and spaces, and be no more than 20 characters long."
                       value="<?php echo isset($_POST['contact_person']) ? htmlspecialchars($_POST['contact_person']) : ($supplier ? htmlspecialchars($supplier['contact_person']) : ''); ?>">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ($supplier ? htmlspecialchars($supplier['email']) : ''); ?>">
            </div>

            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" class="form-control"
                       pattern="^(98|97)\d{8}$" 
                       title="Phone number should be 10 digits and start with 98 or 97."
                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ($supplier ? htmlspecialchars($supplier['phone']) : ''); ?>">
            </div>

            <div class="form-group">
                <label for="address">Address *</label>
                <textarea id="address" name="address" class="form-control" required><?php 
                    echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ($supplier ? htmlspecialchars($supplier['address']) : ''); 
                ?></textarea>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="active" <?php 
                        echo (isset($_POST['status']) && $_POST['status'] == 'active') || 
                             ($supplier && $supplier['status'] == 'active') ? 'selected' : ''; 
                    ?>>Active</option>
                    <option value="inactive" <?php 
                        echo (isset($_POST['status']) && $_POST['status'] == 'inactive') || 
                             ($supplier && $supplier['status'] == 'inactive') ? 'selected' : ''; 
                    ?>>Inactive</option>
                </select>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary"><?php echo $id > 0 ? 'Update' : 'Add'; ?> Supplier</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <?php include '../../includes/admin_footer.php'; ?>
    <script src="../../assets/js/main.js"></script>
</body>
</html>