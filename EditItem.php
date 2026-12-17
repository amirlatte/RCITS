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
            $min_stock < 0.01 ||
            $cost < 0
        ) {
            throw new Exception(
                'Minimum stock must be at least 0.01 and cost must be non-negative.'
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

        header("Location: ItemList.php?updated=1");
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

<style>
/* U1 Usability Improvement - Add Item Form */

.edit-item-intro {
    margin-bottom: 24px;
}

.edit-item-intro h3 {
    color: #17663c;
    font-size: 20px;
    margin: 0 0 8px;
}

.edit-item-intro p {
    color: #666;
    font-size: 14px;
    line-height: 1.6;
    margin: 0;
}

.edit-item-form {
    width: 100%;
}

.edit-item-form .form-group {
    margin-bottom: 22px;
}

.edit-item-form .form-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #263b30;
    margin-bottom: 8px;
}

.edit-item-form .required-mark {
    color: #d32f2f;
    font-weight: bold;
}

.edit-item-form .forminput {
    width: 100%;
    box-sizing: border-box;
}

.edit-item-form .forminput:focus {
    outline: 2px solid #25a55a;
    outline-offset: 1px;
    border-color: #25a55a;
}

.edit-item-form .field-help {
    display: block;
    color: #68756c;
    font-size: 12px;
    line-height: 1.5;
    margin-top: 7px;
}

.edit-item-form .form-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.edit-item-form .form-row .form-group {
    min-width: 0;
}

.edit-item-form .form-section-title {
    color: #17663c;
    font-size: 16px;
    font-weight: 700;
    margin: 26px 0 18px;
    padding-bottom: 10px;
    border-bottom: 1px solid #dce9df;
}

.edit-item-form .form-note {
    background: #f3f8f4;
    border-left: 3px solid #239a55;
    padding: 12px 14px;
    border-radius: 5px;
    color: #45614d;
    font-size: 13px;
    line-height: 1.6;
    margin: 8px 0 22px;
}

.edit-item-form .form-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}

.edit-item-form .form-actions .addbutton {
    margin: 0;
}

.edit-item-form .form-actions .backlink {
    margin: 0;
}

@media (max-width: 700px) {
    .edit-item-form .form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }
}
</style>

<div class="edit-item-intro">
    <h3>
        <i class="fas fa-box-open"></i>
        Edit Inventory Item
    </h3>

    <p>
        Update the details of this inventory item. Follow the guidelines
        provided under each field.
    </p>
</div>

<?= $message ?>

