<?php
require 'config.php';

// Handle stock movement
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    $type = $_POST['type'];
    $quantity = (float)$_POST['quantity'];
    $note = trim($_POST['note']);
    $expiry = $_POST['expiry'] !== '' ? $_POST['expiry'] : null;

    $conn->begin_transaction();
    try {
        if ($item_id === 0 || !in_array($type, ['IN', 'OUT', 'WASTAGE', 'ADJUSTMENT'])) {
            throw new Exception('Please select an item and a valid type.');
        }
        if ($type === 'ADJUSTMENT' ? $quantity < 0 : $quantity <= 0) {
            throw new Exception('Quantity must be more than 0.');
        }
        if ($type === 'WASTAGE' && $note === '') {
            throw new Exception('Please enter the reason for wastage.');
        }

        // Lock the item row and get current stock
        $current_stmt = $conn->prepare("SELECT ItemQuantity FROM item WHERE ItemID = ? FOR UPDATE");
        $current_stmt->bind_param("i", $item_id);
        $current_stmt->execute();
        $current_row = $current_stmt->get_result()->fetch_assoc();
        if (!$current_row) {
            throw new Exception('Item not found.');
        }
        $current = (float)$current_row['ItemQuantity'];

        // Work out the new stock and the quantity to record
        if ($type === 'IN') {
            $new_quantity = $current + $quantity;
            $record_quantity = $quantity;
        } elseif ($type === 'ADJUSTMENT') {
            $new_quantity = $quantity;
            $record_quantity = $quantity - $current;
            $note = trim('Counted: ' . $quantity . '. ' . $note);
        } else {
            if ($quantity > $current) {
                throw new Exception('Not enough stock. Current stock is ' . $current . '.');
            }
            $new_quantity = $current - $quantity;
            $record_quantity = $quantity;
        }

        $update_stmt = $conn->prepare("UPDATE item SET ItemQuantity = ? WHERE ItemID = ?");
        $update_stmt->bind_param("di", $new_quantity, $item_id);
        $update_stmt->execute();

        // Update expiry date when receiving new stock
        if ($type === 'IN' && $expiry !== null) {
            $expiry_stmt = $conn->prepare("UPDATE item SET ItemExpiry = ? WHERE ItemID = ?");
            $expiry_stmt->bind_param("si", $expiry, $item_id);
            $expiry_stmt->execute();
        }

        $move_stmt = $conn->prepare("INSERT INTO stockmovement (ItemID, MovementType, Quantity, MovementNote, UserID) VALUES (?, ?, ?, ?, ?)");
        $move_stmt->bind_param("isdsi", $item_id, $type, $record_quantity, $note, $_SESSION['user_id']);
        $move_stmt->execute();

        $conn->commit();
        $message = '<div class="message success">Stock recorded. New quantity: ' . htmlspecialchars($new_quantity) . '</div>';
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $message = '<div class="message error">Failed to record stock movement.</div>';
    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="message error">' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

$items_result = $conn->query("SELECT ItemID, ItemName, ItemUnit, ItemQuantity FROM item ORDER BY ItemName ASC");

// Latest 50 movements
$history_result = $conn->query("SELECT m.MovementType, m.Quantity, m.MovementDate, m.MovementNote, i.ItemName, i.ItemUnit, u.UserName
                                FROM stockmovement m
                                JOIN item i ON m.ItemID = i.ItemID
                                JOIN user u ON m.UserID = u.UserID
                                ORDER BY m.MovementDate DESC, m.MovementID DESC
                                LIMIT 50");

$page_title = 'Stock Movement';
$active = 'stock';
include 'header.php';
?>

<form method="POST">
    <label>Item</label>
    <select name="item_id" class="forminput" required>
        <option value="">Select item</option>
        <?php while ($item = $items_result->fetch_assoc()): ?>
            <option value="<?= $item['ItemID'] ?>">
                <?= htmlspecialchars($item['ItemName']) ?> (current: <?= htmlspecialchars($item['ItemQuantity']) ?> <?= htmlspecialchars($item['ItemUnit']) ?>)
            </option>
        <?php endwhile; ?>
    </select>
    <label>Type</label>
    <select name="type" id="type" class="forminput" onchange="toggleExpiry()" required>
        <option value="IN">Stock In (received)</option>
        <option value="OUT">Stock Out (used)</option>
        <option value="WASTAGE">Wastage (expired, spilled, damaged)</option>
        <option value="ADJUSTMENT">Adjustment (enter the counted quantity)</option>
    </select>
    <label>Quantity</label>
    <input type="number" step="0.01" min="0" name="quantity" class="forminput" required>
    <div id="expirybox">
        <label>New Expiry Date (optional, Stock In only)</label>
        <input type="date" name="expiry" class="forminput">
    </div>
    <label>Note / Reason</label>
    <input type="text" name="note" class="forminput" placeholder="e.g. delivered by supplier, used for drinks, expired">
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Save</button>
</form>

<h3>Recent Movements</h3>
<table class="datalist">
    <thead>
        <tr><th>Date</th><th>Item</th><th>Type</th><th>Quantity</th><th>Note</th><th>By</th></tr>
    </thead>
    <tbody>
    <?php if ($history_result->num_rows === 0): ?>
        <tr><td colspan="6" style="text-align:center;color:#888;">No stock movements yet.</td></tr>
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
                <td><?= htmlspecialchars($move['MovementDate']) ?></td>
                <td><?= htmlspecialchars($move['ItemName']) ?></td>
                <td><span class="badge <?= strtolower($move['MovementType']) ?>"><?= htmlspecialchars($move['MovementType']) ?></span></td>
                <td><?= $sign ?><?= htmlspecialchars($move['Quantity']) ?> <?= htmlspecialchars($move['ItemUnit']) ?></td>
                <td><?= htmlspecialchars($move['MovementNote']) ?></td>
                <td><?= htmlspecialchars($move['UserName']) ?></td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<script>
    function toggleExpiry() {
        document.getElementById('expirybox').style.display =
            document.getElementById('type').value === 'IN' ? 'block' : 'none';
    }
    toggleExpiry();
</script>

<?php include 'footer.php'; ?>