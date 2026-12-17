<?php
require 'config.php';
require_admin();

$categories_result = $conn->query("SELECT CategoryID, CategoryName FROM category ORDER BY CategoryName ASC");
$suppliers_result = $conn->query("SELECT SupplierID, SupplierName FROM supplier ORDER BY SupplierName ASC");

// Handle add action
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_name'])) {
    $item_name = trim($_POST['item_name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $unit = trim($_POST['unit'] ?? '');
    $quantity = (float)($_POST['quantity'] ?? 0);
    $min_stock = (float)($_POST['min_stock'] ?? 0);
    $cost = (float)($_POST['cost'] ?? 0);
    $expiry = !empty($_POST['expiry']) ? $_POST['expiry'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;

    // Validation
    if ($item_name === '' || $unit === '' || $category_id === 0) {
        $message = '<div class="message error">Please complete all required fields.</div>';
    } elseif (
        !isset($_POST['quantity'], $_POST['min_stock'], $_POST['cost']) ||
        $_POST['quantity'] === '' ||
        $_POST['min_stock'] === '' ||
        $_POST['cost'] === '' ||
        !is_numeric($_POST['quantity']) ||
        !is_numeric($_POST['min_stock']) ||
        !is_numeric($_POST['cost'])
    ) {
        $message = '<div class="message error">Please enter valid numbers for quantity, minimum stock and cost.</div>';
    } elseif (!is_finite($quantity) || !is_finite($min_stock) || !is_finite($cost)) {
        $message = '<div class="message error">Please enter valid finite numbers.</div>';
    } elseif ($quantity < 0.01 || $min_stock < 0.01) {
        $message = '<div class="message error">Opening quantity and minimum stock level must be at least 0.01.</div>';
    } elseif ($cost < 0) {
        $message = '<div class="message error">Cost cannot be negative.</div>';
    } else {
        $conn->begin_transaction();

        try {
            $insert_stmt = $conn->prepare(
                "INSERT INTO item
                (ItemName, CategoryID, ItemUnit, ItemQuantity, ItemMinStock, ItemCost, ItemExpiry, SupplierID)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $insert_stmt->bind_param(
                "sisdddsi",
                $item_name,
                $category_id,
                $unit,
                $quantity,
                $min_stock,
                $cost,
                $expiry,
                $supplier_id
            );

            $insert_stmt->execute();
            $item_id = $conn->insert_id;

            // Record opening stock as stock-in movement
            if ($quantity > 0) {
                $move_stmt = $conn->prepare(
                    "INSERT INTO stockmovement
                    (ItemID, MovementType, Quantity, MovementNote, UserID)
                    VALUES (?, 'IN', ?, 'Opening stock', ?)"
                );

                $move_stmt->bind_param(
                    "idi",
                    $item_id,
                    $quantity,
                    $_SESSION['user_id']
                );

                $move_stmt->execute();
            }

            $conn->commit();

            header("Location: ItemList.php?added=1");
            exit();

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $message = '<div class="message error">Failed to add item. Please try again.</div>';
        }
    }
}

$page_title = 'Add Item';
$active = 'items';
include 'header.php';
?>

<style>
/* U1 Usability Improvement - Add Item Form */

.add-item-intro {
    margin-bottom: 24px;
}

.add-item-intro h3 {
    color: #17663c;
    font-size: 20px;
    margin: 0 0 8px;
}

.add-item-intro p {
    color: #666;
    font-size: 14px;
    line-height: 1.6;
    margin: 0;
}

.add-item-form {
    width: 100%;
}

.add-item-form .form-group {
    margin-bottom: 22px;
}

.add-item-form .form-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #263b30;
    margin-bottom: 8px;
}

.add-item-form .required-mark {
    color: #d32f2f;
    font-weight: bold;
}

.add-item-form .forminput {
    width: 100%;
    box-sizing: border-box;
}

.add-item-form .forminput:focus {
    outline: 2px solid #25a55a;
    outline-offset: 1px;
    border-color: #25a55a;
}

.add-item-form .field-help {
    display: block;
    color: #68756c;
    font-size: 12px;
    line-height: 1.5;
    margin-top: 7px;
}

.add-item-form .form-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.add-item-form .form-row .form-group {
    min-width: 0;
}

.add-item-form .form-section-title {
    color: #17663c;
    font-size: 16px;
    font-weight: 700;
    margin: 26px 0 18px;
    padding-bottom: 10px;
    border-bottom: 1px solid #dce9df;
}

.add-item-form .form-note {
    background: #f3f8f4;
    border-left: 3px solid #239a55;
    padding: 12px 14px;
    border-radius: 5px;
    color: #45614d;
    font-size: 13px;
    line-height: 1.6;
    margin: 8px 0 22px;
}

.add-item-form .form-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}

.add-item-form .form-actions .addbutton {
    margin: 0;
}

.add-item-form .form-actions .backlink {
    margin: 0;
}

@media (max-width: 700px) {
    .add-item-form .form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }
}
</style>

<div class="add-item-intro">
    <h3>
        <i class="fas fa-box-open"></i>
        Register New Inventory Item
    </h3>

    <p>
        Complete the form below to add a new item to Ruang Cafe's
        inventory. Follow the guidelines provided under each field.
    </p>
</div>

<?= $message ?>

<form method="POST" class="add-item-form">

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
            value="<?= htmlspecialchars($_POST['item_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                        <?= (string)($_POST['category_id'] ?? '') === (string)$category['CategoryID'] ? 'selected' : '' ?>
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
                class="forminput"
                placeholder="e.g. kg, litre, pcs, pack"
                value="<?= htmlspecialchars($_POST['unit'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
            <label for="quantity">
                Opening Quantity (Initial Stock)
                <span class="required-mark">*</span>
            </label>

            <input
                type="number"
                id="quantity"
                name="quantity"
                class="forminput"
                step="0.01"
                min="0.01"
                placeholder="e.g. 10"
                value="<?= htmlspecialchars($_POST['quantity'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <small class="field-help">
                Enter the current quantity available when registering
                this item. The quantity must be at least 0.01.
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
                value="<?= htmlspecialchars($_POST['min_stock'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
            value="<?= htmlspecialchars($_POST['cost'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                value="<?= htmlspecialchars($_POST['expiry'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                        <?= (string)($_POST['supplier_id'] ?? '') === (string)$supplier['SupplierID'] ? 'selected' : '' ?>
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
        Please review the item details before saving.
        The new item will appear in the Inventory Item List
        after successful registration.
    </div>

    <div class="form-actions">

        <button type="submit" class="addbutton">
            <i class="fas fa-save"></i>
            Save Item
        </button>

        <a href="ItemList.php" class="backlink">
            <i class="fas fa-arrow-left"></i>
            Back to Item List
        </a>

    </div>

</form>

<?php include 'footer.php'; ?>
