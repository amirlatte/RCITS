<?php
require 'config.php';
verify_csrf();

// Handle delete action (admin only)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    require_admin();
    $delete_id = (int)$_POST['delete_id'];
    try {
        // Block the delete if the supplier still has purchase orders
        $count_stmt = $conn->prepare("SELECT COUNT(*) AS po_count FROM purchaseorder WHERE SupplierID = ?");
        $count_stmt->bind_param("i", $delete_id);
        $count_stmt->execute();
        $po_count = (int)$count_stmt->get_result()->fetch_assoc()['po_count'];

        if ($po_count > 0) {
            $message = '<div class="message error">This supplier has ' . $po_count . ' purchase order(s) and cannot be deleted.</div>';
        } else {
            $delete_stmt = $conn->prepare("DELETE FROM supplier WHERE SupplierID = ?");
            $delete_stmt->bind_param("i", $delete_id);
            $delete_stmt->execute();
            $message = '<div class="message success">Supplier deleted successfully.</div>';
        }
    } catch (mysqli_sql_exception $e) {
        // Foreign-key fallback (e.g. supplier still linked to items)
        error_log('[RCITS] Failed to delete supplier ' . $delete_id . ': ' . $e->getMessage());
        $message = '<div class="message error">Cannot delete this supplier because they are linked to items or purchase orders.</div>';
    }
}

// Search by supplier name (optional)
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
if ($q !== '') {
    $search_stmt = $conn->prepare("SELECT SupplierID, SupplierName, SupplierPhone, SupplierEmail, SupplierAddress FROM supplier WHERE SupplierName LIKE ? ORDER BY SupplierName ASC");
    $search_term = "%" . $q . "%";
    $search_stmt->bind_param("s", $search_term);
    $search_stmt->execute();
    $suppliers_result = $search_stmt->get_result();
} else {
    $suppliers_result = $conn->query("SELECT SupplierID, SupplierName, SupplierPhone, SupplierEmail, SupplierAddress FROM supplier ORDER BY SupplierName ASC");
}

$page_title = 'Supplier List';
$active = 'suppliers';
include 'header.php';
?>

<?php if (is_admin()): ?>
    <a href="AddSupplier.php" class="addbutton"><i class="fas fa-plus"></i> Add Supplier</a>
<?php endif; ?>

<form method="GET" action="SupplierList.php" class="linerow" style="align-items:center;margin:18px 0;">
    <input type="text" name="q" class="forminput" style="margin-bottom:0;" placeholder="Search supplier name" maxlength="100" value="<?= htmlspecialchars($q) ?>">
    <button type="submit" class="addbutton"><i class="fas fa-search"></i> Search</button>
    <a href="SupplierList.php" class="backlink" style="margin-top:0;">Clear</a>
</form>

<table class="datalist">
    <thead>
        <tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php if ($suppliers_result->num_rows === 0): ?>
        <tr><td colspan="5" style="text-align:center;color:#888;"><?= $q !== '' ? 'No suppliers found.' : 'No suppliers available.' ?></td></tr>
    <?php else: ?>
        <?php while ($supplier = $suppliers_result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($supplier['SupplierName']) ?></td>
                <td><?= htmlspecialchars($supplier['SupplierPhone'] ?? '-') ?></td>
                <td><?= htmlspecialchars($supplier['SupplierEmail'] ?? '-') ?></td>
                <td><?= htmlspecialchars($supplier['SupplierAddress'] ?? '-') ?></td>
                <td>
                    <div class="actions">
                        <a href="SupplierHistory.php?id=<?= urlencode($supplier['SupplierID']) ?>" class="addbutton"><i class="fas fa-history"></i> History</a>
                        <?php if (is_admin()): ?>
                            <form method="POST" class="actions" onsubmit="return confirm('Delete this supplier?');">
                                <?= csrf_field() ?>
                                <a href="EditSupplier.php?id=<?= urlencode($supplier['SupplierID']) ?>" class="addbutton"><i class="fas fa-edit"></i> Edit</a>
                                <input type="hidden" name="delete_id" value="<?= htmlspecialchars($supplier['SupplierID']) ?>">
                                <button type="submit" class="deletebutton"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>