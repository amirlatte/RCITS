<?php
require 'config.php';

$message = '';

// Handle add, update, delete (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();

    if (isset($_POST['delete_id'])) {
        $delete_id = (int)$_POST['delete_id'];
        try {
            $delete_stmt = $conn->prepare("DELETE FROM category WHERE CategoryID = ?");
            $delete_stmt->bind_param("i", $delete_id);
            $delete_stmt->execute();
            $message = '<div class="message success">Category deleted successfully.</div>';
        } catch (mysqli_sql_exception $e) {
            $message = '<div class="message error">Cannot delete this category because items are using it.</div>';
        }
    } elseif (isset($_POST['category_name'])) {
        $category_name = trim($_POST['category_name']);
        $category_id = (int)$_POST['category_id'];

        if ($category_name === '') {
            $message = '<div class="message error">Category name is required.</div>';
        } else {
            try {
                if ($category_id > 0) {
                    $save_stmt = $conn->prepare("UPDATE category SET CategoryName = ? WHERE CategoryID = ?");
                    $save_stmt->bind_param("si", $category_name, $category_id);
                } else {
                    $save_stmt = $conn->prepare("INSERT INTO category (CategoryName) VALUES (?)");
                    $save_stmt->bind_param("s", $category_name);
                }
                $save_stmt->execute();
                header("Location: CategoryList.php");
                exit();
            } catch (mysqli_sql_exception $e) {
                $message = '<div class="message error">This category already exists.</div>';
            }
        }
    }
}

// Edit mode
$edit_category = null;
if (is_admin() && isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_stmt = $conn->prepare("SELECT CategoryID, CategoryName FROM category WHERE CategoryID = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_category = $edit_stmt->get_result()->fetch_assoc();
}

$categories_result = $conn->query("SELECT c.CategoryID, c.CategoryName, COUNT(i.ItemID) AS item_count
                                   FROM category c
                                   LEFT JOIN item i ON i.CategoryID = c.CategoryID
                                   GROUP BY c.CategoryID, c.CategoryName
                                   ORDER BY c.CategoryName ASC");

$page_title = 'Categories';
$active = 'categories';
include 'header.php';
?>

<?php if (is_admin()): ?>
    <form method="POST" class="linerow">
        <input type="hidden" name="category_id" value="<?= $edit_category ? htmlspecialchars($edit_category['CategoryID']) : 0 ?>">
        <input type="text" name="category_name" class="forminput" placeholder="Category name"
               value="<?= $edit_category ? htmlspecialchars($edit_category['CategoryName']) : '' ?>" required>
        <button type="submit" class="addbutton" style="height:41px;">
            <i class="fas fa-save"></i> <?= $edit_category ? 'Update' : 'Add' ?>
        </button>
    </form>
<?php endif; ?>

<table class="datalist">
    <thead>
        <tr><th>Category</th><th>Items</th><?php if (is_admin()): ?><th>Action</th><?php endif; ?></tr>
    </thead>
    <tbody>
    <?php while ($category = $categories_result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($category['CategoryName']) ?></td>
            <td><?= htmlspecialchars($category['item_count']) ?></td>
            <?php if (is_admin()): ?>
            <td>
                <form method="POST" class="actions" onsubmit="return confirm('Delete this category?');">
                    <a href="CategoryList.php?edit=<?= urlencode($category['CategoryID']) ?>" class="addbutton"><i class="fas fa-edit"></i> Edit</a>
                    <input type="hidden" name="delete_id" value="<?= htmlspecialchars($category['CategoryID']) ?>">
                    <button type="submit" class="deletebutton"><i class="fas fa-trash"></i> Delete</button>
                </form>
            </td>
            <?php endif; ?>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>