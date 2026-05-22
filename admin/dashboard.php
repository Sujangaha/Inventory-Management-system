<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

$conn = connectDB();

// Get total products
$product_sql = "SELECT COUNT(*) as total FROM products";
$product_result = $conn->query($product_sql);
$total_products = $product_result->fetch_assoc()['total'];

// Get low stock products
$low_stock_sql = "SELECT COUNT(*) as total FROM products WHERE quantity <= 10";
$low_stock_result = $conn->query($low_stock_sql);
$low_stock = $low_stock_result->fetch_assoc()['total'];

// Get recently added products
$recent_products_sql = "SELECT p.*, c.name as category_name 
                       FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       ORDER BY p.created_at DESC LIMIT 5";
$recent_products = $conn->query($recent_products_sql);

// Get damaged items count
$damaged_sql = "SELECT COUNT(*) as total FROM damaged_items WHERE status = 'pending'";
$damaged_result = $conn->query($damaged_sql);
$damaged_count = $damaged_result->fetch_assoc()['total'];

// Get maintenance items count with correct status check
$maintenance_sql = "SELECT COUNT(*) as total 
                   FROM replacement_schedule r
                   WHERE r.status IN ('upcoming', 'overdue') 
                   AND DATEDIFF(r.next_replacement_date, CURDATE()) <= 7";
$maintenance_result = $conn->query($maintenance_sql);
$maintenance_count = $maintenance_result->fetch_assoc()['total'];

// Get recent damages
$recent_damages_sql = "SELECT d.*, p.name as product_name 
                      FROM damaged_items d 
                      JOIN products p ON d.product_id = p.id 
                      ORDER BY d.created_at DESC LIMIT 5";
$recent_damages = $conn->query($recent_damages_sql);

// Get upcoming maintenance with correct days calculation
$upcoming_maintenance_sql = "SELECT r.*, p.name as product_name,
                           DATEDIFF(r.next_replacement_date, CURDATE()) as days_remaining 
                           FROM replacement_schedule r 
                           JOIN products p ON r.product_id = p.id 
                           WHERE r.status IN ('upcoming', 'overdue')
                           ORDER BY r.next_replacement_date ASC 
                           LIMIT 5";
$upcoming_maintenance = $conn->query($upcoming_maintenance_sql);

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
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
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
    --primary-color: #6f42c1;
    --danger-color: #dc3545;
    --warning-color: #ffc107;
    --success-color: #28a745;
}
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
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 70px;
}

.logo h1 {
    color: var(--primary-color);
    font-size: 1.5rem;
    margin: 0;
}

.admin-nav ul {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    gap: 10px;
}

.admin-nav li {
    position: relative;
}

.admin-nav a {
    color: #333;
    text-decoration: none;
    padding: 10px 15px;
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
        padding: 10px;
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

        /* Dashboard table styles */
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        /* Product image container */
        .product-thumbnail {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f8f8;
            border-radius: 4px;
            overflow: hidden;
        }

        .product-thumbnail img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain; /* Changed from cover to contain to show full product */
            display: block;
        }

        /* Make the image column width consistent */
        .table th:first-child,
        .table td:first-child {
            width: 100px;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .product-thumbnail {
                width: 60px;
                height: 60px;
            }
            
            .table th:first-child,
            .table td:first-child {
                width: 70px;
            }
        }

        /* Dashboard Container */
        .container {
            padding: 20px;
            margin-top: 80px; /* Space for fixed header */
        }

        /* Dashboard Stats Grid */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        /* Stat Cards */
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            color: #666;
            font-size: 1rem;
            margin-bottom: 10px;
        }

        .stat-card p {
            margin: 10px 0;
            font-weight: bold;
        }

        .stat-card .btn {
            margin-top: 10px;
            width: 100%;
        }

        /* Recent Products and Issues Section */
        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .card h2 {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
        }

        /* Table Styles */
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background: var(--primary-color);
            color: white;
            font-weight: 500;
        }

        .table tr:hover {
            background-color: #f8f9fa;
        }

        /* Status Badges */
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }

        .status-badge.pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-badge.processing {
            background-color: #cce5ff;
            color: #004085;
        }

        .status-badge.completed {
            background-color: #d4edda;
            color: #155724;
        }

        .status-badge.cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }

        /* Issues Grid */
        .issues-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .issues-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .issues-section h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        /* Text Colors */
        .text-danger {
            color: #dc3545;
            font-weight: 500;
        }

        .text-warning {
            color: #ffc107;
            font-weight: 500;
        }

        .text-success {
            color: #28a745;
            font-weight: 500;
        }

        /* Buttons */
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background: #5a32a3;
            transform: translateY(-1px);
        }

        /* Product Thumbnail */
        .product-thumbnail {
            width: 50px;
            height: 50px;
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f8f8;
        }

        .product-thumbnail img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .dashboard-stats {
                grid-template-columns: 1fr;
            }

            .issues-grid {
                grid-template-columns: 1fr;
            }

            .table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }

            .stat-card {
                margin-bottom: 15px;
            }
        }

        /* Custom Scrollbar */
        .table-container::-webkit-scrollbar {
            height: 8px;
        }

        .table-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: #5a32a3;
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card, .stat-card {
            animation: fadeIn 0.5s ease-out;
        }
    </style>

    <!-- Add these CSS variables to your root/main CSS file -->
    <style>
        :root {
            --primary-color: #6f42c1;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --success-color: #28a745;
            --text-color: #333;
            --border-color: #dee2e6;
        }
    </style>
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
    <main class="admin-main">

