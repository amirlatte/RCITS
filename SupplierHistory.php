<?php
require 'config.php';

// Get supplier ID from URL
$supplier_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$supplier_stmt = $conn->prepare("SELECT SupplierName, SupplierPhone, SupplierEmail FROM supplier WHERE SupplierID = ?");
$supplier_stmt->bind_param("i", $supplier_id);
$supplier_stmt->execute();
$supplier = $supplier_stmt->get_result()->fetch_assoc();
if (!$supplier) {
    header("Location: SupplierList.php");
    exit();
}

// Get all purchase orders for this supplier
$history_stmt = $conn->prepare("SELECT p.POID, p.PODate, p.POStatus, u.UserName,
                                       COUNT(pi.POItemID) AS line_count,
                                       COALESCE(SUM(pi.Quantity * pi.UnitCost), 0) AS total
                                FROM purchaseorder p
                                JOIN user u ON p.UserID = u.UserID
                                LEFT JOIN purchaseorderitem pi ON pi.POID = p.POID
                                WHERE p.SupplierID = ?
                                GROUP BY p.POID, p.PODate, p.POStatus, u.UserName
                                ORDER BY p.PODate DESC, p.POID DESC");
$history_stmt->bind_param("i", $supplier_id);
$history_stmt->execute();
$orders = $history_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Summary
$total_orders = count($orders);
$pending_count = 0;
$received_count = 0;
$received_total = 0;
foreach ($orders as $order) {
    if ($order['POStatus'] === 'pending') {
        $pending_count++;
    } elseif ($order['POStatus'] === 'received') {
        $received_count++;
        $received_total += $order['total'];
    }
}

$message = '';
$page_title = 'Purchase History';
$active = 'suppliers';
include 'header.php';
?>

<p><strong>Supplier:</strong> <?= htmlspecialchars($supplier['SupplierName']) ?></p>
<p><strong>Phone:</strong> <?= htmlspecialchars($supplier['SupplierPhone'] ?? '-') ?>
   &nbsp;|&nbsp; <strong>Email:</strong> <?= htmlspecialchars($supplier['SupplierEmail'] ?? '-') ?></p>

<div class="cards">
    <div class="card"><div class="number"><?= $total_orders ?></div><div class="label">Total orders</div></div>
    <div class="card"><div class="number"><?= $pending_count ?></div><div class="label">Pending</div></div>
    <div class="card"><div class="number"><?= $received_count ?></div><div class="label">Received</div></div>
    <div class="card"><div class="number">RM <?= number_format($received_total, 2) ?></div><div class="label">Received value</div></div>
</div>

<table class="datalist">
    <thead>
        <tr><th>PO No.</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Created By</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php if ($total_orders === 0): ?>
        <tr><td colspan="7" style="text-align:center;color:#888;">No purchase orders for this supplier yet.</td></tr>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td>PO-<?= str_pad($order['POID'], 4, '0', STR_PAD_LEFT) ?></td>
                <td><?= htmlspecialchars($order['PODate']) ?></td>
                <td><?= htmlspecialchars($order['line_count']) ?></td>
                <td>RM <?= number_format($order['total'], 2) ?></td>
                <td><span class="badge <?= htmlspecialchars($order['POStatus']) ?>"><?= htmlspecialchars($order['POStatus']) ?></span></td>
                <td><?= htmlspecialchars($order['UserName']) ?></td>
                <td><a href="ViewPurchaseOrder.php?id=<?= urlencode($order['POID']) ?>" class="addbutton"><i class="fas fa-eye"></i> View</a></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<a href="SupplierList.php" class="backlink">Back to Supplier List</a>

<?php include 'footer.php'; ?>