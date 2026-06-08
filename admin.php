<?php
include('admin_init.php');
include_once('email_helper.php');

$view = $_GET['view'] ?? 'dashboard';
if (!in_array($view, ['dashboard', 'reservations'])) {
    $view = 'dashboard';
}

if (isset($_POST['save_reservation'])) {
    $id = intval($_POST['id'] ?? 0);
    $res_date = $_POST['res_date'] ?? '';
    $res_time = $_POST['res_time'] ?? '';
    $guests = max(1, intval($_POST['guests'] ?? 1));
    $status = $_POST['status'] ?? 'Pending';
    $table_id = intval($_POST['table_id'] ?? 0);

    if ($id > 0 && in_array($status, ['Pending', 'Confirmed', 'Completed', 'Cancelled', 'Rejected'])) {
        // Get current reservation status before updating
        $checkStmt = mysqli_prepare($conn, 'SELECT name, email, status FROM reservations WHERE id = ?');
        mysqli_stmt_bind_param($checkStmt, 'i', $id);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);
        $oldReservation = mysqli_fetch_assoc($checkResult);

        if ($table_id <= 0) {
            $table_id = null;
            $stmt = mysqli_prepare($conn, 'UPDATE reservations SET res_date = ?, res_time = ?, guests = ?, status = ?, table_id = NULL WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'ssisi', $res_date, $res_time, $guests, $status, $id);
        } else {
            $stmt = mysqli_prepare($conn, 'UPDATE reservations SET res_date = ?, res_time = ?, guests = ?, status = ?, table_id = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'ssisii', $res_date, $res_time, $guests, $status, $table_id, $id);
        }
        mysqli_stmt_execute($stmt);

        // Send status update email if status has changed
        if ($oldReservation && $oldReservation['status'] !== $status && in_array($status, ['Confirmed', 'Rejected'])) {
            $reject_reason = (isset($_POST['reject_reason']) && $status === 'Rejected') ? trim($_POST['reject_reason']) : '';
            @send_status_update_email($oldReservation['email'], $oldReservation['name'], $res_date, $res_time, $status, $reject_reason);
        }

        header('Location: admin.php?view=reservations&msg=' . urlencode('Reservation updated successfully.'));
        exit();
    }
}

if (isset($_POST['delete_reservation'])) {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM reservations WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        header('Location: admin.php?view=reservations&msg=' . urlencode('Reservation deleted.'));
        exit();
    }
}

if (isset($_POST['mark_notification_read'])) {
    $nid = intval($_POST['notification_id'] ?? 0);
    if ($nid > 0) {
        $stmt = mysqli_prepare($conn, 'UPDATE notifications SET is_read = 1 WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $nid);
        mysqli_stmt_execute($stmt);
    }
    header('Location: admin.php');
    exit();
}

$tables = [];
$tblRes = mysqli_query($conn, 'SELECT id, table_name, capacity, is_active FROM restaurant_tables ORDER BY table_name ASC');
while ($row = mysqli_fetch_assoc($tblRes)) {
    $tables[] = $row;
}

$today = date('Y-m-d');

$totalToday = 0;
$totalCustomers = 0;
$peakHour = 'N/A';
$totalTables = 0;
$availableTables = 0;

// Fixed: Use prepared statement for res_date query
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) c FROM reservations WHERE res_date = ?");
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res) { $totalToday = (int)(mysqli_fetch_assoc($res)['c'] ?? 0); }

$res = mysqli_query($conn, 'SELECT COALESCE(SUM(guests),0) g FROM reservations');
if ($res) { $totalCustomers = (int)(mysqli_fetch_assoc($res)['g'] ?? 0); }

$res = mysqli_query($conn, "SELECT DATE_FORMAT(res_time, '%H:00') h, COUNT(*) c FROM reservations GROUP BY h ORDER BY c DESC LIMIT 1");
if ($res && mysqli_num_rows($res) > 0) {
    $peakHour = mysqli_fetch_assoc($res)['h'];
}

$res = mysqli_query($conn, 'SELECT COUNT(*) c FROM restaurant_tables WHERE is_active = 1');
if ($res) { $totalTables = (int)(mysqli_fetch_assoc($res)['c'] ?? 0); }

$occupied = 0;
// Fixed: Use prepared statement for date and status query
$stmt = mysqli_prepare($conn, "SELECT COUNT(DISTINCT table_id) c FROM reservations WHERE res_date = ? AND table_id IS NOT NULL AND status IN ('Pending','Confirmed','Completed')");
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res) { $occupied = (int)(mysqli_fetch_assoc($res)['c'] ?? 0); }
$availableTables = max(0, $totalTables - $occupied);

$chartDates = [];
$chartCounts = [];
$chartQuery = mysqli_query($conn, "SELECT res_date, COUNT(*) total FROM reservations GROUP BY res_date ORDER BY res_date ASC");
while ($r = mysqli_fetch_assoc($chartQuery)) {
    $chartDates[] = date('d M', strtotime($r['res_date']));
    $chartCounts[] = (int)$r['total'];
}

$unreadNotifications = [];
$notifRes = mysqli_query($conn, 'SELECT id, title, message, created_at FROM notifications WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5');
while ($n = mysqli_fetch_assoc($notifRes)) {
    $unreadNotifications[] = $n;
}

$order = (isset($_GET['sort']) && $_GET['sort'] === 'desc') ? 'DESC' : 'ASC';
$toggle = ($order === 'ASC') ? 'desc' : 'asc';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | The Golden Fork</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php admin_base_styles(); ?>
</head>
<body>
<?php render_admin_sidebar($view === 'reservations' ? 'reservations' : 'dashboard'); ?>

