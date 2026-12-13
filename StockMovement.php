<?php
require 'config.php';

// Escape text safely for HTML output.
function stockEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$success = false;

// Preserve submitted values when validation fails.
$form_item_id = '';
$form_type = 'IN';
$form_quantity = '';
$form_note = '';
$form_expiry = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $form_item_id = (string)($_POST['item_id'] ?? '');
    $form_type = (string)($_POST['type'] ?? '');
    $form_quantity = trim((string)($_POST['quantity'] ?? ''));
    $form_note = trim((string)($_POST['note'] ?? ''));
    $form_expiry = trim((string)($_POST['expiry'] ?? ''));

    try {
        // Validate inputs before starting the transaction.
        if (!ctype_digit($form_item_id) || (int)$form_item_id <= 0 ||
            !in_array($form_type, ['IN', 'OUT', 'WASTAGE', 'ADJUSTMENT'], true)) {
            throw new Exception('Please select an item and a valid movement type.');
        }

        if ($form_quantity === '' || !is_numeric($form_quantity)) {
            throw new Exception('Please enter a valid quantity.');
        }

        $item_id = (int)$form_item_id;
        $type = $form_type;
        $quantity = (float)$form_quantity;
        $note = $form_note;
        $expiry = $form_expiry !== '' ? $form_expiry : null;

        if (!is_finite($quantity)) {
            throw new Exception('Please enter a valid quantity.');
        }

        if ($type === 'ADJUSTMENT') {
            if ($quantity < 0) {
                throw new Exception('Counted quantity cannot be negative.');
            }
        } elseif ($quantity <= 0) {
            throw new Exception('Quantity must be more than 0.');
        }

        if ($type === 'WASTAGE' && $note === '') {
            throw new Exception('Please enter the reason for wastage.');
        }

        if ($expiry !== null) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $expiry);

            if (!$date || $date->format('Y-m-d') !== $expiry) {
                throw new Exception('Please enter a valid expiry date.');
            }
        }

        $conn->begin_transaction();

        try {
            // Lock the selected item to prevent concurrent lost updates.
            $current_stmt = $conn->prepare(
                "SELECT ItemQuantity FROM item WHERE ItemID = ? FOR UPDATE"
            );
            $current_stmt->bind_param("i", $item_id);
            $current_stmt->execute();

            $current_row = $current_stmt->get_result()->fetch_assoc();
            $current_stmt->close();

            if (!$current_row) {
                throw new Exception('Item not found.');
            }

            $current = (float)$current_row['ItemQuantity'];

            // Calculate the updated stock quantity.
            if ($type === 'IN') {
                $new_quantity = $current + $quantity;
                $record_quantity = $quantity;

            } elseif ($type === 'ADJUSTMENT') {
                $new_quantity = $quantity;
                $record_quantity = $quantity - $current;
                $note = trim('Counted: ' . $quantity . '. ' . $note);

            } else {
                if ($quantity > $current) {
                    throw new Exception(
                        'Not enough stock. Current stock is ' . $current . '.'
                    );
                }

                $new_quantity = $current - $quantity;
                $record_quantity = $quantity;
            }

            // Update the item quantity.
            $update_stmt = $conn->prepare(
                "UPDATE item SET ItemQuantity = ? WHERE ItemID = ?"
            );
            $update_stmt->bind_param("di", $new_quantity, $item_id);
            $update_stmt->execute();
            $update_stmt->close();

            // Update expiry date only when receiving stock.
            if ($type === 'IN' && $expiry !== null) {
                $expiry_stmt = $conn->prepare(
                    "UPDATE item SET ItemExpiry = ? WHERE ItemID = ?"
                );
                $expiry_stmt->bind_param("si", $expiry, $item_id);
                $expiry_stmt->execute();
                $expiry_stmt->close();
            }

            // Record the stock movement.
            $move_stmt = $conn->prepare(
                "INSERT INTO stockmovement
                 (ItemID, MovementType, Quantity, MovementNote, UserID)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $user_id = (int)$_SESSION['user_id'];

            $move_stmt->bind_param(
                "isdsi",
                $item_id,
                $type,
                $record_quantity,
                $note,
                $user_id
            );

            $move_stmt->execute();
            $move_stmt->close();

            $conn->commit();

            $success = true;

            $message = '<div class="message success">' .
                'Stock recorded successfully! New quantity: ' .
                stockEscape($new_quantity) .
                '</div>';

            // Reset form after a successful transaction.
            $form_item_id = '';
            $form_type = 'IN';
            $form_quantity = '';
            $form_note = '';
            $form_expiry = '';

        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }

    } catch (mysqli_sql_exception $e) {
        $message = '<div class="message error">' .
            'Failed to record stock movement. Please try again.' .
            '</div>';

    } catch (Exception $e) {
        $message = '<div class="message error">' .
            stockEscape($e->getMessage()) .
            '</div>';
    }
}

