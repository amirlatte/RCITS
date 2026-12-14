<?php
require 'config.php';
require_admin();
verify_csrf();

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

// Form values start from the saved record
$supplier_name = $supplier['SupplierName'];
$phone = $supplier['SupplierPhone'] ?? '';
$email = $supplier['SupplierEmail'] ?? '';
$address = $supplier['SupplierAddress'] ?? '';

// Handle update action
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supplier_name'])) {
    $supplier_name = trim($_POST['supplier_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    // Server-side validation
    $error = '';
    if ($supplier_name === '') {
        $error = 'Supplier name is required.';
    } elseif (mb_strlen($supplier_name) > 100) {
        $error = 'Supplier name must be 100 characters or fewer.';
    } elseif ($phone !== '' && !preg_match('/^[0-9+\- ]{7,20}$/', $phone)) {
        $error = 'Please enter a valid phone number (7-20 digits).';
    } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
        $error = 'Please enter a valid email address.';
    } elseif (mb_strlen($address) > 255) {
        $error = 'Address must be 255 characters or fewer.';
    }

    if ($error !== '') {
        $message = '<div class="message error">' . htmlspecialchars($error) . '</div>';
    } else {
        try {
            $update_stmt = $conn->prepare("UPDATE supplier SET SupplierName = ?, SupplierPhone = ?, SupplierEmail = ?, SupplierAddress = ? WHERE SupplierID = ?");
            $update_stmt->bind_param("ssssi", $supplier_name, $phone, $email, $address, $supplier_id);
            $update_stmt->execute();
            header("Location: SupplierList.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            error_log('[RCITS] Failed to update supplier ' . $supplier_id . ': ' . $e->getMessage());
            $message = '<div class="message error">Failed to update supplier.</div>';
        }
    }
}

$page_title = 'Edit Supplier';
$active = 'suppliers';
include 'header.php';
?>

<form method="POST">
    <?= csrf_field() ?>
    <label>Supplier Name</label>
    <input type="text" name="supplier_name" class="forminput" maxlength="100" value="<?= htmlspecialchars($supplier_name) ?>" required>
    <label>Phone</label>
    <input type="text" name="phone" class="forminput" maxlength="20" value="<?= htmlspecialchars($phone) ?>">
    <label>Email</label>
    <input type="email" name="email" class="forminput" maxlength="100" value="<?= htmlspecialchars($email) ?>">
    <label>Address</label>
    <input type="text" name="address" class="forminput" maxlength="255" value="<?= htmlspecialchars($address) ?>">
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Update Supplier</button>
</form>
<a href="SupplierList.php" class="backlink">Back to Supplier List</a>

<?php include 'footer.php'; ?>