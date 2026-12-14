<?php
require 'config.php';
require_admin();

function editEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get and validate item ID
$item_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$item_id || $item_id <= 0) {
    header("Location: ItemList.php");
    exit();
}

$item_stmt = $conn->prepare(
    "SELECT * FROM item WHERE ItemID = ?"
);
$item_stmt->bind_param("i", $item_id);
$item_stmt->execute();
$item = $item_stmt->get_result()->fetch_assoc();
$item_stmt->close();

if (!$item) {
    header("Location: ItemList.php");
    exit();
}

// CSRF protection
if (empty($_SESSION['edit_item_csrf'])) {
    $_SESSION['edit_item_csrf'] = bin2hex(random_bytes(32));
}

$message = '';

// Handle update action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['edit_item_csrf'], $token)) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page.');
    }

    $item_name = trim((string)($_POST['item_name'] ?? ''));
    $category_raw = (string)($_POST['category_id'] ?? '');
    $unit = trim((string)($_POST['unit'] ?? ''));

    $min_stock_raw = trim((string)($_POST['min_stock'] ?? ''));
    $cost_raw = trim((string)($_POST['cost'] ?? ''));

    $expiry_raw = trim((string)($_POST['expiry'] ?? ''));
    $supplier_raw = (string)($_POST['supplier_id'] ?? '');

    $category_id = filter_var(
        $category_raw,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $supplier_id = null;
    $min_stock = null;
    $cost = null;
    $expiry = null;

    try {
        // Required fields
        if ($item_name === '' || $unit === '') {
            throw new Exception(
                'Item name and unit are required.'
            );
        }

        if (mb_strlen($item_name) > 255 ||
            mb_strlen($unit) > 50) {
            throw new Exception(
                'Item name or unit is too long.'
            );
        }

        // Validate category ID
        if ($category_id === false) {
            throw new Exception(
                'Please select a valid category.'
            );
        }

        // Check category exists
        $check_category = $conn->prepare(
            "SELECT CategoryID FROM category
             WHERE CategoryID = ?"
        );
        $check_category->bind_param("i", $category_id);
        $check_category->execute();
        $category_exists = $check_category
            ->get_result()
            ->fetch_assoc();
        $check_category->close();

        if (!$category_exists) {
            throw new Exception(
                'Selected category does not exist.'
            );
        }

        // Validate numeric values
        if (
            $min_stock_raw === '' ||
            $cost_raw === '' ||
            !is_numeric($min_stock_raw) ||
            !is_numeric($cost_raw)
        ) {
            throw new Exception(
                'Please enter valid minimum stock and cost.'
            );
        }

        $min_stock = (float)$min_stock_raw;
        $cost = (float)$cost_raw;

        if (
            !is_finite($min_stock) ||
            !is_finite($cost) ||
            $min_stock < 0 ||
            $cost < 0
        ) {
            throw new Exception(
                'Minimum stock and cost must be non-negative.'
            );
        }

        // Validate expiry date
        if ($expiry_raw !== '') {
            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $expiry_raw
            );

            if (
                !$date ||
                $date->format('Y-m-d') !== $expiry_raw
            ) {
                throw new Exception(
                    'Please enter a valid expiry date.'
                );
            }

            $expiry = $expiry_raw;
        }

        // Validate optional supplier
        if ($supplier_raw !== '') {
            $supplier_id = filter_var(
                $supplier_raw,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($supplier_id === false) {
                throw new Exception(
                    'Please select a valid supplier.'
                );
            }

            $check_supplier = $conn->prepare(
                "SELECT SupplierID FROM supplier
                 WHERE SupplierID = ?"
            );
            $check_supplier->bind_param(
                "i",
                $supplier_id
            );
            $check_supplier->execute();
            $supplier_exists = $check_supplier
                ->get_result()
                ->fetch_assoc();
            $check_supplier->close();

            if (!$supplier_exists) {
                throw new Exception(
                    'Selected supplier does not exist.'
                );
            }
        }

        // Update item details only.
        // Stock quantity must be changed via Stock Movement.
        $update_stmt = $conn->prepare(
            "UPDATE item SET
                ItemName = ?,
                CategoryID = ?,
                ItemUnit = ?,
                ItemMinStock = ?,
                ItemCost = ?,
                ItemExpiry = ?,
                SupplierID = ?
             WHERE ItemID = ?"
        );

        $update_stmt->bind_param(
            "sisddsii",
            $item_name,
            $category_id,
            $unit,
            $min_stock,
            $cost,
            $expiry,
            $supplier_id,
            $item_id
        );

        $update_stmt->execute();
        $update_stmt->close();

        // Prevent token reuse
        $_SESSION['edit_item_csrf'] = bin2hex(
            random_bytes(32)
        );

        header("Location: ItemList.php");
        exit();

    } catch (mysqli_sql_exception $e) {
        $message = '<div class="message error">' .
            'Failed to update item. Please try again.' .
            '</div>';

    } catch (Exception $e) {
        $message = '<div class="message error">' .
            editEscape($e->getMessage()) .
            '</div>';
    }

    // Preserve submitted values if validation fails
    $item['ItemName'] = $item_name;
    $item['CategoryID'] = $category_raw;
    $item['ItemUnit'] = $unit;
    $item['ItemMinStock'] = $min_stock_raw;
    $item['ItemCost'] = $cost_raw;
    $item['ItemExpiry'] = $expiry_raw;
    $item['SupplierID'] = $supplier_raw;
}

