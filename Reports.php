<?php
require 'config.php';

$message = '';

// Date range (default: this month)
$from = (isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'])) ? $_GET['from'] : date('Y-m-01');
$to = (isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])) ? $_GET['to'] : date('Y-m-d');
if ($from > $to) {
    $temp = $from;
    $from = $to;
    $to = $temp;
    $message = '<div class="message error">The start date was after the end date, so they were swapped.</div>';
}

// Report 1: current stock level
$stock_result = $conn->query("SELECT i.ItemName, i.ItemUnit, i.ItemQuantity, i.ItemMinStock, i.ItemCost, c.CategoryName
                              FROM item i
                              JOIN category c ON i.CategoryID = c.CategoryID
                              ORDER BY c.CategoryName ASC, i.ItemName ASC");

// Report 2: stock usage and wastage within the date range
$usage_stmt = $conn->prepare("SELECT i.ItemName, i.ItemUnit,
                                     SUM(CASE WHEN m.MovementType = 'OUT' THEN m.Quantity ELSE 0 END) AS used,
                                     SUM(CASE WHEN m.MovementType = 'WASTAGE' THEN m.Quantity ELSE 0 END) AS wasted
                              FROM stockmovement m
                              JOIN item i ON m.ItemID = i.ItemID
                              WHERE DATE(m.MovementDate) BETWEEN ? AND ?
                              GROUP BY i.ItemID, i.ItemName, i.ItemUnit
                              HAVING used > 0 OR wasted > 0
                              ORDER BY i.ItemName ASC");
$usage_stmt->bind_param("ss", $from, $to);
$usage_stmt->execute();
$usage_result = $usage_stmt->get_result();

// Report 3: wastage by reason within the date range
$reason_stmt = $conn->prepare("SELECT MovementNote, COUNT(*) AS times
                               FROM stockmovement
                               WHERE MovementType = 'WASTAGE' AND DATE(MovementDate) BETWEEN ? AND ?
                               GROUP BY MovementNote
                               ORDER BY times DESC");
$reason_stmt->bind_param("ss", $from, $to);
$reason_stmt->execute();
$reason_result = $reason_stmt->get_result();

$total_value = 0;

$page_title = 'Reports';
$active = 'reports';
include 'header.php';
?>

<style>
    @media print {
        .header, .sidebar, .footer, .noprint { display: none !important; }
        .maincontent { margin: 0; padding: 0; }
        .contentbox { box-shadow: none; }
    }
</style>

<form method="GET" class="linerow noprint">
    <div style="flex:1;">
        <label>From</label>
        <input type="date" name="from" class="forminput" value="<?= htmlspecialchars($from) ?>">
    </div>
    <div style="flex:1;">
        <label>To</label>
        <input type="date" name="to" class="forminput" value="<?= htmlspecialchars($to) ?>">
    </div>
    <div style="display:flex;align-items:flex-end;gap:8px;margin-bottom:18px;">
        <button type="submit" class="addbutton" style="height:43px;"><i class="fas fa-filter"></i> Filter</button>
        <button type="button" class="addbutton" style="height:43px;" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
    </div>
</form>

<h3>Current Stock Level</h3>
<table class="datalist">
    <thead>
        <tr><th>Item</th><th>Category</th><th>Quantity</th><th>Min Stock</th><th>Cost</th><th>Stock Value</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php if ($stock_result->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center;color:#888;">No items available.</td></tr>
    <?php else: ?>
        <?php while ($item = $stock_result->fetch_assoc()): ?>
            <?php
            $value = $item['ItemQuantity'] * $item['ItemCost'];
            $total_value += $value;
            $is_low = $item['ItemQuantity'] <= $item['ItemMinStock'];
            ?>
            <tr>
                <td><?= htmlspecialchars($item['ItemName']) ?></td>
                <td><?= htmlspecialchars($item['CategoryName']) ?></td>
                <td><?= htmlspecialchars($item['ItemQuantity']) ?> <?= htmlspecialchars($item['ItemUnit']) ?></td>
                <td><?= htmlspecialchars($item['ItemMinStock']) ?></td>
                <td>RM <?= number_format($item['ItemCost'], 2) ?></td>
                <td>RM <?= number_format($value, 2) ?></td>
                <td class="<?= $is_low ? 'lowstock' : '' ?>"><?= $is_low ? 'Low stock' : 'OK' ?></td>
            </tr>
        <?php endwhile; ?>
        <tr>
            <td colspan="5" style="text-align:right;"><strong>Total stock value</strong></td>
            <td colspan="2"><strong>RM <?= number_format($total_value, 2) ?></strong></td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>

<h3>Stock Usage and Wastage (<?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?>)</h3>
<table class="datalist">
    <thead>
        <tr><th>Item</th><th>Used (Stock Out)</th><th>Wasted</th></tr>
    </thead>
    <tbody>
    <?php if ($usage_result->num_rows === 0): ?>
        <tr><td colspan="3" style="text-align:center;color:#888;">No usage or wastage in this period.</td></tr>
    <?php else: ?>
        <?php while ($row = $usage_result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['ItemName']) ?></td>
                <td><?= htmlspecialchars($row['used']) ?> <?= htmlspecialchars($row['ItemUnit']) ?></td>
                <td class="<?= $row['wasted'] > 0 ? 'lowstock' : '' ?>"><?= htmlspecialchars($row['wasted']) ?> <?= htmlspecialchars($row['ItemUnit']) ?></td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<h3>Wastage by Reason (<?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?>)</h3>
<table class="datalist">
    <thead>
        <tr><th>Reason</th><th>Times Recorded</th></tr>
    </thead>
    <tbody>
    <?php if ($reason_result->num_rows === 0): ?>
        <tr><td colspan="2" style="text-align:center;color:#888;">No wastage in this period.</td></tr>
    <?php else: ?>
        <?php while ($row = $reason_result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['MovementNote']) ?></td>
                <td><?= htmlspecialchars($row['times']) ?></td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>