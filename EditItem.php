<?php
require 'config.php';
require_admin();

// Get item ID from URL
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$item_stmt = $conn->prepare("SELECT * FROM item WHERE ItemID = ?");
$item_stmt->bind_param("i", $item_id);
$item_stmt->execute();
$item = $item_stmt->get_result()->fetch_assoc();
if (!$item) {
    header("Location: ItemList.php");
    exit();
}

$categories_result = $conn->query("SELECT CategoryID, CategoryName FROM category ORDER BY CategoryName ASC");
$suppliers_result = $conn->query("SELECT SupplierID, SupplierName FROM supplier ORDER BY SupplierName ASC");

// Handle update action (quantity is changed only through Stock Movement)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_name'])) {
    $item_name = trim($_POST['item_name']);
    $category_id = (int)$_POST['category_id'];
    $unit = trim($_POST['unit']);
    $min_stock = (float)$_POST['min_stock'];
    $cost = (float)$_POST['cost'];
    $expiry = $_POST['expiry'] !== '' ? $_POST['expiry'] : null;
    $supplier_id = $_POST['supplier_id'] !== '' ? (int)$_POST['supplier_id'] : null;

    // Validation
    if ($item_name === '' || $unit === '' || $category_id === 0) {
        $message = '<div class="message error">Name, category, and unit are required.</div>';
    } elseif ($min_stock < 0 || $cost < 0) {
        $message = '<div class="message error">Min stock and cost cannot be negative.</div>';
    } else {
        try {
            $update_stmt = $conn->prepare("UPDATE item SET ItemName = ?, CategoryID = ?, ItemUnit = ?, ItemMinStock = ?, ItemCost = ?, ItemExpiry = ?, SupplierID = ? WHERE ItemID = ?");
            $update_stmt->bind_param("sisddsii", $item_name, $category_id, $unit, $min_stock, $cost, $expiry, $supplier_id, $item_id);
            $update_stmt->execute();
            header("Location: ItemList.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $message = '<div class="message error">Failed to update item.</div>';
        }
    }
}

$page_title = 'Edit Item';
$active = 'items';
include 'header.php';
?>

<form method="POST">
    <label>Item Name</label>
    <input type="text" name="item_name" class="forminput" value="<?= htmlspecialchars($item['ItemName']) ?>" required>
    <label>Category</label>
    <select name="category_id" class="forminput" required>
        <?php while ($category = $categories_result->fetch_assoc()): ?>
            <option value="<?= $category['CategoryID'] ?>" <?= (int)$item['CategoryID'] === (int)$category['CategoryID'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($category['CategoryName']) ?>
            </option>
        <?php endwhile; ?>
    </select>
    <label>Unit</label>
    <input type="text" name="unit" class="forminput" value="<?= htmlspecialchars($item['ItemUnit']) ?>" required>
    <label>Current Quantity (change it in Stock Movement)</label>
    <input type="text" class="forminput" value="<?= htmlspecialchars($item['ItemQuantity']) ?>" disabled>
    <label>Minimum Stock Level</label>
    <input type="number" step="0.01" min="0" name="min_stock" class="forminput" value="<?= htmlspecialchars($item['ItemMinStock']) ?>" required>
    <label>Cost per Unit (RM)</label>
    <input type="number" step="0.01" min="0" name="cost" class="forminput" value="<?= htmlspecialchars($item['ItemCost']) ?>" required>
    <label>Expiry Date (optional)</label>
    <input type="date" name="expiry" class="forminput" value="<?= htmlspecialchars($item['ItemExpiry'] ?? '') ?>">
    <label>Supplier (optional)</label>
    <select name="supplier_id" class="forminput">
        <option value="">None</option>
        <?php while ($supplier = $suppliers_result->fetch_assoc()): ?>
            <option value="<?= $supplier['SupplierID'] ?>" <?= (int)$item['SupplierID'] === (int)$supplier['SupplierID'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($supplier['SupplierName']) ?>
            </option>
        <?php endwhile; ?>
    </select>
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Update Item</button>
</form>
<a href="ItemList.php" class="backlink">Back to Item List</a>

<?php include 'footer.php'; ?>