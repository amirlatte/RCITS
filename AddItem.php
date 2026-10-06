<?php
require 'config.php';
require_admin();

$categories_result = $conn->query("SELECT CategoryID, CategoryName FROM category ORDER BY CategoryName ASC");
$suppliers_result = $conn->query("SELECT SupplierID, SupplierName FROM supplier ORDER BY SupplierName ASC");

// Handle add action
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_name'])) {
    $item_name = trim($_POST['item_name']);
    $category_id = (int)$_POST['category_id'];
    $unit = trim($_POST['unit']);
    $quantity = (float)$_POST['quantity'];
    $min_stock = (float)$_POST['min_stock'];
    $cost = (float)$_POST['cost'];
    $expiry = $_POST['expiry'] !== '' ? $_POST['expiry'] : null;
    $supplier_id = $_POST['supplier_id'] !== '' ? (int)$_POST['supplier_id'] : null;

    // Validation
    if ($item_name === '' || $unit === '' || $category_id === 0) {
        $message = '<div class="message error">Name, category, and unit are required.</div>';
    } elseif ($quantity < 0 || $min_stock < 0 || $cost < 0) {
        $message = '<div class="message error">Quantity, min stock, and cost cannot be negative.</div>';
    } else {
        $conn->begin_transaction();
        try {
            $insert_stmt = $conn->prepare("INSERT INTO item (ItemName, CategoryID, ItemUnit, ItemQuantity, ItemMinStock, ItemCost, ItemExpiry, SupplierID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("sisdddsi", $item_name, $category_id, $unit, $quantity, $min_stock, $cost, $expiry, $supplier_id);
            $insert_stmt->execute();
            $item_id = $conn->insert_id;

            // Record opening stock as a stock-in movement
            if ($quantity > 0) {
                $move_stmt = $conn->prepare("INSERT INTO stockmovement (ItemID, MovementType, Quantity, MovementNote, UserID) VALUES (?, 'IN', ?, 'Opening stock', ?)");
                $move_stmt->bind_param("idi", $item_id, $quantity, $_SESSION['user_id']);
                $move_stmt->execute();
            }
            $conn->commit();
            header("Location: ItemList.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $message = '<div class="message error">Failed to add item.</div>';
        }
    }
}

$page_title = 'Add Item';
$active = 'items';
include 'header.php';
?>

<form method="POST">
    <label>Item Name</label>
    <input type="text" name="item_name" class="forminput" required>
    <label>Category</label>
    <select name="category_id" class="forminput" required>
        <option value="">Select category</option>
        <?php while ($category = $categories_result->fetch_assoc()): ?>
            <option value="<?= $category['CategoryID'] ?>"><?= htmlspecialchars($category['CategoryName']) ?></option>
        <?php endwhile; ?>
    </select>
    <label>Unit (kg, litre, pcs, pack)</label>
    <input type="text" name="unit" class="forminput" required>
    <label>Opening Quantity</label>
    <input type="number" step="0.01" min="0" name="quantity" class="forminput" value="0" required>
    <label>Minimum Stock Level</label>
    <input type="number" step="0.01" min="0" name="min_stock" class="forminput" required>
    <label>Cost per Unit (RM)</label>
    <input type="number" step="0.01" min="0" name="cost" class="forminput" required>
    <label>Expiry Date (optional)</label>
    <input type="date" name="expiry" class="forminput">
    <label>Supplier (optional)</label>
    <select name="supplier_id" class="forminput">
        <option value="">None</option>
        <?php while ($supplier = $suppliers_result->fetch_assoc()): ?>
            <option value="<?= $supplier['SupplierID'] ?>"><?= htmlspecialchars($supplier['SupplierName']) ?></option>
        <?php endwhile; ?>
    </select>
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Save Item</button>
</form>
<a href="ItemList.php" class="backlink">Back to Item List</a>

<?php include 'footer.php'; ?>