<form method="POST" class="edit-item-form">
    <input type="hidden" name="csrf_token" value="<?= editEscape($_SESSION['edit_item_csrf']) ?>">

    <div class="form-note">
        <i class="fas fa-info-circle"></i>
        Fields marked with <strong style="color:#d32f2f;">*</strong>
        are required. Expiry date and supplier information are optional.
    </div>

    <!-- BASIC ITEM INFORMATION -->

    <div class="form-section-title">
        <i class="fas fa-clipboard-list"></i>
        Basic Item Information
    </div>

    <div class="form-group">
        <label for="item_name">
            Item Name <span class="required-mark">*</span>
        </label>

        <input
            type="text"
            id="item_name"
            name="item_name"
            class="forminput"
            placeholder="e.g. Fresh Milk 1L"
            value="<?= editEscape($item['ItemName'] ?? '') ?>"
            maxlength="255"
            required
        >

        <small class="field-help">
            Enter a clear and descriptive name to easily identify
            this inventory item.
        </small>
    </div>

    <div class="form-row">

        <div class="form-group">
            <label for="category_id">
                Category <span class="required-mark">*</span>
            </label>

            <select
                id="category_id"
                name="category_id"
                class="forminput"
                required
            >
                <option value="">-- Select Category --</option>

                <?php while ($category = $categories_result->fetch_assoc()): ?>
                    <option
                        value="<?= (int)$category['CategoryID'] ?>"
                        <?= (string)($item['CategoryID'] ?? '') === (string)$category['CategoryID'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['CategoryName']) ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <small class="field-help">
                Choose the category that best describes this item.
            </small>
        </div>

        <div class="form-group">
            <label for="unit">
                Unit of Measurement
                <span class="required-mark">*</span>
            </label>

            <input
                type="text"
                id="unit"
                name="unit"
                maxlength="50"
                class="forminput"
                placeholder="e.g. kg, litre, pcs, pack"
                value="<?= editEscape($item['ItemUnit'] ?? '') ?>"
                required
            >

            <small class="field-help">
                Specify how this item is measured or counted.
                For example, use "kg" for flour or "pack" for packaged items.
            </small>
        </div>

    </div>

    <!-- STOCK INFORMATION -->

    <div class="form-section-title">
        <i class="fas fa-boxes"></i>
        Stock Information
    </div>

    <div class="form-row">

        <div class="form-group">
            <label for="quantity">Current Quantity</label>
            <input type="text" id="quantity" class="forminput"
                   value="<?= editEscape($item['ItemQuantity']) ?>" disabled>
            <small class="field-help">
                Current stock is read-only. Use Stock Movement to update
                the quantity and maintain accurate transaction records.
            </small>
        </div>

        <div class="form-group">
            <label for="min_stock">
                Minimum Stock Level
                <span class="required-mark">*</span>
            </label>

            <input
                type="number"
                id="min_stock"
                name="min_stock"
                class="forminput"
                step="0.01"
                min="0.01"
                placeholder="e.g. 5"
                value="<?= editEscape($item['ItemMinStock'] ?? '') ?>"
                required
            >

            <small class="field-help">
                Set the minimum quantity required (at least 0.01).
                A low-stock alert appears when stock reaches
                or falls below this level.
            </small>
        </div>

    </div>

    <!-- COST INFORMATION -->

    <div class="form-section-title">
        <i class="fas fa-money-bill-wave"></i>
        Cost Information
    </div>

    <div class="form-group">
        <label for="cost">
            Cost per Unit (RM)
            <span class="required-mark">*</span>
        </label>

        <input
            type="number"
            id="cost"
            name="cost"
            class="forminput"
            step="0.01"
            min="0"
            placeholder="e.g. 7.50"
            value="<?= editEscape($item['ItemCost'] ?? '') ?>"
            required
        >

        <small class="field-help">
            Enter the purchase cost for one unit in Malaysian Ringgit (RM).
            For example, enter 7.50 if one pack costs RM7.50.
        </small>
    </div>

    <!-- ADDITIONAL INFORMATION -->

    <div class="form-section-title">
        <i class="fas fa-calendar-alt"></i>
        Additional Information (Optional)
    </div>

    <div class="form-row">

        <div class="form-group">
            <label for="expiry">
                Expiry Date (Optional)
            </label>

            <input
                type="date"
                id="expiry"
                name="expiry"
                class="forminput"
                value="<?= editEscape($item['ItemExpiry'] ?? '') ?>"
            >

            <small class="field-help">
                Select the expiry date if the item is perishable.
                Leave blank if the item has no expiry date.
            </small>
        </div>

        <div class="form-group">
            <label for="supplier_id">
                Supplier (Optional)
            </label>

            <select
                id="supplier_id"
                name="supplier_id"
                class="forminput"
            >
                <option value="">None</option>

                <?php while ($supplier = $suppliers_result->fetch_assoc()): ?>
                    <option
                        value="<?= (int)$supplier['SupplierID'] ?>"
                        <?= (string)($item['SupplierID'] ?? '') === (string)$supplier['SupplierID'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($supplier['SupplierName']) ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <small class="field-help">
                Select the supplier for this item, if available.
                Otherwise, leave it as "None".
            </small>
        </div>

    </div>

    <!-- FORM ACTIONS -->

    <div class="form-note">
        <i class="fas fa-check-circle"></i>
        Please review the item details before updating.
        The updated details will appear in the Inventory Item List
        after a successful update.
    </div>

    <div class="form-actions">

        <button type="submit" class="addbutton">
            <i class="fas fa-save"></i>
            Update Item
        </button>

        <a href="ItemList.php" class="backlink">
            <i class="fas fa-arrow-left"></i>
            Back to Item List
        </a>

    </div>

</form>

<?php include 'footer.php'; ?>
