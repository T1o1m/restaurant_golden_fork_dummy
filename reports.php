<?php
include('admin_init.php');
require_role(['Admin', 'Manager']);

$period = $_GET['period'] ?? 'daily';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if ($period === 'weekly') {
    $from = date('Y-m-d', strtotime('-6 days'));
    $to = date('Y-m-d');
} elseif ($period === 'monthly') {
    $from = date('Y-m-01');
    $to = date('Y-m-t');
} elseif ($period === 'daily') {
    $from = date('Y-m-d');
    $to = date('Y-m-d');
}

$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) total_res, COALESCE(SUM(guests),0) total_guests FROM reservations WHERE res_date BETWEEN ? AND ?');
mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
mysqli_stmt_execute($stmt);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$stmt = mysqli_prepare($conn, "SELECT DATE_FORMAT(res_time, '%H:00') slot, COUNT(*) total FROM reservations WHERE res_date BETWEEN ? AND ? GROUP BY slot ORDER BY total DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
mysqli_stmt_execute($stmt);
$peak = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$stmt = mysqli_prepare($conn, 'SELECT DAYNAME(res_date) day_name, COUNT(*) total FROM reservations WHERE res_date BETWEEN ? AND ? GROUP BY day_name ORDER BY total DESC LIMIT 1');
mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
mysqli_stmt_execute($stmt);
$popularDay = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$dailyRows = [];
$stmt = mysqli_prepare($conn, 'SELECT res_date, COUNT(*) total_res, COALESCE(SUM(guests),0) guests FROM reservations WHERE res_date BETWEEN ? AND ? GROUP BY res_date ORDER BY res_date ASC');
mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) { $dailyRows[] = $r; }

$labels = array_map(fn($r) => date('d M', strtotime($r['res_date'])), $dailyRows);
$values = array_map(fn($r) => (int)$r['guests'], $dailyRows);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Reports & Analytics</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php admin_base_styles(); ?>
</head><body>
<?php render_admin_sidebar('reports'); ?>
<div class="main-content">
    <h1 class="section-title">Reports & Analytics</h1>
    <form method="get" class="card" style="margin-bottom:14px; display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
        <div><label class="muted">Period</label>
            <select name="period">
                <option value="daily" <?php echo $period==='daily'?'selected':''; ?>>Daily</option>
                <option value="weekly" <?php echo $period==='weekly'?'selected':''; ?>>Weekly</option>
                <option value="monthly" <?php echo $period==='monthly'?'selected':''; ?>>Monthly</option>
                <option value="custom" <?php echo $period==='custom'?'selected':''; ?>>Custom</option>
            </select>
        </div>
        <div><label class="muted">From</label><input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>"></div>
        <div><label class="muted">To</label><input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>"></div>
        <button class="btn" type="submit">Apply</button>
    </form>

    <div class="row" style="margin-bottom:14px;">
        <div class="card"><h4>Total Reservations</h4><h2><?php echo (int)$summary['total_res']; ?></h2></div>
        <div class="card"><h4>Guests Per Period</h4><h2><?php echo (int)$summary['total_guests']; ?></h2></div>
        <div class="card"><h4>Most Busy Time</h4><h2><?php echo htmlspecialchars($peak['slot'] ?? 'N/A'); ?></h2></div>
        <div class="card"><h4>Popular Reservation Day</h4><h2><?php echo htmlspecialchars($popularDay['day_name'] ?? 'N/A'); ?></h2></div>
    </div>

    <div class="card" style="margin-bottom:14px;">
        <h3 style="margin-bottom:8px;">Guests Per Day</h3>
        <canvas id="guestChart" height="120"></canvas>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Date</th><th>Reservations</th><th>Guests</th></tr></thead>
            <tbody>
            <?php foreach ($dailyRows as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['res_date']); ?></td>
                    <td><?php echo (int)$r['total_res']; ?></td>
                    <td><?php echo (int)$r['guests']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
const ctx = document.getElementById('guestChart');
if (ctx) {
    new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: { labels: <?php echo json_encode($labels); ?>, datasets: [{ data: <?php echo json_encode($values); ?>, borderColor: '#c5a059', backgroundColor: 'rgba(197,160,89,0.2)', fill: true, tension: 0.3 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { color: '#aaa', stepSize: 1 }, grid: { color: '#2b2b2b' } }, x: { ticks: { color: '#aaa' }, grid: { display: false } } } }
    });
}
</script>
</body></html>
