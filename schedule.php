<?php
include('admin_init.php');
require_role(['Admin', 'Manager']);

if (isset($_POST['save_hours'])) {
    $open = $_POST['opening_time'] ?? '10:00:00';
    $close = $_POST['closing_time'] ?? '22:00:00';
    $interval = max(15, intval($_POST['slot_interval_minutes'] ?? 60));

    $stmt = mysqli_prepare($conn, 'REPLACE INTO system_settings (setting_key, setting_value) VALUES (?, ?)');
    $k = 'opening_time'; mysqli_stmt_bind_param($stmt, 'ss', $k, $open); mysqli_stmt_execute($stmt);
    $k = 'closing_time'; mysqli_stmt_bind_param($stmt, 'ss', $k, $close); mysqli_stmt_execute($stmt);
    $k = 'slot_interval_minutes'; $v = (string)$interval; mysqli_stmt_bind_param($stmt, 'ss', $k, $v); mysqli_stmt_execute($stmt);

    header('Location: schedule.php?msg=' . urlencode('Opening hours updated.'));
    exit();
}

if (isset($_POST['generate_slots'])) {
    $open = get_setting($conn, 'opening_time', '10:00:00');
    $close = get_setting($conn, 'closing_time', '22:00:00');
    $interval = max(15, intval(get_setting($conn, 'slot_interval_minutes', '60')));

    mysqli_query($conn, 'DELETE FROM time_slots');
    $start = strtotime($open);
    $end = strtotime($close);
    while ($start < $end) {
        $slot = date('H:i:s', $start);
        $stmt = mysqli_prepare($conn, 'INSERT INTO time_slots (slot_time, is_active) VALUES (?, 1)');
        mysqli_stmt_bind_param($stmt, 's', $slot);
        mysqli_stmt_execute($stmt);
        $start = strtotime('+' . $interval . ' minutes', $start);
    }
    header('Location: schedule.php?msg=' . urlencode('Time slots regenerated.'));
    exit();
}

if (isset($_POST['add_blocked_date'])) {
    $d = $_POST['blocked_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    if ($d !== '') {
        $stmt = mysqli_prepare($conn, 'INSERT IGNORE INTO blocked_dates (blocked_date, reason) VALUES (?, ?)');
        mysqli_stmt_bind_param($stmt, 'ss', $d, $reason);
        mysqli_stmt_execute($stmt);
    }
    header('Location: schedule.php');
    exit();
}

if (isset($_POST['delete_blocked_date'])) {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM blocked_dates WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
    }
    header('Location: schedule.php');
    exit();
}

$opening_time = get_setting($conn, 'opening_time', '10:00:00');
$closing_time = get_setting($conn, 'closing_time', '22:00:00');
$slot_interval_minutes = get_setting($conn, 'slot_interval_minutes', '60');
$slots = mysqli_query($conn, 'SELECT * FROM time_slots ORDER BY slot_time ASC');
$blocked = mysqli_query($conn, 'SELECT * FROM blocked_dates ORDER BY blocked_date ASC');
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Time Slot Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<?php admin_base_styles(); ?>
</head><body>
<?php render_admin_sidebar('schedule'); ?>
<div class="main-content">
    <?php if (isset($_GET['msg'])): ?><div class="notification"><?php echo htmlspecialchars($_GET['msg']); ?></div><?php endif; ?>
    <h1 class="section-title">Time Slot Management</h1>

    <div class="card" style="margin-bottom:14px;">
        <h3 style="margin-bottom:10px;">Opening Hours</h3>
        <form method="post" class="row" style="grid-template-columns:1fr 1fr 1fr auto; align-items:end;">
            <div><label class="muted">Open</label><input type="time" step="1" name="opening_time" value="<?php echo htmlspecialchars(substr($opening_time,0,5)); ?>"></div>
            <div><label class="muted">Close</label><input type="time" step="1" name="closing_time" value="<?php echo htmlspecialchars(substr($closing_time,0,5)); ?>"></div>
            <div><label class="muted">Slot Interval (minutes)</label><input type="number" min="15" name="slot_interval_minutes" value="<?php echo (int)$slot_interval_minutes; ?>"></div>
            <button class="btn" type="submit" name="save_hours">Save</button>
        </form>
        <form method="post" style="margin-top:10px;">
            <button class="btn btn-muted" type="submit" name="generate_slots">Regenerate Time Slots</button>
        </form>
    </div>

    <div class="row" style="grid-template-columns:1fr 1fr;">
        <div class="card">
            <h3 style="margin-bottom:10px;">Current Time Slots</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(100px,1fr)); gap:8px;">
                <?php while ($s = mysqli_fetch_assoc($slots)): ?>
                    <div style="padding:8px; border:1px solid #333; border-radius:6px; text-align:center;"><?php echo date('h:i A', strtotime($s['slot_time'])); ?></div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="card">
            <h3 style="margin-bottom:10px;">Blocked Dates</h3>
            <form method="post" class="row" style="grid-template-columns:1fr 1fr auto; align-items:end; margin-bottom:10px;">
                <div><label class="muted">Date</label><input type="date" name="blocked_date" required></div>
                <div><label class="muted">Reason</label><input name="reason" placeholder="Holiday / Fully booked"></div>
                <button class="btn" type="submit" name="add_blocked_date">Add</button>
            </form>
            <table>
                <thead><tr><th>Date</th><th>Reason</th><th></th></tr></thead>
                <tbody>
                <?php while ($b = mysqli_fetch_assoc($blocked)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($b['blocked_date']); ?></td>
                        <td><?php echo htmlspecialchars($b['reason']); ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
                                <button class="btn btn-danger" name="delete_blocked_date" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body></html>
