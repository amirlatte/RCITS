<?php
require 'config.php';

$message = '';

// Summary counts
$total_items = $conn->query("SELECT COUNT(*) AS total FROM item")->fetch_assoc()['total'];
$low_count = $conn->query("SELECT COUNT(*) AS total FROM item WHERE ItemQuantity <= ItemMinStock")->fetch_assoc()['total'];
$expiring_count = $conn->query("SELECT COUNT(*) AS total FROM item WHERE ItemExpiry IS NOT NULL AND ItemExpiry <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch_assoc()['total'];
$pending_count = $conn->query("SELECT COUNT(*) AS total FROM purchaseorder WHERE POStatus = 'pending'")->fetch_assoc()['total'];

// Low-stock and expiry alerts
$low_result = $conn->query("SELECT ItemName, ItemQuantity, ItemMinStock, ItemUnit FROM item WHERE ItemQuantity <= ItemMinStock ORDER BY ItemName ASC");
$expiry_result = $conn->query("SELECT ItemName, ItemQuantity, ItemUnit, ItemExpiry FROM item WHERE ItemExpiry IS NOT NULL AND ItemExpiry <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY ItemExpiry ASC");

$page_title = 'Dashboard';
$active = 'dashboard';
include 'header.php';
?>

<?php if (is_admin()): ?>
    <?php foreach (get_access_alerts() as $alert): ?>
        <div class="message error" role="alert">
            <i class="fas fa-shield-alt"></i>
            Security alert: <?= htmlspecialchars($alert['UserName']) ?> tried to open admin pages <?= (int)$alert['total'] ?> times in the last 24 hours.
            <a href="UserList.php#accesslog">View attempts</a>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="cards">
    <div class="card">
        <div class="number"><?= $total_items ?></div>
        <div class="label">Total Items</div>
    </div>
    <div class="card">
        <div class="number <?= $low_count > 0 ? 'lowstock' : '' ?>"><?= $low_count ?></div>
        <div class="label">Low Stock</div>
    </div>
    <div class="card">
        <div class="number <?= $expiring_count > 0 ? 'lowstock' : '' ?>"><?= $expiring_count ?></div>
        <div class="label">Expired / Expiring in 7 Days</div>
    </div>
    <div class="card">
        <div class="number"><?= $pending_count ?></div>
        <div class="label">Pending Orders</div>
    </div>
</div>

<h3>Low Stock Alert</h3>
<table class="datalist">
    <thead><tr><th>Item</th><th>Quantity</th><th>Min Stock</th></tr></thead>
    <tbody>
    <?php if ($low_result->num_rows === 0): ?>
        <tr><td colspan="3" style="text-align:center;color:#888;">No low-stock items.</td></tr>
    <?php else: ?>
        <?php while ($row = $low_result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['ItemName']) ?></td>
                <td class="lowstock"><?= htmlspecialchars($row['ItemQuantity']) ?> <?= htmlspecialchars($row['ItemUnit']) ?></td>
                <td><?= htmlspecialchars($row['ItemMinStock']) ?> <?= htmlspecialchars($row['ItemUnit']) ?></td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<h3>Expiry Alert (expired or within 7 days)</h3>
<table class="datalist">
    <thead><tr><th>Item</th><th>Quantity</th><th>Expiry Date</th></tr></thead>
    <tbody>
    <?php if ($expiry_result->num_rows === 0): ?>
        <tr><td colspan="3" style="text-align:center;color:#888;">No items near expiry.</td></tr>
    <?php else: ?>
        <?php while ($row = $expiry_result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['ItemName']) ?></td>
                <td><?= htmlspecialchars($row['ItemQuantity']) ?> <?= htmlspecialchars($row['ItemUnit']) ?></td>
                <td class="lowstock"><?= htmlspecialchars($row['ItemExpiry']) ?></td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>