<div class="main-content">
    <?php if (isset($_GET['msg'])): ?>
        <div class="notification"><?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>

    <?php if ($view === 'dashboard'): ?>
        <h1 class="section-title">Dashboard Overview</h1>
        <div class="row" style="margin-bottom:14px;">
            <div class="card"><h4>Total Reservations Today</h4><h2><?php echo $totalToday; ?></h2></div>
            <div class="card"><h4>Total Customers</h4><h2><?php echo $totalCustomers; ?></h2></div>
            <div class="card"><h4>Peak Hour</h4><h2><?php echo htmlspecialchars($peakHour); ?></h2></div>
            <div class="card"><h4>Available Tables</h4><h2><?php echo $availableTables . ' / ' . $totalTables; ?></h2></div>
        </div>

        <div class="row" style="grid-template-columns:2fr 1fr; align-items:start;">
            <div class="card">
                <h3 style="margin-bottom:10px;">Reservations Trend</h3>
                <canvas id="trendChart" height="120"></canvas>
            </div>
            <div class="card">
                <h3 style="margin-bottom:10px;">New Booking Alerts</h3>
                <?php if (count($unreadNotifications) === 0): ?>
                    <p class="muted">No unread notifications.</p>
                <?php else: ?>
                    <?php foreach ($unreadNotifications as $n): ?>
                        <div style="border-bottom:1px solid #333; padding:8px 0;">
                            <strong><?php echo htmlspecialchars($n['title']); ?></strong>
                            <p class="muted" style="font-size:13px;"><?php echo htmlspecialchars($n['message']); ?></p>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:6px;">
                                <small class="muted"><?php echo htmlspecialchars($n['created_at']); ?></small>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="notification_id" value="<?php echo (int)$n['id']; ?>">
                                    <button class="btn btn-muted" style="padding:5px 8px;" name="mark_notification_read" type="submit">Mark read</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h1 class="section-title">Reservation Management</h1>
            <a class="btn" href="admin.php?view=reservations&sort=<?php echo $toggle; ?>">Sort: <?php echo htmlspecialchars($order); ?></a>
        </div>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Guests</th>
                        <th>Status</th>
                        <th>Table</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $reservations = mysqli_query($conn, "SELECT * FROM reservations ORDER BY res_date $order, res_time $order");
                while ($row = mysqli_fetch_assoc($reservations)):
                ?>
                    <tr>
                        <form method="post">
                            <td>
                                <strong><?php echo htmlspecialchars($row['name']); ?></strong><br>
                                <small class="muted"><?php echo htmlspecialchars($row['email']); ?></small>
                                <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                            </td>
                            <td><input type="date" name="res_date" value="<?php echo htmlspecialchars($row['res_date']); ?>"></td>
                            <td><input type="time" name="res_time" value="<?php echo date('H:i', strtotime($row['res_time'])); ?>"></td>
                            <td><input type="number" min="1" name="guests" value="<?php echo (int)$row['guests']; ?>"></td>
                            <td>
                                <span class="badge status-<?php echo htmlspecialchars($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                                <select name="status" style="margin-top:8px;">
                                    <?php
                                    $allStatuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled', 'Rejected'];
                                    foreach ($allStatuses as $s):
                                    ?>
                                        <option value="<?php echo $s; ?>" <?php echo ($row['status'] === $s) ? 'selected' : ''; ?>><?php echo $s; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="table_id">
                                    <option value="0">Unassigned</option>
                                    <?php foreach ($tables as $t): ?>
                                        <?php if ((int)$t['is_active'] !== 1) continue; ?>
                                        <option value="<?php echo (int)$t['id']; ?>" <?php echo ((int)$row['table_id'] === (int)$t['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($t['table_name']); ?> (<?php echo (int)$t['capacity']; ?> pax)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td style="min-width:230px;">
                                <button class="btn" type="submit" name="save_reservation">Save</button>
                                <button class="btn btn-danger" type="submit" name="delete_reservation" onclick="return confirm('Delete this reservation?')">Delete</button>
                                <?php if ($row['status'] === 'Pending'): ?>
                                    <a class="btn" style="display:inline-block; margin-top:8px; text-decoration:none;" href="sendmail.php?action=confirm&id=<?php echo (int)$row['id']; ?>">Approve</a>
                                    <button type="button" class="btn btn-danger" style="margin-top:8px;" onclick="rejectWithReason(<?php echo (int)$row['id']; ?>)">Reject</button>
                                <?php elseif ($row['status'] === 'Confirmed'): ?>
                                    <a class="btn btn-muted" style="display:inline-block; margin-top:8px; text-decoration:none;" href="sendmail.php?action=reminder&id=<?php echo (int)$row['id']; ?>">Send Reminder</a>
                                <?php endif; ?>
                            </td>
                        </form>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<form id="rejectForm" method="post" action="sendmail.php" style="display:none;">
    <input type="hidden" name="action" value="reject">
    <input type="hidden" name="id" id="rejectId">
    <input type="hidden" name="reject_reason" id="rejectReason">
</form>

<script>
function rejectWithReason(id) {
    const reason = prompt('Please write rejection reason:');
    if (reason === null) return;
    if (!reason.trim()) {
        alert('Rejection reason is required.');
        return;
    }
    document.getElementById('rejectId').value = id;
    document.getElementById('rejectReason').value = reason.trim();
    document.getElementById('rejectForm').submit();
}

const c = document.getElementById('trendChart');
if (c) {
    new Chart(c.getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chartDates); ?>,
            datasets: [{
                label: 'Reservations',
                data: <?php echo json_encode($chartCounts); ?>,
                backgroundColor: '#c5a059',
                borderRadius: 6
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { color: '#aaa', stepSize: 1 }, grid: { color: '#2b2b2b' } },
                x: { ticks: { color: '#aaa' }, grid: { display: false } }
            }
        }
    });
}
</script>
</body>
</html>
