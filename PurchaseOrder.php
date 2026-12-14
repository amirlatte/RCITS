<?php
require 'config.php';
verify_csrf();

// Handle delete action (admin only, not for received orders)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    require_admin();
    $delete_id = (int)$_POST['delete_id'];

    $status_stmt = $conn->prepare("SELECT POStatus FROM purchaseorder WHERE POID = ?");
    $status_stmt->bind_param("i", $delete_id);
    $status_stmt->execute();
    $status_row = $status_stmt->get_result()->fetch_assoc();

    if (!$status_row) {
        $message = '<div class="message error">Purchase order not found.</div>';
    } elseif ($status_row['POStatus'] === 'received') {
        $message = '<div class="message error">A received purchase order cannot be deleted.</div>';
    } else {
        $conn->begin_transaction();
        try {
            $line_stmt = $conn->prepare("DELETE FROM purchaseorderitem WHERE POID = ?");
            $line_stmt->bind_param("i", $delete_id);
            $line_stmt->execute();
            $po_stmt = $conn->prepare("DELETE FROM purchaseorder WHERE POID = ?");
            $po_stmt->bind_param("i", $delete_id);
            $po_stmt->execute();
            $conn->commit();
            $message = '<div class="message success">Purchase order deleted successfully.</div>';
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log('[RCITS] Failed to delete purchase order ' . $delete_id . ': ' . $e->getMessage());
            $message = '<div class="message error">Failed to delete purchase order.</div>';
        }
    }
}

$po_result = $conn->query("SELECT p.POID, p.PODate, p.POStatus, s.SupplierName, u.UserName, COUNT(pi.POItemID) AS line_count
                           FROM purchaseorder p
                           JOIN supplier s ON p.SupplierID = s.SupplierID
                           JOIN user u ON p.UserID = u.UserID
                           LEFT JOIN purchaseorderitem pi ON pi.POID = p.POID
                           GROUP BY p.POID, p.PODate, p.POStatus, s.SupplierName, u.UserName
                           ORDER BY p.POID DESC");

$page_title = 'Purchase Orders';
$active = 'po';
include 'header.php';
?>

<?php if (is_admin()): ?>
    <a href="AddPurchaseOrder.php" class="addbutton"><i class="fas fa-plus"></i> Create Purchase Order</a>
<?php endif; ?>

<table class="datalist">
    <thead>
        <tr><th>PO No.</th><th>Date</th><th>Supplier</th><th>Items</th><th>Status</th><th>Created By</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php if ($po_result->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center;color:#888;">No purchase orders yet.</td></tr>
    <?php else: ?>
        <?php while ($po = $po_result->fetch_assoc()): ?>
            <tr>
                <td>PO-<?= str_pad($po['POID'], 4, '0', STR_PAD_LEFT) ?></td>
                <td><?= htmlspecialchars($po['PODate']) ?></td>
                <td><?= htmlspecialchars($po['SupplierName']) ?></td>
                <td><?= htmlspecialchars($po['line_count']) ?></td>
                <td><span class="badge <?= htmlspecialchars($po['POStatus']) ?>"><?= htmlspecialchars($po['POStatus']) ?></span></td>
                <td><?= htmlspecialchars($po['UserName']) ?></td>
                <td>
                    <form method="POST" class="actions" onsubmit="return confirm('Delete this purchase order?');">
                        <?= csrf_field() ?>
                        <a href="ViewPurchaseOrder.php?id=<?= urlencode($po['POID']) ?>" class="addbutton"><i class="fas fa-eye"></i> View</a>
                        <?php if (is_admin() && $po['POStatus'] !== 'received'): ?>
                            <input type="hidden" name="delete_id" value="<?= htmlspecialchars($po['POID']) ?>">
                            <button type="submit" class="deletebutton"><i class="fas fa-trash"></i> Delete</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>