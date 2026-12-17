<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($page_title) ?> - Ruang Cafe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
    <script>
        // Back button after logout: the browser may show a saved copy of this page.
        // Load it again so config.php can send logged-out users to login.php.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                document.documentElement.style.display = 'none';
                window.location.replace(window.location.pathname + window.location.search);
            }
        });
    </script>
</head>
<body class="role-<?= htmlspecialchars($_SESSION['user_role']) ?>">
    <header class="header">
        <div class="header-left">
            <div class="Logo"><i class="fas fa-mug-hot"></i><span>Ruang Cafe Inventory</span></div>
        </div>
        <div class="header-right">
            <div class="userchip">
                <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['user_name']) ?>
                <span class="rolebadge"><?= htmlspecialchars($_SESSION['user_role']) ?></span>
            </div>
            <a href="ChangePassword.php" class="navlink"><i class="fas fa-key"></i> Change Password</a>
            <a href="logout.php" class="navlink"
               onclick="return confirm('Are you sure you want to log out?');">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </header>

    <aside class="sidebar">
        <a href="Dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a>

        <?php if (is_admin()): ?>
            <div class="sidebar-title">User Management</div>
            <a href="UserList.php" class="<?= $active === 'users' ? 'active' : '' ?>"><i class="fas fa-users"></i> Users</a>
        <?php endif; ?>

        <div class="sidebar-title">Inventory Item Management</div>
        <a href="CategoryList.php" class="<?= $active === 'categories' ? 'active' : '' ?>"><i class="fas fa-tags"></i> Categories</a>
        <a href="ItemList.php" class="<?= $active === 'items' ? 'active' : '' ?>"><i class="fas fa-box"></i> Items</a>
        <a href="StockMovement.php" class="<?= $active === 'stock' ? 'active' : '' ?>"><i class="fas fa-exchange-alt"></i> Stock Movement</a>

        <div class="sidebar-title">Supplier and Purchase Management</div>
        <a href="SupplierList.php" class="<?= $active === 'suppliers' ? 'active' : '' ?>"><i class="fas fa-truck"></i> Suppliers</a>
        <a href="PurchaseOrder.php" class="<?= $active === 'po' ? 'active' : '' ?>"><i class="fas fa-file-invoice"></i> Purchase Orders</a>

        <div class="sidebar-title">Reports</div>
        <a href="Reports.php" class="<?= $active === 'reports' ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i> Reports</a>
    </aside>

    <div class="maincontent">
        <div class="contentbox">
            <h1><?= htmlspecialchars($page_title) ?></h1>
            <?php if (!empty($message)) echo $message; ?>