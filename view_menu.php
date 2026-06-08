<?php
include('db_config.php');

$all_items = [];
$menu_table_exists = mysqli_query($conn, "SHOW TABLES LIKE 'menu_items'");
if ($menu_table_exists && mysqli_num_rows($menu_table_exists) > 0) {
    $menu_query = mysqli_query($conn, "SELECT item_name, description, price, image_url FROM menu_items WHERE is_available = 1 ORDER BY id");
    if ($menu_query) {
        while ($item = mysqli_fetch_assoc($menu_query)) {
            $all_items[] = $item;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Menu | THE GOLDEN FORK</title>
    <link rel="icon" type="image/png" sizes="32x32" href="golden-fork.png?v=2">
    <link rel="shortcut icon" href="golden-fork.png?v=2">
    <link rel="apple-touch-icon" href="golden-fork.png?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .menu-hero {
            background: url('https://images.unsplash.com/photo-1567521464027-f127ff144326?auto=format&fit=crop&w=1600&q=80') center center/cover no-repeat;
            color: #fff;
            text-align: center;
            padding: 100px 20px;
            position: relative;
        }
        .menu-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(120deg, rgba(0,0,0,0.7), rgba(0,0,0,0.4));
        }
        .menu-hero-content {
            position: relative;
            z-index: 1;
            max-width: 860px;
            margin: 0 auto;
        }
        .menu-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.2rem, 5vw, 3.6rem);
            margin-bottom: 14px;
            line-height: 1.1;
        }
        .menu-hero p { font-size: 1.1rem; color: #f5f5f5; }

        section { padding: 72px 8%; }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.7rem, 3vw, 2.4rem);
            margin-bottom: 10px;
        }
        .section-sub { color: var(--muted); margin-bottom: 22px; }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
        }
        .menu-item {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #ececec;
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
            transition: 0.3s;
        }
        .menu-item:hover {
            box-shadow: 0 12px 32px rgba(0,0,0,0.12);
            transform: translateY(-4px);
        }
        .menu-item img { 
            width: 100%; 
            height: 200px; 
            object-fit: cover; 
        }
        .menu-body { 
            padding: 18px; 
        }
        .menu-body h3 { 
            margin-bottom: 6px; 
            font-size: 1.1rem;
        }
        .menu-body p {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        .price { 
            color: var(--gold);
            font-weight: 800; 
            font-size: 1.2rem;
        }
        .menu-empty {
            background: #fff;
            border: 1px solid #ececec;
            border-radius: 12px;
            padding: 40px 20px;
            color: #666;
            text-align: center;
            grid-column: 1 / -1;
        }

        .cta {
            background: linear-gradient(120deg, #1a1a1a, #2b2b2b);
            border-radius: 14px;
            color: #fff;
            text-align: center;
            padding: 42px 20px;
            margin-top: 40px;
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

        @media (max-width: 640px) {
            header { padding: 0.9rem 4%; }
            .logo { font-size: 1.1rem; }
            nav a { font-size: 0.78rem; }
            section { padding: 48px 6%; }
            .menu-grid { grid-template-columns: 1fr; }
            .menu-hero { padding: 60px 20px; }
        }
    </style>
</head>
<body>

    <header>
        <a href="index.php" class="logo"><i class="fas fa-utensils"></i> THE GOLDEN FORK</a>
        <nav>
            <a href="index.php">Home</a>
            <a href="view_menu.php">Menu</a>
            <a href="index.php#about">About</a>
            <a href="index.php#contact">Contact</a>
            <a href="reservation.php" class="btn-res">Reservation</a>
        </nav>
    </header>

    <div class="menu-hero">
        <div class="menu-hero-content">
            <h1>Our Menu</h1>
            <p>Discover our carefully crafted selection of dishes prepared with quality ingredients and culinary expertise.</p>
        </div>
    </div>

    <section>
        <div class="menu-grid">
            <?php if (count($all_items) > 0): ?>
                <?php foreach ($all_items as $item): ?>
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
                    <i class="fas fa-utensils" style="font-size: 3rem; margin-bottom: 10px; color: var(--gold); display: block;"></i>
                    <h3>Menu Coming Soon</h3>
                    <p>We're preparing our delicious menu. Please check back later or contact us for details.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="cta">
            <h2>Ready to Reserve?</h2>
            <p>Browse our menu and book your table for an unforgettable dining experience.</p>
            <a href="reservation.php">Make a Reservation</a>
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
                <a href="index.php">Home</a><br>
                <a href="view_menu.php">Menu</a><br>
                <a href="reservation.php">Reservation</a><br>
                <a href="index.php#contact">Contact</a>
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
        </div>
    </footer>

</body>
</html>
