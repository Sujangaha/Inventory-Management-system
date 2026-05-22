<?php
session_start();

// If user is already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management System</title>
    <link rel="stylesheet" href="assets/css/indexstyle.css">
</head>
<body class="landing-page">
    <header class="landing-header">
        <div class="header-container">
            <div class="logo">
                <h1>IMS</h1>
            </div>
            <nav class="landing-nav">
                <a href="auth/login.php" class="login-btn">Login</a>
                <!-- <a href="auth/register.php" class="register-btn">Register</a> -->
            </nav>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <div class="hero-content">
                <h1>Welcome to Inventory Management System</h1>
                <p>Streamline your inventory management with our comprehensive solution</p>
                <div class="hero-buttons">
                    <a href="auth/login.php" class="cta-button">Get Started</a>
                </div>
            </div>
        </section>

        <section class="features-section">
            <div class="container">
                <h2>Key Features</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">📦</div>
                        <h3>Inventory Tracking</h3>
                        <p>Real-time tracking of your product inventory with automated updates</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📊</div>
                        <h3>Order Management</h3>
                        <p>Efficient order processing and management system</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">👥</div>
                        <h3>Supplier Management</h3>
                        <p>Keep track of all your suppliers and their products</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📱</div>
                        <h3>User-Friendly Interface</h3>
                        <p>Easy to use interface for both administrators and users</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="about-section">
            <div class="container">
                <h2>About Our System</h2>
                <div class="about-content">
                    <div class="about-text">
                        <p>Our Inventory Management System provides a comprehensive solution for businesses to manage their inventory, orders, and suppliers efficiently. Whether you're a small business or a large enterprise, our system is designed to meet your needs.</p>
                        <ul class="about-list">
                            <li>Easy to use interface</li>
                            <li>Secure data management</li>
                            <li>Real-time inventory updates</li>
                            <li>Detailed reporting system</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section class="cta-section">
            <div class="container">
                <h2>Ready to Get Started?</h2>
                <p>Join now and transform the way you manage your inventory</p>
                <div class="cta-buttons">
                    <!-- <a href="auth/register.php" class="cta-button">Create Account</a> -->
                    <a href="auth/login.php" class="cta-button secondary">Login</a>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Contact Us</h3>
                    <p>Email: info@example.com</p>
                    <p>Phone: (123) 456-7890</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="auth/login.php">Login</a></li>
                        <!-- <li><a href="auth/register.php">Register</a></li> -->
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Inventory Management System. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>