<!-- Includes the header.php -->
<?php
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header('Location: ../../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Store</title>
    <!-- Linking to the CSS file -->
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <header class="user-header">
        <div class="header-container">
            <div class="logo">
                <h1>Online Store</h1>
            </div>
            <nav class="user-nav">
                <ul>
                    <li><a href="../dashboard.php">Home</a></li>
                    <li><a href="../products/index.php">Products</a></li>
                    <li><a href="../orders/index.php">My Orders</a></li>
                </ul>
            </nav>
            <div class="user-menu">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="../../auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="user-main">
