<?php
require 'config.php';
require_admin();

// Get supplier ID from URL
$supplier_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$supplier_stmt = $conn->prepare("SELECT * FROM supplier WHERE SupplierID = ?");
$supplier_stmt->bind_param("i", $supplier_id);
$supplier_stmt->execute();
$supplier = $supplier_stmt->get_result()->fetch_assoc();
if (!$supplier) {
    header("Location: SupplierList.php");
    exit();
}

// Handle update action
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supplier_name'])) {
    $supplier_name = trim($_POST['supplier_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    if ($supplier_name === '') {
        $message = '<div class="message error">Supplier name is required.</div>';
    } else {
        try {
            $update_stmt = $conn->prepare("UPDATE supplier SET SupplierName = ?, SupplierPhone = ?, SupplierEmail = ?, SupplierAddress = ? WHERE SupplierID = ?");
            $update_stmt->bind_param("ssssi", $supplier_name, $phone, $email, $address, $supplier_id);
            $update_stmt->execute();
            header("Location: SupplierList.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $message = '<div class="message error">Failed to update supplier.</div>';
        }
    }
}

$page_title = 'Edit Supplier';
$active = 'suppliers';
include 'header.php';
?>

<form method="POST">
    <label>Supplier Name</label>
    <input type="text" name="supplier_name" class="forminput" value="<?= htmlspecialchars($supplier['SupplierName']) ?>" required>
    <label>Phone</label>
    <input type="text" name="phone" class="forminput" value="<?= htmlspecialchars($supplier['SupplierPhone'] ?? '') ?>">
    <label>Email</label>
    <input type="email" name="email" class="forminput" value="<?= htmlspecialchars($supplier['SupplierEmail'] ?? '') ?>">
    <label>Address</label>
    <input type="text" name="address" class="forminput" value="<?= htmlspecialchars($supplier['SupplierAddress'] ?? '') ?>">
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Update Supplier</button>
</form>
<a href="SupplierList.php" class="backlink">Back to Supplier List</a>

<?php include 'footer.php'; ?>