<?php
include('admin_init.php');

// Date range filter (default: show today's reservations)
$today = date('Y-m-d');
$from_date = isset($_GET['from_date']) && $_GET['from_date'] !== '' ? $_GET['from_date'] : $today;
$to_date   = isset($_GET['to_date']) && $_GET['to_date'] !== '' ? $_GET['to_date'] : $today;

// Ensure from_date is not greater than to_date
if ($from_date > $to_date) {
    $temp = $from_date;
    $from_date = $to_date;
    $to_date = $temp;
}

// Fetch ONLY Confirmed reservations for selected date range
$stmt = mysqli_prepare($conn, "SELECT * FROM reservations WHERE status='Confirmed' AND res_date BETWEEN ? AND ? ORDER BY res_date ASC, res_time ASC");
mysqli_stmt_bind_param($stmt, 'ss', $from_date, $to_date);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$current_date = ""; // Variable to track date grouping
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirmed Guests | THE GOLDEN FORK</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php admin_base_styles(); ?>
    <style>
        :root { --primary: #c5a059; --bg: #121212; --card: #1e1e1e; --text: #ffffff; }
        * { margin:0; padding:0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--bg); color: var(--text); display: flex; }

        .main-content { margin-left: 250px; width: calc(100% - 250px); padding: 40px; }
        
        /* Date Header Style */
        .date-divider { 
            background: linear-gradient(90deg, #2a2a2a, transparent);
            padding: 10px 20px;
            border-left: 4px solid var(--primary);
            margin: 30px 0 15px 0;
            font-size: 1.1rem;
            color: var(--primary);
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Guest Card Style */
        .guest-card {
            background: var(--card);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 10px;
            display: grid;
            grid-template-columns: 100px 1fr 150px 100px;
            align-items: center;
            border: 1px solid #333;
            transition: transform 0.2s;
        }
        .guest-card:hover { transform: scale(1.01); border-color: #444; }

        .time-slot { font-size: 1.2rem; font-weight: bold; color: var(--primary); }
        .guest-info h4 { margin-bottom: 5px; }
        .guest-info p { font-size: 0.85rem; color: #888; }
        .pax-count { text-align: center; background: #2a2a2a; padding: 5px; border-radius: 5px; font-weight: bold; }
        
        .special-req { font-size: 0.8rem; font-style: italic; color: #aaa; margin-top: 5px; }

        .filter-bar {
            background: var(--card);
            border: 1px solid #333;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: end;
            flex-wrap: wrap;
        }
        .filter-item { display: flex; flex-direction: column; gap: 6px; }
        .filter-item label { font-size: 0.8rem; color: #aaa; }
        .filter-item input[type="date"] {
            background: #111;
            color: #fff;
            border: 1px solid #444;
            border-radius: 6px;
            padding: 8px 10px;
        }
        .filter-btn {
            background: var(--primary);
            border: none;
            color: #000;
            font-weight: bold;
            border-radius: 6px;
            padding: 9px 14px;
            cursor: pointer;
        }
        .filter-reset {
            color: #bbb;
            text-decoration: none;
            border: 1px solid #444;
            border-radius: 6px;
            padding: 8px 12px;
        }

        @media print {
            .sidebar { display: none; }
            .main-content { margin: 0; width: 100%; }
            .guest-card { border: 1px solid #000; color: #000; background: #fff; }
            .date-divider { color: #000; border-left: 4px solid #000; }
        }
    </style>
</head>
<body>

    <?php render_admin_sidebar('confirmed'); ?>

    <!-- Main Content -->
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Confirmed Guest List</h1>
            <button onclick="window.print()" style="background: var(--primary); border:none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold;">
                <i class="fas fa-print"></i> Print Daily List
            </button>
        </div>

        <form class="filter-bar" method="get" action="confirmed.php">
            <div class="filter-item">
                <label for="from_date">From Date</label>
                <input type="date" id="from_date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
            </div>
            <div class="filter-item">
                <label for="to_date">To Date</label>
                <input type="date" id="to_date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
            </div>
            <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Apply</button>
            <a class="filter-reset" href="confirmed.php">Today</a>
        </form>

        <p style="color:#999; margin-bottom: 14px;">
            Showing confirmed reservations from <b style="color:#fff;"><?php echo date('d M Y', strtotime($from_date)); ?></b>
            to <b style="color:#fff;"><?php echo date('d M Y', strtotime($to_date)); ?></b>
        </p>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($result)): 
                // Grouping Logic: Display date header only when date changes
                $booking_date = date('l, d F Y', strtotime($row['res_date']));
                if ($current_date !== $booking_date) {
                    $current_date = $booking_date;
                    echo "<div class='date-divider'>$current_date</div>";
                }
            ?>
                <!-- Individual Guest Entry -->
                <div class="guest-card">
                    <div class="time-slot">
                        <?php echo date('H:i', strtotime($row['res_time'])); ?>
                    </div>
                    <div class="guest-info">
                        <h4><?php echo htmlspecialchars($row['name']); ?></h4>
                        <p><i class="fas fa-phone"></i> <?php echo $row['phone']; ?> | <i class="fas fa-envelope"></i> <?php echo $row['email']; ?></p>
                        <?php if(!empty($row['request'])): ?>
                            <div class="special-req">Note: "<?php echo htmlspecialchars($row['request']); ?>"</div>
                        <?php endif; ?>
                    </div>
                    <div class="pax-count">
                        <i class="fas fa-users"></i> <?php echo $row['guests']; ?> Guests
                    </div>
                    <div style="text-align: right;">
                        <span style="color: #27ae60; font-size: 0.8rem; font-weight: bold;">
                            <i class="fas fa-check"></i> CONFIRMED
                        </span>
                    </div>
                </div>

            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 100px; color: #666;">
                <i class="fas fa-calendar-times" style="font-size: 4rem; margin-bottom: 20px;"></i>
                <h3>No confirmed reservations for the selected date range.</h3>
                <p>Try another date range or approve new requests from the Reservation List.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Detection for Back Button Refresh (Security)
        window.onpageshow = function(event) {
            if (event.persisted) { window.location.reload(); }
        };
    </script>
</body>
</html>