// Load dropdown options
$categories_result = $conn->query(
    "SELECT CategoryID, CategoryName
     FROM category ORDER BY CategoryName ASC"
);

$suppliers_result = $conn->query(
    "SELECT SupplierID, SupplierName
     FROM supplier ORDER BY SupplierName ASC"
);

$page_title = 'Edit Item';
$active = 'items';
include 'header.php';
?>

<?= $message ?>

<form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= editEscape($_SESSION['edit_item_csrf']) ?>"
    >

    <label>Item Name</label>
    <input
        type="text"
        name="item_name"
        class="forminput"
        maxlength="255"
        value="<?= editEscape($item['ItemName']) ?>"
        required
    >

    <label>Category</label>
    <select
        name="category_id"
        class="forminput"
        required
    >
        <?php while ($category = $categories_result->fetch_assoc()): ?>
            <option
                value="<?= editEscape($category['CategoryID']) ?>"
                <?= (int)$item['CategoryID'] === (int)$category['CategoryID']
                    ? 'selected' : '' ?>
            >
                <?= editEscape($category['CategoryName']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <label>Unit</label>
    <input
        type="text"
        name="unit"
        class="forminput"
        maxlength="50"
        value="<?= editEscape($item['ItemUnit']) ?>"
        required
    >

    <label>Current Quantity (change it in Stock Movement)</label>
    <input
        type="text"
        class="forminput"
        value="<?= editEscape($item['ItemQuantity']) ?>"
        disabled
    >

    <label>Minimum Stock Level</label>
    <input
        type="number"
        step="0.01"
        min="0"
        name="min_stock"
        class="forminput"
        value="<?= editEscape($item['ItemMinStock']) ?>"
        required
    >

    <label>Cost per Unit (RM)</label>
    <input
        type="number"
        step="0.01"
        min="0"
        name="cost"
        class="forminput"
        value="<?= editEscape($item['ItemCost']) ?>"
        required
    >

    <label>Expiry Date (optional)</label>
    <input
        type="date"
        name="expiry"
        class="forminput"
        value="<?= editEscape($item['ItemExpiry'] ?? '') ?>"
    >

    <label>Supplier (optional)</label>
    <select
        name="supplier_id"
        class="forminput"
    >
        <option value="">None</option>

        <?php while ($supplier = $suppliers_result->fetch_assoc()): ?>
            <option
                value="<?= editEscape($supplier['SupplierID']) ?>"
                <?= (string)($item['SupplierID'] ?? '') ===
                    (string)$supplier['SupplierID']
                    ? 'selected' : '' ?>
            >
                <?= editEscape($supplier['SupplierName']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <button type="submit" class="addbutton">
        <i class="fas fa-save"></i> Update Item
    </button>

</form>

<a href="ItemList.php" class="backlink">
    Back to Item List
</a>

<?php include 'footer.php'; ?>
