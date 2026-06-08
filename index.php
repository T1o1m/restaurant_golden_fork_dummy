<?php
include('db_config.php');

$featured_items = [];
$menu_table_exists = mysqli_query($conn, "SHOW TABLES LIKE 'menu_items'");
if ($menu_table_exists && mysqli_num_rows($menu_table_exists) > 0) {
    $menu_query = mysqli_query($conn, "SELECT item_name, description, price, image_url FROM menu_items WHERE is_available = 1 ORDER BY id DESC LIMIT 3");
    if ($menu_query) {
        while ($item = mysqli_fetch_assoc($menu_query)) {
            $featured_items[] = $item;
        }
    }
}

$quick_time_slots = [];
$slot_table_exists = mysqli_query($conn, "SHOW TABLES LIKE 'time_slots'");
if ($slot_table_exists && mysqli_num_rows($slot_table_exists) > 0) {
    $slot_query = mysqli_query($conn, "SELECT slot_time FROM time_slots WHERE is_active = 1 ORDER BY slot_time");
    if ($slot_query) {
        while ($slot = mysqli_fetch_assoc($slot_query)) {
            $quick_time_slots[] = $slot['slot_time'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Golden Fork | Easy Reservation</title>
    <link rel="icon" type="image/png" sizes="32x32" href="golden-fork.png?v=2">
    <link rel="shortcut icon" href="golden-fork.png?v=2">
    <link rel="apple-touch-icon" href="golden-fork.png?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --gold: #d3a95a;
            --ink: #161616;
            --night: #111111;
            --paper: #f7f3ea;
            --muted: #7f7f7f;
            --card: #ffffff;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Manrope', sans-serif;
            color: var(--ink);
            line-height: 1.6;
            padding: 0;
            background: radial-gradient(circle at 10% 10%, #fff5de 0, #fff 35%, #f9f9f9 100%);
        }

        header {
            background: rgba(17, 17, 17, 0.94);
            color: #fff;
            padding: 0.9rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(6px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.25);
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--gold);
            letter-spacing: 0.5px;
        }

        nav { display: flex; align-items: center; gap: 18px; }
        nav a {
            color: #fff;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            opacity: 0.9;
            transition: 0.25s;
        }
        nav a:hover { color: var(--gold); opacity: 1; }

        .btn-res {
            background: var(--gold);
            padding: 9px 16px;
            border-radius: 8px;
            color: #000;
            font-weight: bold;
        }
        .btn-res:hover { color: #000 !important; opacity: 0.88; }

        section { padding: 72px 8%; }

        .hero {
            min-height: 78vh;
            display: grid;
            place-items: center;
            text-align: center;
            position: relative;
            color: #fff;
            background: url('https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=1600&q=80') center center/cover no-repeat;
        }
        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(120deg, rgba(0,0,0,0.76), rgba(0,0,0,0.35));
        }
        .hero-inner { position: relative; z-index: 1; max-width: 860px; padding: 20px; }
        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.2rem, 5vw, 4.2rem);
            line-height: 1.1;
            margin-bottom: 14px;
        }
        .hero p { font-size: 1.1rem; margin-bottom: 24px; color: #f5f5f5; }
        .hero-cta {
            display: inline-block;
            background: var(--gold);
            color: #111;
            text-decoration: none;
            font-weight: 800;
            padding: 14px 24px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.7rem, 3vw, 2.4rem);
            margin-bottom: 10px;
        }
        .section-sub { color: var(--muted); margin-bottom: 22px; }

        .quick-book-wrap {
            margin-top: -58px;
            position: relative;
            z-index: 5;
            padding: 0 8%;
        }
        .quick-book {
            background: var(--card);
            border-radius: 14px;
            box-shadow: 0 14px 35px rgba(0,0,0,0.12);
            padding: 18px;
            display: grid;
            gap: 12px;
            grid-template-columns: repeat(4, minmax(140px, 1fr));
            align-items: end;
        }
        .quick-book > div {
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .quick-book label { display: block; font-size: 0.8rem; margin-bottom: 6px; color: #666; }
        .quick-book input, .quick-book select {
            width: 100%;
            height: 44px;
            padding: 10px;
            margin: 0;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #fff;
            font: inherit;
            box-sizing: border-box;
            line-height: 1.2;
            display: block;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
        }
        .quick-book button {
            height: 44px;
            margin: 0;
            border: none;
            border-radius: 8px;
            background: var(--night);
            color: #fff;
            font-weight: 700;
            padding: 11px;
            cursor: pointer;
            box-sizing: border-box;
            display: block;
            line-height: 1.2;
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 30px;
            align-items: center;
        }
        .about-card {
            background: #fff;
            border: 1px solid #ececec;
            border-radius: 14px;
            padding: 20px;
        }
        .about-list { margin-top: 12px; color: #444; }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }
        .menu-item {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #ececec;
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
        }
        .menu-item img { width: 100%; height: 180px; object-fit: cover; }
        .menu-body { padding: 14px; }
        .menu-body h3 { margin-bottom: 4px; }
        .price { color: #9a6b12; font-weight: 800; }
        .menu-empty {
            background: #fff;
            border: 1px solid #ececec;
            border-radius: 12px;
            padding: 18px;
            color: #666;
            text-align: center;
            grid-column: 1 / -1;
        }

        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .hours-card, .review-card, .contact-card {
            background: #fff;
            border: 1px solid #ececec;
            border-radius: 12px;
            padding: 18px;
        }
        .hours-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #ddd;
        }

        .review-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }
        .stars { color: #f4b400; margin-bottom: 6px; }

        #location iframe { width: 100%; height: 320px; border: 0; border-radius: 12px; }

        .cta {
            background: linear-gradient(120deg, #1a1a1a, #2b2b2b);
            border-radius: 14px;
            color: #fff;
            text-align: center;
            padding: 42px 20px;
        }
        .cta h2 { font-family: 'Playfair Display', serif; margin-bottom: 8px; }
        .cta a {
            display: inline-block;
            margin-top: 14px;
            background: var(--gold);
            color: #111;
            font-weight: 800;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 10px;
        }

        footer {
            margin-top: 20px;
            background: #121212;
            color: #fff;
            padding: 40px 8% 20px;
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .footer-section h3 { color: var(--gold); margin-bottom: 10px; }
        .footer-section a { color: #ddd; text-decoration: none; display: inline-block; margin-bottom: 6px; }
        .social-icons a { color: #fff; font-size: 1.2rem; margin-right: 12px; }
        .footer-bottom { border-top: 1px solid #333; padding-top: 14px; font-size: 0.85rem; text-align: center; }

        @media (max-width: 920px) {
            .about-grid, .two-col { grid-template-columns: 1fr; }
            .quick-book { grid-template-columns: 1fr 1fr; }
            nav { gap: 12px; }
        }

        @media (max-width: 640px) {
            header { padding: 0.9rem 4%; }
            .logo { font-size: 1.1rem; }
            nav a { font-size: 0.78rem; }
            .quick-book { grid-template-columns: 1fr; }
            section { padding: 58px 6%; }
        }
    </style>
</head>
<body>

    <header>
        <a href="index.php" class="logo" style="text-decoration: none;"><i class="fas fa-utensils"></i> THE GOLDEN FORK</a>
        <nav>
            <a href="index.php">Home</a>
            <a href="#about">About</a>
            <a href="view_menu.php">Food Menu</a>            
            <a href="#contact">Contact</a>
            <a href="reservation.php" class="btn-res">Reservation</a>
        </nav>
    </header>

    <section class="hero" id="home">
        <div class="hero-inner">
            <h1>The Golden Fork</h1>
            <p>Delicious Food, Easy Booking. Reserve in seconds and enjoy a warm dining experience with friends and family.</p>
            <a class="hero-cta" href="reservation.php">Reserve Now</a>
        </div>
    </section>

    <div class="quick-book-wrap">
        <form class="quick-book" action="reservation.php" method="get">
            <div>
                <label for="q_date">Date</label>
                <input type="date" id="q_date" name="res_date" min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div>
                <label for="q_time">Time</label>
                <?php if (!empty($quick_time_slots)): ?>
                <select id="q_time" name="res_time" required>
                    <option value="">Select Time Slot</option>
                    <?php foreach ($quick_time_slots as $slot_time): ?>
                    <option value="<?php echo htmlspecialchars($slot_time); ?>"><?php echo date('g.ia', strtotime($slot_time)); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php else: ?>
                <input type="time" id="q_time" name="res_time" required>
                <?php endif; ?>
            </div>
            <div>
                <label for="q_guests">Guests</label>
                <input type="number" id="q_guests" name="guests" min="1" placeholder="Enter number of guests" required>
            </div>
            <div>
                <button type="submit">Reserve</button>
            </div>
        </form>
    </div>

    <section id="about">
        <h2 class="section-title">About The Restaurant</h2>
        <p class="section-sub">A cozy, family-friendly dining place serving Western and Asian signature flavors.</p>
        <div class="about-grid">
            <div class="about-card">
                <p>We focus on rich flavors, quality ingredients, and friendly service. Whether you are here for casual lunch or a special celebration, The Golden Fork is designed to make your dining moment memorable.</p>
                <div class="about-list">
                    <p><i class="fas fa-check-circle"></i> Western & Asian fusion dishes</p>
                    <p><i class="fas fa-check-circle"></i> Family-friendly and cozy environment</p>
                    <p><i class="fas fa-check-circle"></i> Fast online reservation process</p>
                </div>
            </div>
            <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=900&q=80" alt="Restaurant interior" style="width:100%; border-radius:14px; height:320px; object-fit:cover;">
        </div>
    </section>

    <section id="menu">
        <h2 class="section-title">Featured Menu</h2>
        <p class="section-sub">Popular dishes our customers keep coming back for.</p>
        <div class="menu-grid">
            <?php if (count($featured_items) > 0): ?>
                <?php foreach ($featured_items as $item): ?>
                    <?php
                        $name = htmlspecialchars($item['item_name']);
                        $desc = htmlspecialchars($item['description'] ?? '');
                        $img  = !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=500&q=80';
                        $price = number_format((float)$item['price'], 2);
                    ?>
                    <div class="menu-item">
                        <img src="<?php echo $img; ?>" alt="<?php echo $name; ?>">
                        <div class="menu-body">
                            <h3><?php echo $name; ?></h3>
                            <p><?php echo $desc !== '' ? $desc : 'Chef signature dish prepared fresh daily.'; ?></p>
                            <p class="price">$<?php echo $price; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="menu-empty">
                    No featured menu items available yet. Please add menu items from the admin panel.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section id="hours">
        <div class="two-col">
            <div class="hours-card">
                <h2 class="section-title" style="font-size:1.8rem;">Opening Hours</h2>
                <div class="hours-row"><span>Monday - Friday</span><strong>10:00 AM - 10:00 PM</strong></div>
                <div class="hours-row"><span>Saturday - Sunday</span><strong>09:00 AM - 11:00 PM</strong></div>
            </div>
            <div class="hours-card">
                <h2 class="section-title" style="font-size:1.8rem;">Customer Reviews</h2>
                <div class="review-grid">
                    <div class="review-card">
                        <div class="stars">★★★★★</div>
                        <p>Great food and smooth booking process. Highly recommended.</p>
                        <small class="muted">- Aina</small>
                    </div>
                    <div class="review-card">
                        <div class="stars">★★★★★</div>
                        <p>Perfect family dinner place, very cozy and friendly staff.</p>
                        <small class="muted">- Jason</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="location">
        <h2 class="section-title">Location & Map</h2>
        <p class="section-sub">123 Gourmet Street, Foodie City</p>
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3151.835434509374!2d144.9537353153166!3d-37.81627977975124!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x6ad642af0f11fd81%3A0xf577d2230d5700!2sMelbourne%20VIC%2C%20Australia!5e0!3m2!1sen!2smy!4v1625000000000!5m2!1sen!2smy" allowfullscreen="" loading="lazy"></iframe>
    </section>

    <section id="contact">
        <h2 class="section-title">Contact Information</h2>
        <div class="two-col">
            <div class="contact-card">
                <p><i class="fas fa-phone"></i> +1 234 567 890</p>
                <p><i class="fas fa-envelope"></i> info@goldenfork.com</p>
                <p><i class="fas fa-map-marker-alt"></i> 123 Gourmet Street, Foodie City</p>
                <div class="social-icons" style="margin-top:10px;">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
            <div class="cta">
                <h2>Book Your Table Now</h2>
                <p>Planning dinner tonight? Reserve instantly and avoid waiting.</p>
                <a href="reservation.php">Make Reservation</a>
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>About Us</h3>
                <p>The Golden Fork is dedicated to providing an unforgettable dining experience with a focus on quality, atmosphere, and service.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <a href="#home">Home</a><br>
                <a href="#menu">Menu</a><br>
                <a href="reservation.php">Reservation</a><br>
                <a href="#contact">Contact</a>
            </div>
            <div class="footer-section">
                <h3>Contact</h3>
                <p>Email: booking@goldenfork.com</p>
                <p>Phone: +1 234 567 890</p>
                <p>Open: 10:00 AM - 10:00 PM</p>
            </div>
            <div class="footer-section">
                <h3>Follow Us</h3>
                <div class="social-icons">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; 2026 The Golden Fork Restaurant. All Rights Reserved
            <a href="login.php" style="color: inherit; text-decoration: none; cursor: default;">.</a>
        </div>
    </footer>

</body>
</html>