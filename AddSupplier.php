<?php
require 'config.php';
require_admin();

// Handle add action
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
            $insert_stmt = $conn->prepare("INSERT INTO supplier (SupplierName, SupplierPhone, SupplierEmail, SupplierAddress) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("ssss", $supplier_name, $phone, $email, $address);
            $insert_stmt->execute();
            header("Location: SupplierList.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $message = '<div class="message error">Failed to add supplier.</div>';
        }
    }
}

$page_title = 'Add Supplier';
$active = 'suppliers';
include 'header.php';
?>

<form method="POST">
    <label>Supplier Name</label>
    <input type="text" name="supplier_name" class="forminput" required>
    <label>Phone</label>
    <input type="text" name="phone" class="forminput">
    <label>Email</label>
    <input type="email" name="email" class="forminput">
    <label>Address</label>
    <input type="text" name="address" class="forminput">
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Save Supplier</button>
</form>
<a href="SupplierList.php" class="backlink">Back to Supplier List</a>

<?php include 'footer.php'; ?>