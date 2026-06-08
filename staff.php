<?php
include('admin_init.php');
require_role(['Admin']);

if (isset($_POST['save_staff'])) {
    $id = intval($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? 'Staff';

    if ($username !== '' && in_array($role, ['Admin', 'Manager', 'Staff'])) {
        if ($id > 0) {
            if ($password !== '') {
                $stmt = mysqli_prepare($conn, 'UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'sssi', $username, $password, $role, $id);
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE users SET username = ?, role = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'ssi', $username, $role, $id);
            }
        } else {
            if ($password === '') {
                $password = '123456';
            }
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sss', $username, $password, $role);
        }
        mysqli_stmt_execute($stmt);
    }
    header('Location: staff.php');
    exit();
}

if (isset($_POST['delete_staff'])) {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
    }
    header('Location: staff.php');
    exit();
}

$users = mysqli_query($conn, 'SELECT * FROM users ORDER BY id ASC');
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Staff Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<?php admin_base_styles(); ?>
</head><body>
<?php render_admin_sidebar('staff'); ?>
<div class="main-content">
    <h1 class="section-title">Staff Management</h1>

    <div class="card" style="margin-bottom:14px;">
        <h3 style="margin-bottom:8px;">Add Staff Account</h3>
        <form method="post" class="row" style="grid-template-columns:2fr 2fr 1fr auto; align-items:end;">
            <div><label class="muted">Username</label><input name="username" required></div>
            <div><label class="muted">Password</label><input name="password" placeholder="Default 123456 if blank"></div>
            <div><label class="muted">Role</label>
                <select name="role">
                    <option>Admin</option>
                    <option>Manager</option>
                    <option selected>Staff</option>
                </select>
            </div>
            <button class="btn" name="save_staff" type="submit">Save</button>
        </form>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Username</th><th>Password</th><th>Role</th><th>Access Summary</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($u = mysqli_fetch_assoc($users)): ?>
                <tr>
                    <form method="post">
                        <td>
                            <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                            <input name="username" value="<?php echo htmlspecialchars($u['username']); ?>">
                        </td>
                        <td><input name="password" placeholder="Leave blank to keep current"></td>
                        <td>
                            <select name="role">
                                <?php foreach (['Admin','Manager','Staff'] as $r): ?>
                                    <option value="<?php echo $r; ?>" <?php echo (($u['role'] ?? 'Admin') === $r) ? 'selected' : ''; ?>><?php echo $r; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="muted">
                            <?php if (($u['role'] ?? 'Admin') === 'Staff'): ?>
                                Booking view/update only.
                            <?php elseif (($u['role'] ?? 'Admin') === 'Manager'): ?>
                                Reservations, reports, tables.
                            <?php else: ?>
                                Full system access.
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn" name="save_staff" type="submit">Update</button>
                            <button class="btn btn-danger" name="delete_staff" type="submit" onclick="return confirm('Delete staff account?')">Delete</button>
                        </td>
                    </form>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body></html>