// Retrieve inventory items.
$items_result = $conn->query(
    "SELECT ItemID, ItemName, ItemUnit, ItemQuantity
     FROM item
     ORDER BY ItemName ASC"
);

// Retrieve the latest 50 stock movements.
$history_result = $conn->query(
    "SELECT m.MovementType, m.Quantity, m.MovementDate,
            m.MovementNote, i.ItemName, i.ItemUnit, u.UserName
     FROM stockmovement m
     JOIN item i ON m.ItemID = i.ItemID
     JOIN user u ON m.UserID = u.UserID
     ORDER BY m.MovementDate DESC, m.MovementID DESC
     LIMIT 50"
);

$page_title = 'Stock Movement';
$active = 'stock';

include 'header.php';
?>

<style>
.stock-intro {
    margin-bottom: 22px;
}

.stock-intro h3 {
    color: var(--primary, #176b48);
    margin-bottom: 8px;
}

.stock-intro p {
    color: #64748b;
    line-height: 1.6;
    margin: 0;
}

.stock-form {
    margin-bottom: 30px;
}

.stock-field {
    margin-bottom: 20px;
}

.stock-field label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
}

.stock-field .forminput {
    width: 100%;
}

.stock-help {
    display: block;
    margin-top: 7px;
    font-size: 13px;
    line-height: 1.5;
    color: #64748b;
}

.stock-notice {
    padding: 13px 16px;
    border-left: 3px solid #16a34a;
    background: #f0fdf4;
    border-radius: 6px;
    margin-bottom: 22px;
    color: #166534;
    line-height: 1.5;
}

.stock-required {
    color: #dc2626;
}

.stock-section-title {
    font-weight: 700;
    margin: 24px 0 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e2e8f0;
}

.stock-form-actions {
    margin-top: 24px;
}

.stock-form-actions .addbutton {
    cursor: pointer;
}

.stock-history {
    overflow-x: auto;
}

.stock-history .datalist {
    width: 100%;
}
</style>

<div class="stock-intro">
    <h3>
        <i class="fas fa-boxes"></i>
        Record Inventory Stock Movement
    </h3>

    <p>
        Select an inventory item, choose the movement type,
        and enter the quantity to record changes in stock.
    </p>
</div>

<div class="stock-notice">
    <i class="fas fa-info-circle"></i>
    Fields marked with
    <span class="stock-required">*</span>
    are required. All stock changes will be recorded
    in the movement history.
</div>

<?php
// The existing header.php already displays $message.
// Do not echo $message again here.
?>

<form method="POST" class="stock-form">

    <div class="stock-section-title">
        <i class="fas fa-box"></i>
        Stock Movement Information
    </div>

    <div class="stock-field">
        <label for="item_id">
            Inventory Item <span class="stock-required">*</span>
        </label>

        <select
            id="item_id"
            name="item_id"
            class="forminput"
            required
        >
            <option value="">Select an inventory item</option>

            <?php while ($item = $items_result->fetch_assoc()): ?>
                <option
                    value="<?= (int)$item['ItemID'] ?>"
                    <?= $form_item_id === (string)$item['ItemID']
                        ? 'selected' : '' ?>
                >
                    <?= stockEscape($item['ItemName']) ?>
                    (Current:
                    <?= stockEscape($item['ItemQuantity']) ?>
                    <?= stockEscape($item['ItemUnit']) ?>)
                </option>
            <?php endwhile; ?>
        </select>

        <small class="stock-help">
            Choose the item you want to update.
            The current stock quantity is shown beside each item.
        </small>
    </div>

    <div class="stock-field">
        <label for="type">
            Movement Type <span class="stock-required">*</span>
        </label>

        <select
            id="type"
            name="type"
            class="forminput"
            onchange="updateMovementFields()"
            required
        >
            <option value="IN"
                <?= $form_type === 'IN' ? 'selected' : '' ?>>
                Stock In (received)
            </option>

            <option value="OUT"
                <?= $form_type === 'OUT' ? 'selected' : '' ?>>
                Stock Out (used)
            </option>

            <option value="WASTAGE"
                <?= $form_type === 'WASTAGE' ? 'selected' : '' ?>>
                Wastage (expired, spilled, damaged)
            </option>

            <option value="ADJUSTMENT"
                <?= $form_type === 'ADJUSTMENT' ? 'selected' : '' ?>>
                Adjustment (enter the counted quantity)
            </option>
        </select>

        <small class="stock-help" id="typeHelp">
            Stock In increases the available quantity.
        </small>
    </div>

    <div class="stock-field">
        <label for="quantity">
            <span id="quantityLabel">Quantity</span>
            <span class="stock-required">*</span>
        </label>

        <input
            type="number"
            id="quantity"
            name="quantity"
            class="forminput"
            step="0.01"
            min="0.01"
            value="<?= stockEscape($form_quantity) ?>"
            required
        >

        <small class="stock-help" id="quantityHelp">
            Enter the quantity received.
            The value must be greater than zero.
        </small>
    </div>

    <div class="stock-field" id="expirybox">
        <label for="expiry">
            New Expiry Date (Optional)
        </label>

        <input
            type="date"
            id="expiry"
            name="expiry"
            class="forminput"
            value="<?= stockEscape($form_expiry) ?>"
        >

        <small class="stock-help">
            Optional for Stock In only.
            Enter a new expiry date if the received stock
            requires an expiry date update.
        </small>
    </div>

    <div class="stock-field">
        <label for="note">
            Note / Reason
            <span
                class="stock-required"
                id="noteRequired"
                style="display:none;"
            >*</span>
        </label>

        <input
            type="text"
            id="note"
            name="note"
            class="forminput"
            placeholder="e.g. delivered by supplier, used for drinks, expired"
            value="<?= stockEscape($form_note) ?>"
        >

        <small class="stock-help" id="noteHelp">
            Add a short note describing this stock movement.
            A reason is required for wastage.
        </small>
    </div>

    <div class="stock-form-actions">
        <button type="submit" class="addbutton">
            <i class="fas fa-save"></i>
            Save Stock Movement
        </button>
    </div>

