<!-- admin/categories/add.php -->
<?php
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

$conn = connectDB();
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: /auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    
    // Check if category name already exists
    $check_query = "SELECT id FROM categories WHERE name = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "s", $name);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['message'] = 'Category name already exists!';
        $_SESSION['message_type'] = 'danger';
    } else {
        $query = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ss", $name, $description);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = 'Category added successfully!';
            $_SESSION['message_type'] = 'success';
            header('Location: index.php');
            exit();
        } else {
            $_SESSION['message'] = 'Error adding category!';
            $_SESSION['message_type'] = 'danger';
        }
    }
}

include '../../includes/admin_header.php';
?>

<div class="container">
    <h2>Add New Category</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show">
            <?php 
                echo $_SESSION['message'];
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
            ?>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    <?php endif; ?>
    
    <form action="" method="POST">
        <div class="form-group">
            <label for="name">Category Name</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">Add Category</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<script>
      document.querySelector('form').addEventListener('submit', function(event) {
        const nameInput = document.getElementById('name');
        const nameValue = nameInput.value.trim();
        const regex = /^[A-Za-z ]{1,20}$/;

        if (!regex.test(nameValue)) {
            event.preventDefault();
            alert('Category name should only contain letters and spaces, and be no more than 20 characters long.');
        }
    });
</script>
<?php include '../../includes/admin_footer.php'; ?>