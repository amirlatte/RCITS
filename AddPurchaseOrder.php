<?php
require 'config.php';
require_admin();

$suppliers_result = $conn->query("SELECT SupplierID, SupplierName FROM supplier ORDER BY SupplierName ASC");
$items_result = $conn->query("SELECT ItemID, ItemName, ItemUnit, ItemCost FROM item ORDER BY ItemName ASC");
$items = $items_result->fetch_all(MYSQLI_ASSOC);

// Handle create action
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supplier_id'])) {
    $supplier_id = (int)$_POST['supplier_id'];
    $po_date = $_POST['po_date'];
    $item_ids = $_POST['item_id'];
    $quantities = $_POST['quantity'];
    $costs = $_POST['unit_cost'];

    // Collect valid lines
    $lines = [];
    $valid = true;
    for ($i = 0; $i < count($item_ids); $i++) {
        if ($item_ids[$i] === '') {
            continue;
        }
        $line_quantity = (float)$quantities[$i];
        $line_cost = (float)$costs[$i];
        if ($line_quantity <= 0 || $line_cost < 0) {
            $valid = false;
            break;
        }
        $lines[] = ['item_id' => (int)$item_ids[$i], 'quantity' => $line_quantity, 'cost' => $line_cost];
    }

    // Validation
    if ($supplier_id === 0 || $po_date === '') {
        $message = '<div class="message error">Supplier and date are required.</div>';
    } elseif (!$valid) {
        $message = '<div class="message error">Quantity must be more than 0 and cost cannot be negative.</div>';
    } elseif (count($lines) === 0) {
        $message = '<div class="message error">Add at least one item to the order.</div>';
    } else {
        $conn->begin_transaction();
        try {
            $po_stmt = $conn->prepare("INSERT INTO purchaseorder (SupplierID, PODate, POStatus, UserID) VALUES (?, ?, 'pending', ?)");
            $po_stmt->bind_param("isi", $supplier_id, $po_date, $_SESSION['user_id']);
            $po_stmt->execute();
            $po_id = $conn->insert_id;

            $line_stmt = $conn->prepare("INSERT INTO purchaseorderitem (POID, ItemID, Quantity, UnitCost) VALUES (?, ?, ?, ?)");
            foreach ($lines as $line) {
                $line_stmt->bind_param("iidd", $po_id, $line['item_id'], $line['quantity'], $line['cost']);
                $line_stmt->execute();
            }
            $conn->commit();
            header("Location: ViewPurchaseOrder.php?id=" . $po_id);
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $message = '<div class="message error">Failed to create purchase order.</div>';
        }
    }
}

$page_title = 'Create Purchase Order';
$active = 'po';
include 'header.php';
?>

<form method="POST">
    <label>Supplier</label>
    <select name="supplier_id" class="forminput" required>
        <option value="">Select supplier</option>
        <?php while ($supplier = $suppliers_result->fetch_assoc()): ?>
            <option value="<?= $supplier['SupplierID'] ?>"><?= htmlspecialchars($supplier['SupplierName']) ?></option>
        <?php endwhile; ?>
    </select>
    <label>Order Date</label>
    <input type="date" name="po_date" class="forminput" value="<?= date('Y-m-d') ?>" required>

    <label>Order Items (item, quantity, cost per unit)</label>
    <div id="lines">
        <div class="linerow">
            <select name="item_id[]" class="forminput" onchange="fillCost(this)">
                <option value="">Select item</option>
                <?php foreach ($items as $item): ?>
                    <option value="<?= $item['ItemID'] ?>" data-cost="<?= htmlspecialchars($item['ItemCost']) ?>">
                        <?= htmlspecialchars($item['ItemName']) ?> (<?= htmlspecialchars($item['ItemUnit']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="number" step="0.01" min="0" name="quantity[]" class="forminput" placeholder="Quantity">
            <input type="number" step="0.01" min="0" name="unit_cost[]" class="forminput" placeholder="Cost per unit">
        </div>
    </div>
    <button type="button" class="addbutton" onclick="addLine()"><i class="fas fa-plus"></i> Add Another Item</button>
    <br><br>
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Create Order</button>
</form>
<a href="PurchaseOrder.php" class="backlink">Back to Purchase Orders</a>

<script>
    function addLine() {
        var first = document.querySelector('.linerow');
        var copy = first.cloneNode(true);
        copy.querySelectorAll('input').forEach(function (input) { input.value = ''; });
        copy.querySelector('select').value = '';
        document.getElementById('lines').appendChild(copy);
    }
    function fillCost(select) {
        var cost = select.options[select.selectedIndex].getAttribute('data-cost');
        select.parentNode.querySelector('input[name="unit_cost[]"]').value = cost || '';
    }
</script>

<?php include 'footer.php'; ?>