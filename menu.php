<?php
include('admin_init.php');
require_role(['Admin', 'Manager']);

if (isset($_POST['save_item'])) {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['item_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $image_url = trim($_POST['image_url'] ?? '');
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    if ($name !== '' && $price >= 0) {
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, 'UPDATE menu_items SET item_name = ?, description = ?, price = ?, image_url = ?, is_available = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'ssdsii', $name, $description, $price, $image_url, $is_available, $id);
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO menu_items (item_name, description, price, image_url, is_available) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ssdsi', $name, $description, $price, $image_url, $is_available);
        }
        mysqli_stmt_execute($stmt);
    }
    header('Location: menu.php');
    exit();
}

if (isset($_POST['delete_item'])) {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM menu_items WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
    }
    header('Location: menu.php');
    exit();
}

$items = mysqli_query($conn, 'SELECT * FROM menu_items ORDER BY id DESC');
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Menu Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<?php admin_base_styles(); ?>
</head><body>
<?php render_admin_sidebar('menu'); ?>
<div class="main-content">
    <h1 class="section-title">Menu Management</h1>

    <div class="card" style="margin-bottom:14px;">
        <h3 style="margin-bottom:8px;">Add Menu Item</h3>
        <form method="post" class="row" style="grid-template-columns:2fr 2fr 1fr 2fr auto auto; align-items:end;">
            <div><label class="muted">Item Name</label><input name="item_name" required></div>
            <div><label class="muted">Description</label><input name="description"></div>
            <div><label class="muted">Price</label><input type="number" step="0.01" name="price" required></div>
            <div><label class="muted">Image URL</label><input name="image_url"></div>
            <div><label><input type="checkbox" name="is_available" checked> Available</label></div>
            <button class="btn" type="submit" name="save_item">Save</button>
        </form>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Image</th><th>Name</th><th>Description</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($m = mysqli_fetch_assoc($items)): ?>
                <tr>
                    <form method="post">
                        <td>
                            <?php if (!empty($m['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($m['image_url']); ?>" alt="food" style="width:80px; height:60px; object-fit:cover; border-radius:6px; border:1px solid #444;">
                            <?php else: ?>
                                <span class="muted">No image</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
                            <input name="item_name" value="<?php echo htmlspecialchars($m['item_name']); ?>">
                        </td>
                        <td><input name="description" value="<?php echo htmlspecialchars($m['description']); ?>"></td>
                        <td><input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($m['price']); ?>"></td>
                        <td>
                            <label><input type="checkbox" name="is_available" <?php echo ((int)$m['is_available'] === 1) ? 'checked' : ''; ?>> Available</label>
                            <input name="image_url" value="<?php echo htmlspecialchars($m['image_url']); ?>" placeholder="Image URL" style="margin-top:6px;">
                        </td>
                        <td>
                            <button class="btn" type="submit" name="save_item">Update</button>
                            <button class="btn btn-danger" type="submit" name="delete_item" onclick="return confirm('Delete item?')">Delete</button>
                        </td>
                    </form>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body></html>
