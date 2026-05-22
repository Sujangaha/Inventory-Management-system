<!-- admin/categories/edit.php -->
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

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get category details
$query = "SELECT * FROM categories WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$category = mysqli_fetch_assoc($result);

if (!$category) {
    $_SESSION['message'] = 'Category not found!';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    
    // Check if category name already exists (excluding current category)
    $check_query = "SELECT id FROM categories WHERE name = ? AND id != ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "si", $name, $id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['message'] = 'Category name already exists!';
        $_SESSION['message_type'] = 'danger';
    } else {
        $update_query = "UPDATE categories SET name=?, description=? WHERE id=?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, "ssi", $name, $description, $id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $_SESSION['message'] = 'Category updated successfully!';
            $_SESSION['message_type'] = 'success';
            header('Location: index.php');
            exit();
        } else {
            $_SESSION['message'] = 'Error updating category!';
            $_SESSION['message_type'] = 'danger';
        }
    }
}

include '../../includes/admin_header.php';
?>

<div class="container">
    <h2>Edit Category</h2>
    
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
            <input type="text" class="form-control" id="name" name="name" 
                   value="<?php echo htmlspecialchars($category['name']); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea class="form-control" id="description" name="description" 
                      rows="3"><?php echo htmlspecialchars($category['description']); ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">Update Category</button>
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
