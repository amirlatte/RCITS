<?php
require 'config.php';

// Handle delete action (admin only)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    require_admin();
    $delete_id = (int)$_POST['delete_id'];
    try {
        $delete_stmt = $conn->prepare("DELETE FROM supplier WHERE SupplierID = ?");
        $delete_stmt->bind_param("i", $delete_id);
        $delete_stmt->execute();
        $message = '<div class="message success">Supplier deleted successfully.</div>';
    } catch (mysqli_sql_exception $e) {
        $message = '<div class="message error">Cannot delete this supplier because they are linked to items or purchase orders.</div>';
    }
}

$suppliers_result = $conn->query("SELECT SupplierID, SupplierName, SupplierPhone, SupplierEmail, SupplierAddress FROM supplier ORDER BY SupplierName ASC");

$page_title = 'Supplier List';
$active = 'suppliers';
include 'header.php';
?>

<?php if (is_admin()): ?>
    <a href="AddSupplier.php" class="addbutton"><i class="fas fa-plus"></i> Add Supplier</a>
<?php endif; ?>

<table class="datalist">
    <thead>
        <tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php if ($suppliers_result->num_rows === 0): ?>
        <tr><td colspan="5" style="text-align:center;color:#888;">No suppliers available.</td></tr>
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