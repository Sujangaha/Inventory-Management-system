<!-- includes/admin_header.php -->
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

// Get the current page URL to highlight active menu item
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management System - Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <header class="admin-header">
        <div class="header-container">
            <div class="logo">
                <h1>IMS Admin</h1>
            </div>
            <nav class="admin-nav">
                <ul>
                    <li class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <a href="/admin/dashboard.php">Dashboard</a>
                    </li>
                    <li class="<?php echo $current_dir == 'products' ? 'active' : ''; ?>">
                        <a href="/admin/products/index.php">Products</a>
                    </li>
                    <li class="<?php echo $current_dir == 'categories' ? 'active' : ''; ?>">
                        <a href="/admin/categories/index.php">Categories</a>
                    </li>
                    <li class="<?php echo $current_dir == 'suppliers' ? 'active' : ''; ?>">
                        <a href="/admin/suppliers/index.php">Suppliers</a>
                    </li>
                    
                    <li class="dropdown <?php echo in_array($current_dir, ['damaged-items', 'maintenance']) ? 'active' : ''; ?>">
                        <a href="#" class="dropdown-toggle">
                            Inventory 
                            <i class="fas fa-chevron-down"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="/admin/damaged-items/index.php">Damaged Items</a></li>
                            <li><a href="/admin/maintenance/schedule.php">Maintenance Schedule</a></li>
                        </ul>
                    </li>
                    
                    <li class="<?php echo $current_page == 'generate_reports.php' ? 'active' : ''; ?>">
                        <a href="/generate_reports.php">Reports</a>
                    </li>
                </ul>
            </nav>
            <div class="user-menu">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="/auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="admin-main">


        <div class="user-menu">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
</header>

<style>
.admin-header {
    background: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 60px;
}

.logo h1 {
    color: var(--primary-color);
    font-size: 1.3rem;
    margin: 0;
}

.admin-nav ul {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    gap: 8px;
}

.admin-nav li {
    position: relative;
}

.admin-nav a {
    color: #333;
    text-decoration: none;
    padding: 8px 12px;
    display: block;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.admin-nav li.active > a {
    color: var(--primary-color);
    background: rgba(111, 66, 193, 0.1);
}

.admin-nav a:hover {
    background: rgba(111, 66, 193, 0.1);
}

/* Dropdown styles */
.dropdown {
    position: relative;
}

.dropdown-toggle {
    display: flex;
    align-items: center;
    gap: 5px;
}

.dropdown-toggle i {
    font-size: 12px;
    transition: transform 0.3s ease;
}

.dropdown-menu {
    position: absolute;
    top: 100%;
    left: 0;
    background: #fff;
    min-width: 200px;
    border-radius: 4px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px);
    transition: all 0.3s ease;
}

/* Show dropdown only on hover */
.dropdown:hover .dropdown-menu {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown:hover .dropdown-toggle i {
    transform: rotate(180deg);
}

.dropdown-menu li {
    display: block;
}

.dropdown-menu a {
    padding: 12px 20px;
    display: block;
    color: #333;
    border-radius: 0;
}

.dropdown-menu li:first-child a {
    border-radius: 4px 4px 0 0;
}

.dropdown-menu li:last-child a {
    border-radius: 0 0 4px 4px;
}

/* User menu styles */
.user-menu {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-menu span {
    color: #666;
}

.logout-btn {
    padding: 8px 16px;
    background: var(--danger-color);
    color: white;
    text-decoration: none;
    border-radius: 4px;
    transition: background 0.3s ease;
}

.logout-btn:hover {
    background: #c0392b;
}

/* Responsive styles */
@media (max-width: 768px) {
    .header-container {
        flex-direction: column;
        height: auto;
        padding: 8px;
    }

    .admin-nav ul {
        flex-direction: column;
        width: 100%;
    }

    .dropdown-menu {
        position: static;
        box-shadow: none;
        opacity: 1;
        visibility: visible;
        transform: none;
        display: none;
    }

    .dropdown:hover .dropdown-menu {
        display: block;
    }

    .user-menu {
        margin-top: 10px;
        width: 100%;
        justify-content: center;
    }
}
</style>