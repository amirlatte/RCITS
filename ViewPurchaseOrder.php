<?php
require 'config.php';
verify_csrf();

// Get purchase order ID from URL
$po_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$message = '';

// Handle receive or cancel action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $conn->begin_transaction();
    try {
        // Lock the order and check it is still pending
        $status_stmt = $conn->prepare("SELECT POStatus FROM purchaseorder WHERE POID = ? FOR UPDATE");
        $status_stmt->bind_param("i", $po_id);
        $status_stmt->execute();
        $status_row = $status_stmt->get_result()->fetch_assoc();
        if (!$status_row || $status_row['POStatus'] !== 'pending') {
            throw new Exception('Only pending orders can be updated.');
        }

        if ($action === 'receive') {
            // Add each ordered item to stock and record a stock-in movement
            $lines_stmt = $conn->prepare("SELECT ItemID, Quantity FROM purchaseorderitem WHERE POID = ?");
            $lines_stmt->bind_param("i", $po_id);
            $lines_stmt->execute();
            $lines = $lines_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            $stock_stmt = $conn->prepare("UPDATE item SET ItemQuantity = ItemQuantity + ? WHERE ItemID = ?");
            $move_stmt = $conn->prepare("INSERT INTO stockmovement (ItemID, MovementType, Quantity, MovementNote, UserID) VALUES (?, 'IN', ?, ?, ?)");
            $move_note = 'Received from PO-' . str_pad($po_id, 4, '0', STR_PAD_LEFT);
            foreach ($lines as $line) {
                $stock_stmt->bind_param("di", $line['Quantity'], $line['ItemID']);
                $stock_stmt->execute();
                $move_stmt->bind_param("idsi", $line['ItemID'], $line['Quantity'], $move_note, $_SESSION['user_id']);
                $move_stmt->execute();
            }
            $new_status = 'received';
        } elseif ($action === 'cancel') {
            require_admin();
            $new_status = 'cancelled';
        } else {
            throw new Exception('Invalid action.');
        }

        // Only move the order out of 'pending' once
        $update_stmt = $conn->prepare("UPDATE purchaseorder SET POStatus = ? WHERE POID = ? AND POStatus = 'pending'");
        $update_stmt->bind_param("si", $new_status, $po_id);
        $update_stmt->execute();
        if ($update_stmt->affected_rows !== 1) {
            throw new Exception('Only pending orders can be updated.');
        }

        $conn->commit();
        $message = '<div class="message success">Purchase order marked as ' . htmlspecialchars($new_status) . '.</div>';
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        error_log('[RCITS] Failed to update purchase order ' . $po_id . ': ' . $e->getMessage());
        $message = '<div class="message error">Failed to update purchase order.</div>';
    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="message error">' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Get order details
$po_stmt = $conn->prepare("SELECT p.POID, p.PODate, p.POStatus, s.SupplierName, s.SupplierPhone, u.UserName
                           FROM purchaseorder p
                           JOIN supplier s ON p.SupplierID = s.SupplierID
                           JOIN user u ON p.UserID = u.UserID
                           WHERE p.POID = ?");
$po_stmt->bind_param("i", $po_id);
$po_stmt->execute();
$po = $po_stmt->get_result()->fetch_assoc();
if (!$po) {
    header("Location: PurchaseOrder.php");
    exit();
}

$lines_stmt = $conn->prepare("SELECT i.ItemName, i.ItemUnit, pi.Quantity, pi.UnitCost
                              FROM purchaseorderitem pi
                              JOIN item i ON pi.ItemID = i.ItemID
                              WHERE pi.POID = ?");
$lines_stmt->bind_param("i", $po_id);
$lines_stmt->execute();
$lines_result = $lines_stmt->get_result();
$grand_total = 0;

$page_title = 'Purchase Order PO-' . str_pad($po['POID'], 4, '0', STR_PAD_LEFT);
$active = 'po';
include 'header.php';
?>

<p><strong>Supplier:</strong> <?= htmlspecialchars($po['SupplierName']) ?> (<?= htmlspecialchars($po['SupplierPhone'] ?? '-') ?>)</p>
<p><strong>Date:</strong> <?= htmlspecialchars($po['PODate']) ?></p>
<p><strong>Created by:</strong> <?= htmlspecialchars($po['UserName']) ?></p>
<p><strong>Status:</strong> <span class="badge <?= htmlspecialchars($po['POStatus']) ?>"><?= htmlspecialchars($po['POStatus']) ?></span></p>

<table class="datalist">
    <thead>
        <tr><th>Item</th><th>Quantity</th><th>Cost per Unit</th><th>Subtotal</th></tr>
    </thead>
    <tbody>
    <?php while ($line = $lines_result->fetch_assoc()): ?>
        <?php $subtotal = $line['Quantity'] * $line['UnitCost']; $grand_total += $subtotal; ?>
        <tr>
            <td><?= htmlspecialchars($line['ItemName']) ?></td>
            <td><?= htmlspecialchars($line['Quantity']) ?> <?= htmlspecialchars($line['ItemUnit']) ?></td>
            <td>RM <?= number_format($line['UnitCost'], 2) ?></td>
            <td>RM <?= number_format($subtotal, 2) ?></td>
        </tr>
    <?php endwhile; ?>
        <tr>
            <td colspan="3" style="text-align:right;"><strong>Total</strong></td>
            <td><strong>RM <?= number_format($grand_total, 2) ?></strong></td>
        </tr>
    </tbody>
</table>

<?php if ($po['POStatus'] === 'pending'): ?>
    <form method="POST" class="actions" style="margin-top:20px;"
          onsubmit="this.querySelectorAll('button').forEach(function (b) { b.disabled = true; });">
        <?= csrf_field() ?>
        <!-- Disabled buttons don't submit their value, so the chosen action goes in this hidden field -->
        <input type="hidden" name="action" id="po_action" value="">
        <button type="submit" class="addbutton"
                onclick="if (!confirm('Mark as received and add these items to stock?')) return false; document.getElementById('po_action').value = 'receive';">
            <i class="fas fa-check"></i> Receive Delivery
        </button>
        <?php if (is_admin()): ?>
            <button type="submit" class="deletebutton"
                    onclick="if (!confirm('Cancel this order?')) return false; document.getElementById('po_action').value = 'cancel';">
                <i class="fas fa-times"></i> Cancel Order
            </button>
        <?php endif; ?>
    </form>
<?php endif; ?>

<a href="PurchaseOrder.php" class="backlink">Back to Purchase Orders</a>

<?php include 'footer.php'; ?>