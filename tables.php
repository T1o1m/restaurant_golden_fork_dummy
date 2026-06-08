<?php
include('admin_init.php');
require_role(['Admin', 'Manager']);

if (isset($_POST['save_table'])) {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['table_name'] ?? '');
    $capacity = max(1, intval($_POST['capacity'] ?? 2));
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($name !== '') {
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, 'UPDATE restaurant_tables SET table_name = ?, capacity = ?, is_active = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'siii', $name, $capacity, $is_active, $id);
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO restaurant_tables (table_name, capacity, is_active) VALUES (?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sii', $name, $capacity, $is_active);
        }
        mysqli_stmt_execute($stmt);
    }
    header('Location: tables.php');
    exit();
}

if (isset($_POST['delete_table'])) {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM restaurant_tables WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
    }
    header('Location: tables.php');
    exit();
}

$check_date = $_GET['check_date'] ?? date('Y-m-d');
$check_time = $_GET['check_time'] ?? '19:00';

$busyIds = [];
$stmt = mysqli_prepare($conn, "SELECT DISTINCT table_id FROM reservations WHERE res_date = ? AND res_time = ? AND table_id IS NOT NULL AND status IN ('Pending','Confirmed','Completed')");
$timeWithSec = $check_time . ':00';
mysqli_stmt_bind_param($stmt, 'ss', $check_date, $timeWithSec);
mysqli_stmt_execute($stmt);
$rs = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($rs)) { $busyIds[] = (int)$r['table_id']; }

$tables = mysqli_query($conn, 'SELECT * FROM restaurant_tables ORDER BY table_name ASC');
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Table Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<?php admin_base_styles(); ?>
</head><body>
<?php render_admin_sidebar('tables'); ?>
<div class="main-content">
    <h1 class="section-title">Table Management</h1>

    <div class="card" style="margin-bottom:14px;">
        <h3 style="margin-bottom:10px;">Add New Table</h3>
        <form method="post" class="row" style="grid-template-columns:2fr 1fr auto auto; align-items:end;">
            <div><label class="muted">Table Name</label><input name="table_name" placeholder="T7" required></div>
            <div><label class="muted">Capacity</label><input type="number" min="1" name="capacity" value="4" required></div>
            <div><label class="muted"><input type="checkbox" name="is_active" checked> Active</label></div>
            <button class="btn" type="submit" name="save_table">Save</button>
        </form>
    </div>

    <div class="card" style="margin-bottom:14px;">
        <h3 style="margin-bottom:10px;">Table Availability</h3>
        <form method="get" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
            <div><label class="muted">Date</label><input type="date" name="check_date" value="<?php echo htmlspecialchars($check_date); ?>"></div>
            <div><label class="muted">Time</label><input type="time" name="check_time" value="<?php echo htmlspecialchars($check_time); ?>"></div>
            <button class="btn" type="submit">Check</button>
        </form>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Table</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($t = mysqli_fetch_assoc($tables)): ?>
                <tr>
                    <form method="post">
                        <td>
                            <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
                            <input name="table_name" value="<?php echo htmlspecialchars($t['table_name']); ?>" required>
                        </td>
                        <td><input type="number" min="1" name="capacity" value="<?php echo (int)$t['capacity']; ?>"></td>
                        <td>
                            <?php if ((int)$t['is_active'] === 0): ?>
                                <span class="badge status-Cancelled">Disabled</span>
                            <?php elseif (in_array((int)$t['id'], $busyIds)): ?>
                                <span class="badge status-Rejected">Busy</span>
                            <?php else: ?>
                                <span class="badge status-Confirmed">Available</span>
                            <?php endif; ?>
                            <div style="margin-top:8px;"><label><input type="checkbox" name="is_active" <?php echo ((int)$t['is_active'] === 1) ? 'checked' : ''; ?>> Active</label></div>
                        </td>
                        <td>
                            <button class="btn" type="submit" name="save_table">Update</button>
                            <button class="btn btn-danger" type="submit" name="delete_table" onclick="return confirm('Delete table?')">Delete</button>
                        </td>
                    </form>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body></html>
