<?php
session_start();

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

include('db_config.php');

function ensure_admin_schema(mysqli $conn): void
{
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN IF NOT EXISTS role VARCHAR(20) NOT NULL DEFAULT 'Admin'");

    mysqli_query($conn, "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS table_id INT NULL");
    mysqli_query($conn, "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS reject_reason TEXT NULL");
    mysqli_query($conn, "ALTER TABLE reservations ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS restaurant_tables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        table_name VARCHAR(50) NOT NULL,
        capacity INT NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS time_slots (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slot_time TIME NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS blocked_dates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blocked_date DATE NOT NULL UNIQUE,
        reason VARCHAR(255) DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS menu_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(100) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image_url VARCHAR(255) DEFAULT NULL,
        is_available TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
        ('opening_time', '10:00:00'),
        ('closing_time', '22:00:00'),
        ('slot_interval_minutes', '60')");

    $tableCountResult = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM restaurant_tables');
    $tableCount = 0;
    if ($tableCountResult) {
        $row = mysqli_fetch_assoc($tableCountResult);
        $tableCount = (int)($row['total'] ?? 0);
    }

    if ($tableCount === 0) {
        mysqli_query($conn, "INSERT INTO restaurant_tables (table_name, capacity, is_active) VALUES
            ('T1', 2, 1), ('T2', 2, 1), ('T3', 4, 1), ('T4', 4, 1), ('T5', 6, 1), ('T6', 8, 1)");
    }

    $slotCountResult = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM time_slots');
    $slotCount = 0;
    if ($slotCountResult) {
        $row = mysqli_fetch_assoc($slotCountResult);
        $slotCount = (int)($row['total'] ?? 0);
    }

    if ($slotCount === 0) {
        $time = strtotime('10:00:00');
        $end = strtotime('21:00:00');
        while ($time <= $end) {
            $slot = date('H:i:s', $time);
            $stmt = mysqli_prepare($conn, 'INSERT INTO time_slots (slot_time, is_active) VALUES (?, 1)');
            mysqli_stmt_bind_param($stmt, 's', $slot);
            mysqli_stmt_execute($stmt);
            $time = strtotime('+60 minutes', $time);
        }
    }
}

function get_setting(mysqli $conn, string $key, string $default = ''): string
{
    $stmt = mysqli_prepare($conn, 'SELECT setting_value FROM system_settings WHERE setting_key = ?');
    mysqli_stmt_bind_param($stmt, 's', $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['setting_value'] ?? $default;
}

function render_admin_sidebar(string $active): void
{
    $role = $_SESSION['admin_role'] ?? 'Admin';
    $items = [
        'dashboard' => ['admin.php', 'fa-chart-line', 'Dashboard'],
        'reservations' => ['admin.php?view=reservations', 'fa-calendar-check', 'Reservations'],
        'confirmed' => ['confirmed.php', 'fa-check-circle', 'Confirmed'],
        'tables' => ['tables.php', 'fa-table', 'Tables'],
        'schedule' => ['schedule.php', 'fa-clock', 'Time Slots'],
        'reports' => ['reports.php', 'fa-chart-bar', 'Reports'],
        'menu' => ['menu.php', 'fa-utensils', 'Menu'],
        'staff' => ['staff.php', 'fa-users-cog', 'Staff'],
    ];

    echo '<div class="sidebar">';
    echo '<h2><i class="fas fa-utensils"></i> GOLDEN FORK</h2>';
    foreach ($items as $key => $item) {
        if ($role === 'Staff' && !in_array($key, ['dashboard', 'reservations', 'confirmed'])) {
            continue;
        }
        if ($role === 'Manager' && in_array($key, ['staff'])) {
            continue;
        }
        $cls = ($active === $key) ? 'active' : '';
        echo '<a class="' . $cls . '" href="' . htmlspecialchars($item[0]) . '"><i class="fas ' . $item[1] . '"></i> ' . htmlspecialchars($item[2]) . '</a>';
    }
    echo '<a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>';
    echo '</div>';
}

function require_role(array $allowedRoles): void
{
    $role = $_SESSION['admin_role'] ?? 'Admin';
    if (!in_array($role, $allowedRoles)) {
        header('Location: admin.php?msg=' . urlencode('Access denied for your role.'));
        exit();
    }
}

function admin_base_styles(): void
{
    echo '<style>
    :root { --primary: #c5a059; --bg: #121212; --card: #1e1e1e; --muted:#9a9a9a; }
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family: Segoe UI, sans-serif; background:var(--bg); color:#fff; display:flex; }
    .sidebar { width:250px; height:100vh; background:#000; position:fixed; padding:20px; border-right:1px solid #333; overflow:auto; }
    .sidebar h2 { color:var(--primary); font-size:1.2rem; margin-bottom:25px; text-align:center; }
    .sidebar a { display:block; color:#bbb; padding:12px; text-decoration:none; border-radius:6px; margin-bottom:6px; }
    .sidebar a:hover, .sidebar a.active { background:var(--card); color:var(--primary); }
    .sidebar i { margin-right:10px; }
    .main-content { margin-left:250px; width:calc(100% - 250px); padding:28px; }
    .card { background:var(--card); border:1px solid #333; border-radius:10px; padding:18px; }
    .notification { background:var(--primary); color:#000; padding:10px; border-radius:6px; margin-bottom:14px; }
    .row { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:12px; }
    .btn { background:var(--primary); color:#000; border:none; border-radius:6px; padding:9px 12px; cursor:pointer; font-weight:600; }
    .btn-danger { background:#c0392b; color:#fff; }
    .btn-muted { background:#333; color:#ddd; }
    table { width:100%; border-collapse:collapse; }
    th { background:#252525; color:var(--primary); text-align:left; padding:12px; }
    td { padding:10px; border-bottom:1px solid #333; vertical-align:top; }
    input, select, textarea { width:100%; background:#111; color:#fff; border:1px solid #444; border-radius:6px; padding:8px 10px; }
    .badge { padding:4px 10px; border-radius:14px; font-size:12px; font-weight:700; }
    .status-Pending { background:#5a4a00; color:#ffd700; }
    .status-Confirmed { background:#1b4d2e; color:#7cfc00; }
    .status-Rejected { background:#4d1b1b; color:#ff6b6b; }
    .status-Completed { background:#0e5f7a; color:#8be9fd; }
    .status-Cancelled { background:#555; color:#ddd; }
    .muted { color:var(--muted); }
    .section-title { margin-bottom:12px; }
    </style>';
}

ensure_admin_schema($conn);
