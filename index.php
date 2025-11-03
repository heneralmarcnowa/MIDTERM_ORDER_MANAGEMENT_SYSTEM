<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Require login
requireLogin();

// Get user role for navigation
$userRole = getCurrentUserRole();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS - COFFEE LAB</title>
    <link href="assets/img/favicon.png" rel="icon">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        header {
            background-color: rgba(248, 241, 233, 0.95);
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-name {
            font-weight: 600;
            color: var(--heading-color);
        }
        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .nav-link {
            padding: 8px 15px;
            background-color: var(--accent-color);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            background-color: var(--accent-color-dark);
        }
        .nav-link.logout {
            background-color: #e74c3c;
        }
        .nav-link.logout:hover {
            background-color: #c0392b;
        }
        .role-badge {
            padding: 4px 12px;
            background-color: var(--accent-color-light);
            color: var(--heading-color);
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <a href="index.php">
                <img src="assets/img/LOGO1.png" alt="Coffee Lab Logo">
            </a>
        </div>
        <div class="user-info">
            <div class="date-time">
                <span id="current-date-time"></span>
            </div>
            <div class="user-name">
                <?php echo htmlspecialchars(getCurrentFullName()); ?>
                <span class="role-badge"><?php echo strtoupper($userRole); ?></span>
            </div>
            <div class="nav-links">
                <?php if ($userRole === 'superadmin'): ?>
                    <a href="admin/users.php" class="nav-link"><i class="fas fa-users"></i> Users</a>
                <?php endif; ?>
                <a href="admin/products.php" class="nav-link"><i class="fas fa-box"></i> Products</a>
                <a href="admin/reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a>
                <a href="auth/logout.php" class="nav-link logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </header>

    <div class="main-container">
        <div class="menu-panel">
            <h2>Menu</h2>
            <div class="menu-search">
                <input type="text" id="search" placeholder="Search menu...">
                <button id="search-btn"><i class="fas fa-search"></i></button>
            </div>
            
            <div class="category-filter">
                <button class="filter-btn active" data-category="all">All</button>
                <button class="filter-btn" data-category="coffee">Coffee</button>
                <button class="filter-btn" data-category="food">Food</button>
                <button class="filter-btn" data-category="dessert">Desserts</button>
            </div>
            
            <div id="menu-container" class="menu-grid"></div>
        </div>

        <div class="order-panel">
            <h2>Current Order</h2>
            <div id="order-list" class="order-list"></div>
            <div class="total" id="total">Total: ₱0</div>
            
            <div class="payment-section">
                <input class="payment-input" id="payment" type="number" placeholder="Enter payment amount">
                <div class="quick-amounts">
                    <button class="quick-amount" data-amount="100">₱100</button>
                    <button class="quick-amount" data-amount="200">₱200</button>
                    <button class="quick-amount" data-amount="500">₱500</button>
                </div>
                <div class="change-display" id="change-display">Change: ₱0</div>
                <button class="pay-btn" id="pay-btn"><i class="fas fa-money-bill-wave"></i> Pay</button>
                <button class="reset-btn" id="reset-btn"><i class="fas fa-sync-alt"></i> Reset Order</button>
            </div>
            
            <div class="recent-orders">
                <h3>Recent Orders</h3>
                <div id="recent-orders-list"></div>
            </div>
        </div>
    </div>

    <script>
        // Load POS functionality
        let userRole = '<?php echo $userRole; ?>';
        
        // API endpoints
        const API_BASE = 'api/';
    </script>
    <script src="js/pos.js"></script>
</body>
</html>

