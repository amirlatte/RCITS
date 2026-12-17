<?php
require 'config.php';

// Handle delete action (admin only)
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    require_admin();

    $delete_id = (int)$_POST['delete_id'];

    try {
        $delete_stmt = $conn->prepare(
            "DELETE FROM item WHERE ItemID = ?"
        );

        $delete_stmt->bind_param("i", $delete_id);
        $delete_stmt->execute();

        if ($delete_stmt->affected_rows > 0) {
            $message = '<div class="message success">
                Item deleted successfully.
            </div>';
        } else {
            $message = '<div class="message error">
                Item not found.
            </div>';
        }

        $delete_stmt->close();

    } catch (mysqli_sql_exception $e) {
        $message = '<div class="message error">
            Cannot delete this item because it has stock or purchase records.
        </div>';
    }
}

// Search and filter
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

$filter_category = isset($_GET['category'])
    ? (int)$_GET['category']
    : 0;

$search = '%' . $q . '%';

// Retrieve inventory items
$items_query = "SELECT
                    i.ItemID,
                    i.ItemName,
                    i.ItemUnit,
                    i.ItemQuantity,
                    i.ItemMinStock,
                    i.ItemCost,
                    i.ItemExpiry,
                    c.CategoryName,
                    s.SupplierName
                FROM item i
                JOIN category c
                    ON i.CategoryID = c.CategoryID
                LEFT JOIN supplier s
                    ON i.SupplierID = s.SupplierID
                WHERE i.ItemName LIKE ?
                    AND (? = 0 OR i.CategoryID = ?)
                ORDER BY i.ItemName ASC";

$items_stmt = $conn->prepare($items_query);

$items_stmt->bind_param(
    "sii",
    $search,
    $filter_category,
    $filter_category
);

$items_stmt->execute();
$items_result = $items_stmt->get_result();

// Retrieve category options
$categories_result = $conn->query(
    "SELECT CategoryID, CategoryName
     FROM category
     ORDER BY CategoryName ASC"
);

// Expiry alert within 7 days
$expiry_limit = date('Y-m-d', strtotime('+7 days'));

$page_title = 'Item List';
$active = 'items';

include 'header.php';
?>

<!-- Delete notification -->

<!-- Add and Update success notifications -->
<?php if (isset($_GET['added']) && $_GET['added'] === '1'): ?>

    <div class="message success">
        Item added successfully! The new item is now available in the inventory list.
    </div>

<?php elseif (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>

    <div class="message success">
        Item updated successfully! The updated information is now available in the inventory list.
    </div>

<?php endif; ?>

<!-- Search and category filter -->
<form method="GET" class="linerow">

    <input
        type="text"
        name="q"
        class="forminput"
        placeholder="Search item name"
        value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
    >

    <select name="category" class="forminput">

        <option value="0">All Categories</option>

        <?php while ($category = $categories_result->fetch_assoc()): ?>

            <option
                value="<?= (int)$category['CategoryID'] ?>"
                <?= $filter_category === (int)$category['CategoryID']
                    ? 'selected' : '' ?>
            >
                <?= htmlspecialchars($category['CategoryName']) ?>
            </option>

        <?php endwhile; ?>

    </select>

    <button
        type="submit"
        class="addbutton"
        style="height:41px;"
    >
        <i class="fas fa-search"></i> Search
    </button>

</form>

<!-- Add Item button (Admin only) -->
<?php if (is_admin()): ?>

    <a href="AddItem.php" class="addbutton">
        <i class="fas fa-plus"></i> Add Item
    </a>

<?php endif; ?>

<!-- Inventory table -->
<table class="datalist">

    <thead>
        <tr>
            <th>Name</th>
            <th>Category</th>
            <th>Quantity</th>
            <th>Min Stock</th>
            <th>Cost</th>
            <th>Expiry</th>
            <th>Supplier</th>

            <?php if (is_admin()): ?>
                <th>Action</th>
            <?php endif; ?>
        </tr>
    </thead>

    <tbody>

    <?php if ($items_result->num_rows === 0): ?>

        <tr>
            <td
                colspan="<?= is_admin() ? 8 : 7 ?>"
                style="text-align:center;color:#888;"
            >
                No items found.
            </td>
        </tr>

    <?php else: ?>

        <?php while ($item = $items_result->fetch_assoc()): ?>

            <tr>

                <!-- Item Name -->
                <td>
                    <?= htmlspecialchars($item['ItemName']) ?>
                </td>

                <!-- Category -->
                <td>
                    <?= htmlspecialchars($item['CategoryName']) ?>
                </td>

                <!-- Quantity and low-stock indicator -->
                <td class="<?= $item['ItemQuantity'] <= $item['ItemMinStock']
                    ? 'lowstock' : '' ?>">

                    <?= htmlspecialchars($item['ItemQuantity']) ?>
                    <?= htmlspecialchars($item['ItemUnit']) ?>

                </td>

                <!-- Minimum Stock Level -->
                <td>
                    <?= htmlspecialchars($item['ItemMinStock']) ?>
                </td>

                <!-- Cost -->
                <td>
                    RM <?= number_format($item['ItemCost'], 2) ?>
                </td>

                <!-- Expiry Date and expiry indicator -->
                <td class="<?= (
                    $item['ItemExpiry'] &&
                    $item['ItemExpiry'] <= $expiry_limit
                ) ? 'lowstock' : '' ?>">

                    <?= $item['ItemExpiry']
                        ? htmlspecialchars($item['ItemExpiry'])
                        : '-' ?>

                </td>

                <!-- Supplier -->
                <td>
                    <?= $item['SupplierName']
                        ? htmlspecialchars($item['SupplierName'])
                        : '-' ?>
                </td>

                <!-- Edit and Delete actions (Admin only) -->
                <?php if (is_admin()): ?>

                    <td>

                        <form
                            method="POST"
                            class="actions"
                            onsubmit="return confirm('Are you sure you want to delete this item?');"
                        >

                            <a
                                href="EditItem.php?id=<?= urlencode($item['ItemID']) ?>"
                                class="addbutton"
                            >
                                <i class="fas fa-edit"></i> Edit
                            </a>

                            <input
                                type="hidden"
                                name="delete_id"
                                value="<?= (int)$item['ItemID'] ?>"
                            >

                            <button
                                type="submit"
                                class="deletebutton"
                            >
                                <i class="fas fa-trash"></i> Delete
                            </button>

                        </form>

                    </td>

                <?php endif; ?>

            </tr>

        <?php endwhile; ?>

    <?php endif; ?>

    </tbody>

</table>

<?php
$items_stmt->close();
include 'footer.php';
?>