</form>

<h3>Recent Movements</h3>

<div class="stock-history">
    <table class="datalist">
        <thead>
            <tr>
                <th>Date</th>
                <th>Item</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>Note</th>
                <th>By</th>
            </tr>
        </thead>

        <tbody>
            <?php if ($history_result->num_rows === 0): ?>
                <tr>
                    <td colspan="6"
                        style="text-align:center;color:#888;">
                        No stock movements yet.
                    </td>
                </tr>
            <?php else: ?>

                <?php while ($move = $history_result->fetch_assoc()): ?>
                    <?php
                    if ($move['MovementType'] === 'IN') {
                        $sign = '+';
                    } elseif ($move['MovementType'] === 'ADJUSTMENT') {
                        $sign = $move['Quantity'] >= 0 ? '+' : '';
                    } else {
                        $sign = '-';
                    }
                    ?>

                    <tr>
                        <td>
                            <?= stockEscape($move['MovementDate']) ?>
                        </td>

                        <td>
                            <?= stockEscape($move['ItemName']) ?>
                        </td>

                        <td>
                            <span class="badge <?= stockEscape(strtolower($move['MovementType'])) ?>">
                                <?= stockEscape($move['MovementType']) ?>
                            </span>
                        </td>

                        <td>
                            <?= $sign ?>
                            <?= stockEscape($move['Quantity']) ?>
                            <?= stockEscape($move['ItemUnit']) ?>
                        </td>

                        <td>
                            <?= stockEscape($move['MovementNote']) ?>
                        </td>

                        <td>
                            <?= stockEscape($move['UserName']) ?>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function updateMovementFields() {
    const type = document.getElementById('type').value;
    const quantity = document.getElementById('quantity');
    const quantityLabel = document.getElementById('quantityLabel');
    const quantityHelp = document.getElementById('quantityHelp');
    const typeHelp = document.getElementById('typeHelp');
    const expiryBox = document.getElementById('expirybox');
    const note = document.getElementById('note');
    const noteRequired = document.getElementById('noteRequired');
    const noteHelp = document.getElementById('noteHelp');

    expiryBox.style.display = type === 'IN' ? 'block' : 'none';

    note.required = type === 'WASTAGE';
    noteRequired.style.display =
        type === 'WASTAGE' ? 'inline' : 'none';

    if (type === 'IN') {
        typeHelp.textContent =
            'Stock In increases the available stock quantity.';

        quantityLabel.textContent = 'Quantity Received';

        quantityHelp.textContent =
            'Enter the quantity received. Must be greater than zero.';

        quantity.min = '0.01';

    } else if (type === 'OUT') {
        typeHelp.textContent =
            'Stock Out reduces the available stock quantity.';

        quantityLabel.textContent = 'Quantity Used';

        quantityHelp.textContent =
            'Enter the quantity used. It cannot exceed available stock.';

        quantity.min = '0.01';

    } else if (type === 'WASTAGE') {
        typeHelp.textContent =
            'Wastage records stock that is expired, damaged or spilled.';

        quantityLabel.textContent = 'Quantity Wasted';

        quantityHelp.textContent =
            'Enter the quantity wasted. A reason must be provided.';

        quantity.min = '0.01';

    } else if (type === 'ADJUSTMENT') {
        typeHelp.textContent =
            'Adjustment sets stock to the actual counted quantity.';

        quantityLabel.textContent = 'Actual Counted Quantity';

        quantityHelp.textContent =
            'Enter the total stock counted, not the difference. Zero is allowed.';

        quantity.min = '0';
    }

    noteHelp.textContent = type === 'WASTAGE'
        ? 'Required: explain why the stock was wasted.'
        : 'Optional: add a short note describing the stock movement.';
}

updateMovementFields();
</script>

<?php include 'footer.php'; ?>
