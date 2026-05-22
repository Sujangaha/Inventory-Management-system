<!-- admin/products/edit.php -->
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

// Get product details
$query = "SELECT * FROM products WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    $_SESSION['message'] = 'Product not found!';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php');
    exit();
}

// Get all categories
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $category_id = intval($_POST['category_id']);
    
    // Handle file upload
    $image = $product['image']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $newname = uniqid() . '.' . $filetype;
            $upload_path = '../../uploads/products/' . $newname;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Delete old image if exists
                if ($product['image'] && file_exists('../../uploads/products/' . $product['image'])) {
                    unlink('../../uploads/products/' . $product['image']);
                }
                $image = $newname;
            }
        }
    }
    
    $update_query = "UPDATE products SET name=?, description=?, price=?, quantity=?, 
                     image=?, category_id=? WHERE id=?";
    
    $update_stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($update_stmt, "ssddsis", $name, $description, $price, 
                          $quantity, $image, $category_id, $id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $_SESSION['message'] = 'Product updated successfully!';
        $_SESSION['message_type'] = 'success';
        header('Location: index.php');
        exit();
    } else {
        $_SESSION['message'] = 'Error updating product!';
        $_SESSION['message_type'] = 'danger';
    }
}

include '../../includes/admin_header.php';
?>

<div class="container">
    <h2>Edit Product</h2>
    
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name">Product Name</label>
            <input type="text" class="form-control" id="name" name="name" 
                   value="<?php echo htmlspecialchars($product['name']); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea class="form-control" id="description" name="description" 
                      rows="3"><?php echo htmlspecialchars($product['description']); ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="price">Price</label>
            <input type="number" class="form-control" id="price" name="price" 
                   step="0.01" value="<?php echo $product['price']; ?>" required>
        </div>
        
        <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" class="form-control" id="quantity" name="quantity" 
                   value="<?php echo $product['quantity']; ?>" required>
        </div>
        
        <div class="form-group">
            <label for="category_id">Category</label>
            <select class="form-control" id="category_id" name="category_id" required>
                <option value="">Select Category</option>
                <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                    <option value="<?php echo $category['id']; ?>" 
                            <?php echo ($category['id'] == $product['category_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="image">Product Image</label>
            <?php if ($product['image']): ?>
                <div class="img">
                    <img src="/uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                         alt="Current Product Image" style="max-width: 200px;">
                </div>
            <?php endif; ?>
            <input type="file" class="form-control-file" id="image" name="image">
            <small class="form-text text-muted">Leave empty to keep current image. 
                Allowed formats: JPG, JPEG, PNG, GIF</small>
        </div>
        
        <button type="submit" class="btn btn-primary">Update Product</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<script>
    document.querySelector('form').addEventListener('submit', function(event) {
        const nameInput = document.getElementById('name');
        const priceInput = document.getElementById('price');
        const quantityInput = document.getElementById('quantity');
        
        const nameValue = nameInput.value.trim();
        const priceValue = parseFloat(priceInput.value.trim());
        const quantityValue = parseInt(quantityInput.value.trim(), 10);
        
        const nameRegex = /^[A-Za-z ]{1,20}$/;

        if (!nameRegex.test(nameValue)) {
            event.preventDefault();
            alert('Category name should only contain letters and spaces, and be no more than 20 characters long.');
        }

        if (isNaN(priceValue) || priceValue <= 0) {
            event.preventDefault();
            alert('Price should be a positive number greater than 0.');
        }

        if (isNaN(quantityValue) || quantityValue <= 0) {
            event.preventDefault();
            alert('Quantity should be a positive number greater than 0.');
        }
    });
</script>

<?php include '../../includes/admin_footer.php'; ?>
