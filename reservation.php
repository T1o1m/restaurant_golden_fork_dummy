<?php
// AJAX: return slot availability for a given date
if (isset($_GET['ajax']) && $_GET['ajax'] === 'slots') {
    include('db_config.php');
    $date = isset($_GET['date']) ? preg_replace('/[^0-9\-]/', '', $_GET['date']) : '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { echo json_encode([]); exit; }

    $totalTables = 0;
    $tq = mysqli_query($conn, "SHOW TABLES LIKE 'restaurant_tables'");
    if ($tq && mysqli_num_rows($tq) > 0) {
        $tr = mysqli_query($conn, 'SELECT COUNT(*) c FROM restaurant_tables WHERE is_active=1');
        $totalTables = (int)(mysqli_fetch_assoc($tr)['c'] ?? 0);
    }

    $slots = [];
    $sq = mysqli_query($conn, "SHOW TABLES LIKE 'time_slots'");
    if ($sq && mysqli_num_rows($sq) > 0) {
        $sr = mysqli_query($conn, 'SELECT slot_time FROM time_slots WHERE is_active=1 ORDER BY slot_time');
        while ($row = mysqli_fetch_assoc($sr)) {
            $t = $row['slot_time'];
            $booked = 0;
            if ($totalTables > 0) {
                $bq = mysqli_prepare($conn, "SELECT COUNT(*) c FROM reservations WHERE res_date=? AND res_time=? AND status IN ('Pending','Confirmed','Completed')");
                mysqli_stmt_bind_param($bq, 'ss', $date, $t);
                mysqli_stmt_execute($bq);
                $br = mysqli_stmt_get_result($bq);
                $booked = (int)(mysqli_fetch_assoc($br)['c'] ?? 0);
            }
            $left = $totalTables > 0 ? max(0, $totalTables - $booked) : null;
            $slots[] = ['time' => $t, 'available' => $left, 'full' => ($totalTables > 0 && $left === 0)];
        }
    }
    header('Content-Type: application/json');
    echo json_encode($slots);
    exit;
}
include('db_config.php');
include_once('email_helper.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Table | THE GOLDEN FORK</title>
    <link rel="icon" type="image/png" sizes="32x32" href="golden-fork.png?v=2">
    <link rel="shortcut icon" href="golden-fork.png?v=2">
    <link rel="apple-touch-icon" href="golden-fork.png?v=2">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #c5a059; /* Gold */
            --dark-color: #1a1a1a;
            --light-color: #f4f4f4;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', sans-serif; 
            background: #111; 
            color: #fff;
            background: url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1350&q=80') no-repeat center center fixed;
            background-size: cover;
        }

        /* Overlay to make text readable */
        .overlay {
            background: rgba(0, 0, 0, 0.7);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Navigation (Same as Index) */
        header {
            width: 100%;
            background: var(--dark-color);
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.5);
        }
        .logo { font-size: 1.5rem; font-weight: bold; color: var(--primary-color); text-decoration: none; }
        nav a { color: white; text-decoration: none; margin-left: 20px; font-size: 0.9rem; transition: 0.3s; }
        nav a:hover { color: var(--primary-color); }

        /* Form Container */
        .res-container {
            background: white;
            color: #333;
            width: 100%;
            max-width: 600px;
            margin: 50px 20px;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .res-container h2 {
            text-align: center;
            color: var(--dark-color);
            margin-bottom: 10px;
            font-size: 2rem;
        }
        .res-container p.subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }

        /* Form Styling */
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 0.9rem; }
        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        textarea { height: 80px; resize: none; }

        /* Custom Checkbox Style */
        .checkbox-container {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fff8e1;
            padding: 15px;
            border-left: 5px solid var(--primary-color);
            margin: 20px 0;
            font-size: 0.85rem;
            line-height: 1.4;
        }
        .checkbox-container input { width: auto; margin-top: 3px; cursor: pointer; }

        button {
            width: 100%;
            padding: 15px;
            background: var(--primary-color);
            color: #000;
            border: none;
            border-radius: 5px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover { background: #b08d4a; transform: translateY(-2px); }

        .message { padding: 15px; border-radius: 5px; text-align: center; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

<div class="overlay">
    <!-- Top Bar -->
    <header>
        <a href="index.php" class="logo"><i class="fas fa-utensils"></i> THE GOLDEN FORK</a>
        <nav>
            <a href="index.php">Home</a>
            <a href="index.php#menu">Menu</a>
            <!-- <a href="admin.php">Admin Login</a> -->
        </nav>
    </header>

    <div class="res-container">
        <h2>Reserve A Table</h2>
        <p class="subtitle">Join us for an unforgettable culinary experience.</p>

        <?php
        if (isset($_POST['submit'])) {
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $phone = mysqli_real_escape_string($conn, $_POST['phone']);
            $email = trim($_POST['email'] ?? '');
            $res_date = $_POST['res_date'];
            $res_time = $_POST['res_time'];
            $guests = (int)($_POST['guests'] ?? 0);
            $request = mysqli_real_escape_string($conn, $_POST['request']);

            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo "<div class='message error'>Please enter a valid email address.</div>";
                goto render_form;
            }

            // Validate guest count
            if ($guests < 1 || $guests > 100) {
                echo "<div class='message error'>Guest count must be between 1 and 100.</div>";
                goto render_form;
            }

            $email = mysqli_real_escape_string($conn, $email);

            $opening_time = '10:00:00';
            $closing_time = '22:00:00';

            $settingsExists = mysqli_query($conn, "SHOW TABLES LIKE 'system_settings'");
            if ($settingsExists && mysqli_num_rows($settingsExists) > 0) {
                $openQ = mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='opening_time'");
                $closeQ = mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='closing_time'");
                if ($openQ && mysqli_num_rows($openQ) > 0) {
                    $opening_time = mysqli_fetch_assoc($openQ)['setting_value'];
                }
                if ($closeQ && mysqli_num_rows($closeQ) > 0) {
                    $closing_time = mysqli_fetch_assoc($closeQ)['setting_value'];
                }
            }

            $selected_time = date('H:i:s', strtotime($res_time));
            if ($selected_time < $opening_time || $selected_time >= $closing_time) {
                echo "<div class='message error'>We are only open from " . date('h:i A', strtotime($opening_time)) . " to " . date('h:i A', strtotime($closing_time)) . ".</div>";
            } else {
                $blockedExists = mysqli_query($conn, "SHOW TABLES LIKE 'blocked_dates'");
                if ($blockedExists && mysqli_num_rows($blockedExists) > 0) {
                    $bd = mysqli_prepare($conn, 'SELECT id FROM blocked_dates WHERE blocked_date = ?');
                    mysqli_stmt_bind_param($bd, 's', $res_date);
                    mysqli_stmt_execute($bd);
                    $bdResult = mysqli_stmt_get_result($bd);
                    if (mysqli_num_rows($bdResult) > 0) {
                        echo "<div class='message error'>Sorry, selected date is blocked (holiday / fully booked).</div>";
                        goto render_form;
                    }
                }

                $slotExists = mysqli_query($conn, "SHOW TABLES LIKE 'time_slots'");
                if ($slotExists && mysqli_num_rows($slotExists) > 0) {
                    $slotStmt = mysqli_prepare($conn, 'SELECT id FROM time_slots WHERE slot_time = ? AND is_active = 1');
                    mysqli_stmt_bind_param($slotStmt, 's', $selected_time);
                    mysqli_stmt_execute($slotStmt);
                    $slotResult = mysqli_stmt_get_result($slotStmt);
                    if (mysqli_num_rows($slotResult) === 0) {
                        echo "<div class='message error'>Selected time slot is not available.</div>";
                        goto render_form;
                    }
                }

                // Check guest count against table capacity
                $tableExists = mysqli_query($conn, "SHOW TABLES LIKE 'restaurant_tables'");
                if ($tableExists && mysqli_num_rows($tableExists) > 0) {
                    $maxCapacityQ = mysqli_query($conn, 'SELECT MAX(capacity) max_cap FROM restaurant_tables WHERE is_active = 1');
                    if ($maxCapacityQ && mysqli_num_rows($maxCapacityQ) > 0) {
                        $maxCap = (int)(mysqli_fetch_assoc($maxCapacityQ)['max_cap'] ?? 0);
                        if ($maxCap > 0 && $guests > $maxCap) {
                            echo "<div class='message error'>We cannot accommodate " . $guests . " guests. Our largest table seats " . $maxCap . " people.</div>";
                            goto render_form;
                        }
                    }
                }

                // Prevent fully-booked slot by table capacity if table module exists
                $tableExists = mysqli_query($conn, "SHOW TABLES LIKE 'restaurant_tables'");
                if ($tableExists && mysqli_num_rows($tableExists) > 0) {
                    $totalTablesQ = mysqli_query($conn, 'SELECT COUNT(*) c FROM restaurant_tables WHERE is_active = 1');
                    $tableCount = (int)(mysqli_fetch_assoc($totalTablesQ)['c'] ?? 0);

                    if ($tableCount > 0) {
                        $slotCheckStmt = mysqli_prepare($conn, "SELECT COUNT(*) c FROM reservations WHERE res_date = ? AND res_time = ? AND status IN ('Pending','Confirmed','Completed')");
                        mysqli_stmt_bind_param($slotCheckStmt, 'ss', $res_date, $selected_time);
                        mysqli_stmt_execute($slotCheckStmt);
                        $slotCheckResult = mysqli_stmt_get_result($slotCheckStmt);
                        $existingBookings = (int)(mysqli_fetch_assoc($slotCheckResult)['c'] ?? 0);

                        if ($existingBookings >= $tableCount) {
                            echo "<div class='message error'>Sorry, this time slot is fully booked.</div>";
                            goto render_form;
                        }
                    }
                }

                $stmt = mysqli_prepare($conn, 'INSERT INTO reservations (name, phone, email, res_date, res_time, guests, request, status) VALUES (?, ?, ?, ?, ?, ?, ?, "Pending")');
                mysqli_stmt_bind_param($stmt, 'sssssis', $name, $phone, $email, $res_date, $selected_time, $guests, $request);

                if (mysqli_stmt_execute($stmt)) {
                    $newId = mysqli_insert_id($conn);

                    $notifExists = mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
                    if ($notifExists && mysqli_num_rows($notifExists) > 0) {
                        $title = 'New Reservation Request';
                        $message = "Booking #{$newId} from {$name} on {$res_date} {$selected_time} for {$guests} guest(s).";
                        $notifStmt = mysqli_prepare($conn, 'INSERT INTO notifications (title, message, is_read) VALUES (?, ?, 0)');
                        mysqli_stmt_bind_param($notifStmt, 'ss', $title, $message);
                        mysqli_stmt_execute($notifStmt);
                    }

                    // Send confirmation email to customer
                    @send_reservation_confirmation($email, $name, $res_date, $selected_time, $guests, $newId);

                    echo "<div class='message success'>
                            <strong>Request Received!</strong><br>
                            Your reservation has been submitted. Please wait for our confirmation email.
                          </div>";
                }
            }
        }
        render_form:
        // Load active time slots for the form
        $timeSlots = [];
        $selectedDateForSlots = $_POST['res_date'] ?? $_GET['res_date'] ?? '';
        $_slotCheck = mysqli_query($conn, "SHOW TABLES LIKE 'time_slots'");
        if ($_slotCheck && mysqli_num_rows($_slotCheck) > 0) {
            $_sq = mysqli_query($conn, 'SELECT slot_time FROM time_slots WHERE is_active=1 ORDER BY slot_time');
            while ($_row = mysqli_fetch_assoc($_sq)) {
                $timeSlots[] = [
                    'time' => $_row['slot_time'],
                    'available' => null,
                    'full' => false,
                ];
            }

            // If a valid date is already selected, pre-render each slot with table availability.
            if (!empty($selectedDateForSlots) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDateForSlots)) {
                $totalTables = 0;
                $_tableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'restaurant_tables'");
                if ($_tableCheck && mysqli_num_rows($_tableCheck) > 0) {
                    $_tq = mysqli_query($conn, 'SELECT COUNT(*) c FROM restaurant_tables WHERE is_active=1');
                    $totalTables = (int)(mysqli_fetch_assoc($_tq)['c'] ?? 0);
                }

                if ($totalTables > 0) {
                    $bookedByTime = [];
                    $_bookStmt = mysqli_prepare($conn, "SELECT res_time, COUNT(*) c FROM reservations WHERE res_date = ? AND status IN ('Pending','Confirmed','Completed') GROUP BY res_time");
                    mysqli_stmt_bind_param($_bookStmt, 's', $selectedDateForSlots);
                    mysqli_stmt_execute($_bookStmt);
                    $_bookRes = mysqli_stmt_get_result($_bookStmt);
                    while ($_bookRow = mysqli_fetch_assoc($_bookRes)) {
                        $bookedByTime[$_bookRow['res_time']] = (int)$_bookRow['c'];
                    }

                    foreach ($timeSlots as &$slotInfo) {
                        $booked = (int)($bookedByTime[$slotInfo['time']] ?? 0);
                        $left = max(0, $totalTables - $booked);
                        $slotInfo['available'] = $left;
                        $slotInfo['full'] = ($left === 0);
                    }
                    unset($slotInfo);
                }
            }
        }
        ?>

        <form action="reservation.php" method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="John Doe" required>
            </div>

            <div style="display: flex; gap: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" placeholder="012-3456789" required>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="john@example.com" required>
                </div>
            </div>

            <div style="display: flex; gap: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label>Date</label>
                    <input type="date" name="res_date" id="res_date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($_POST['res_date'] ?? $_GET['res_date'] ?? ''); ?>">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label>Time</label>
                    <?php
                    $prefillTime = $_POST['res_time'] ?? $_GET['res_time'] ?? '';
                    if (!empty($timeSlots)): ?>
                    <select name="res_time" id="res_time" required>
                        <option value="">-- Select a Time --</option>
                        <?php foreach ($timeSlots as $slotInfo):
                            $slot = $slotInfo['time'];
                            $isSel = (substr($slot, 0, 5) === substr($prefillTime, 0, 5)) ? 'selected' : '';
                            $isDisabled = !empty($slotInfo['full']) ? 'disabled' : '';
                            $slotLabel = date('g.ia', strtotime($slot));
                            if ($slotInfo['available'] !== null) {
                                $slotLabel .= ' (' . $slotInfo['available'] . ' table' . ($slotInfo['available'] === 1 ? '' : 's') . ')';
                            }
                            ?>
                        <option value="<?php echo htmlspecialchars($slot); ?>" <?php echo $isSel; ?> <?php echo $isDisabled; ?>>
                            <?php echo $slotLabel; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?>
                    <input type="time" name="res_time" id="res_time" required value="<?php echo htmlspecialchars($prefillTime); ?>">
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Number of Guests</label>
                <input type="number" name="guests" placeholder="How many people?" min="1" required value="<?php echo htmlspecialchars($_POST['guests'] ?? $_GET['guests'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>Special Requests</label>
                <textarea name="request" placeholder="Allergies, birthday surprise, etc. (Optional)"></textarea>
            </div>

            <!-- Mandatory Tick Bar -->
            <div class="checkbox-container">
                <input type="checkbox" name="agree" id="agree" required>
                <label for="agree" style="font-weight: normal; cursor: pointer;">
                    I understand that this is only a <strong>reservation request</strong>. My booking is 
                    NOT confirmed yet. A confirmation email will be sent to me within 
                    <strong>2 to 3 working days</strong>.
                </label>
            </div>

            <button type="submit" name="submit">Request Reservation</button>
        </form>
    </div>
</div>

<script>
(function () {
    const resDate = document.getElementById('res_date');
    const resTime = document.getElementById('res_time');
    if (!resDate || !resTime || resTime.tagName !== 'SELECT') return;

    function fmtTime(t) {
        const parts = t.split(':');
        if (parts.length < 2) return t;
        let hour = parseInt(parts[0], 10);
        const minute = parts[1];
        const suffix = hour >= 12 ? 'pm' : 'am';
        hour = hour % 12;
        if (hour === 0) hour = 12;
        return hour + '.' + minute + suffix;
    }

    function updateSlots() {
        const date = resDate.value;
        if (!date) return;
        const curr = resTime.value;
        fetch('reservation.php?ajax=slots&date=' + encodeURIComponent(date))
            .then(function(r){ return r.json(); })
            .then(function(slots) {
                slots.forEach(function(s) {
                    const opt = resTime.querySelector('option[value="' + s.time + '"]');
                    if (!opt) return;
                    if (s.available === null) {
                        opt.textContent = fmtTime(s.time);
                        opt.disabled = false;
                    } else if (s.full) {
                        opt.textContent = fmtTime(s.time) + ' (0 tables)';
                        opt.disabled = true;
                    } else {
                        opt.textContent = fmtTime(s.time) + ' (' + s.available + ' table' + (s.available !== 1 ? 's' : '') + ')';
                        opt.disabled = false;
                    }
                });
                // restore selection if it is still enabled
                if (curr && resTime.querySelector('option[value="' + curr + '"]:not([disabled])')) {
                    resTime.value = curr;
                } else {
                    resTime.value = '';
                }
            });
    }

    resDate.addEventListener('change', updateSlots);
    if (resDate.value) updateSlots();
}());
</script>
</body>
</html>