<div class="container">
    <h1 style="color: var(--primary-color); margin: 20px 0;">Admin Dashboard</h1>
    
    <!-- Dashboard Stats -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <h3>Total Products</h3>
            <p style="font-size: 2em;"><?php echo $total_products; ?></p>
            <a href="products/" class="btn btn-primary">Manage Products</a>
        </div>
        
        <div class="stat-card">
            <h3>Low Stock Items</h3>
            <p style="font-size: 2em; color: <?php echo $low_stock > 0 ? 'var(--danger-color)' : 'var(--success-color)'; ?>">
                <?php echo $low_stock; ?>
            </p>
            <a href="products/low_stock.php" class="btn btn-primary">Check Stock</a>
        </div>
        
        <!-- Add new stat cards -->
        <div class="stat-card">
            <h3>Damaged Items</h3>
            <p style="font-size: 2em; color: <?php echo $damaged_count > 0 ? 'var(--danger-color)' : 'var(--success-color)'; ?>">
                <?php echo $damaged_count; ?>
            </p>
            <a href="damaged-items/" class="btn btn-primary">View Details</a>
        </div>
        
        <div class="stat-card">
            <h3>Maintenance Due</h3>
            <p style="font-size: 2em; color: <?php echo $maintenance_count > 0 ? 'var(--warning-color)' : 'var(--success-color)'; ?>">
                <?php echo $maintenance_count; ?>
            </p>
            <a href="maintenance/schedule.php" class="btn btn-primary">View Schedule</a>
        </div>
    </div>
    
    <!-- Recent Products -->
    <div class="card">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">Recently Added Products</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product ID</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Category</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($product = $recent_products->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="product-thumbnail">
                                <?php if($product['image']): ?>
                                    <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <img src="../assets/images/no-image.png" 
                                         alt="No image">
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>#<?php echo $product['id']; ?></td>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php echo formatPrice($product['price']); ?></td>
                        <td><?php echo $product['quantity']; ?></td>
                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                        <td>
                            <a href="products/edit.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">Edit</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Add a section for recent issues -->
    <div class="card">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">Recent Issues</h2>
        <div class="issues-grid">
            <!-- Recent Damaged Items -->
            <div class="issues-section">
                <h3>Recently Reported Damages</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($damage = $recent_damages->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($damage['product_name']); ?></td>
                            <td><?php echo ucfirst($damage['damage_type']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($damage['damage_date'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $damage['status']; ?>">
                                    <?php echo ucfirst($damage['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Upcoming Maintenance -->
            <div class="issues-section">
                <h3>Upcoming Maintenance</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Due Date</th>
                            <th>Days Left</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($maintenance = $upcoming_maintenance->fetch_assoc()):
                            $days_remaining = $maintenance['days_remaining'];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($maintenance['product_name']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($maintenance['next_replacement_date'])); ?></td>
                            <td>
                                <span class="<?php echo $days_remaining < 0 ? 'text-danger' : 
                                                 ($days_remaining < 7 ? 'text-warning' : 'text-success'); ?>">
                                    <?php echo round($days_remaining); ?> days
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $maintenance['status']; ?>">
                                    <?php echo ucfirst($maintenance['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.status-badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.9em;
}
.status-badge.pending {
    background-color: #ffeaa7;
    color: #b7791f;
}
.status-badge.processing {
    background-color: #81ecec;
    color: #00838f;
}
.status-badge.completed {
    background-color: #55efc4;
    color: #00b894;
}
.status-badge.cancelled {
    background-color: #ff7675;
    color: white;
}

.issues-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-top: 20px;
}

.issues-section {
    background: #fff;
    padding: 15px;
    border-radius: 4px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.issues-section h3 {
    margin-bottom: 15px;
    color: var(--primary-color);
}

.text-danger { color: var(--danger-color); }
.text-warning { color: var(--warning-color); }
.text-success { color: var(--success-color); }

@media (max-width: 768px) {
    .issues-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
// Close the connection at the very end of the file
$conn->close();
?>
</body>
</html>