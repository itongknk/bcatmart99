<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - หน้าแรก (Full Features & Dynamic Settings)
// =========================================================================

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. เชื่อมต่อฐานข้อมูล
$db_connected = false;
$db_engine    = '';
$active_db    = null;

$db_paths = [
    __DIR__ . '/config/db.php',
    __DIR__ . '/config/database.php',
    __DIR__ . '/db.php'
];

foreach ($db_paths as $path) {
    if (file_exists($path)) {
        @require_once $path;
        break;
    }
}

foreach (['pdo', 'conn', 'db', 'connect'] as $var_name) {
    if (isset($$var_name) && $$var_name instanceof PDO) {
        $active_db = $$var_name;
        $db_engine = 'pdo';
        $db_connected = true;
        break;
    }
}

if (!$db_connected) {
    foreach (['conn', 'db', 'connect', 'con', 'link'] as $var_name) {
        if (isset($$var_name) && $$var_name instanceof mysqli && !$$var_name->connect_error) {
            $active_db = $$var_name;
            $db_engine = 'mysqli';
            $db_connected = true;
            $active_db->set_charset("utf8mb4");
            break;
        }
    }
}

// 2. ดึงการตั้งค่าระบบจากตาราง settings
$site_settings = [];
if ($db_connected) {
    try {
        $is_key_value = false;
        if ($db_engine === 'pdo') {
            $col_stmt = $active_db->query("PRAGMA table_info(settings)");
            if ($col_stmt) {
                while ($c = $col_stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (strtolower($c['name']) === 'setting_key') {
                        $is_key_value = true;
                        break;
                    }
                }
            }
        }

        if ($is_key_value) {
            $st = $active_db->query("SELECT setting_key, setting_value FROM settings");
            if ($st) {
                while ($r = ($db_engine === 'pdo' ? $st->fetch(PDO::FETCH_ASSOC) : $st->fetch_assoc())) {
                    $site_settings[$r['setting_key']] = $r['setting_value'];
                }
            }
        } else {
            $sql = "SELECT * FROM settings LIMIT 1";
            if ($db_engine === 'pdo') {
                $stmt = $active_db->query($sql);
                if ($stmt) $site_settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            } else {
                $res = $active_db->query($sql);
                if ($res && $res->num_rows > 0) $site_settings = $res->fetch_assoc() ?: [];
            }
        }
    } catch (Exception $e) {}
}

// ผูกตัวแปรตั้งค่าระบบ
$site_logo          = !empty($site_settings['site_logo']) ? $site_settings['site_logo'] : ($site_settings['logo'] ?? '');
$site_favicon       = !empty($site_settings['site_favicon']) ? $site_settings['site_favicon'] : ($site_settings['favicon'] ?? '');
$site_name          = !empty($site_settings['site_name']) ? $site_settings['site_name'] : 'บริษัท บิ๊กแคท มาร์ท จำกัด';
$site_slogan        = !empty($site_settings['site_slogan']) ? $site_settings['site_slogan'] : 'ศูนย์ค้าส่งและกระจายสินค้า ยกลังราคาส่ง B2B & B2C';
$site_phone         = !empty($site_settings['site_phone']) ? $site_settings['site_phone'] : '065-4122102';
$site_email         = !empty($site_settings['site_email']) ? $site_settings['site_email'] : 'contact@bigcatmart.com';
$site_address       = !empty($site_settings['site_address']) ? $site_settings['site_address'] : '402/6 ถนนวิทยะธำรงค์ ตำบลในเมือง อำเภอเมืองยโสธร จังหวัดยโสธร 35000';
$warehouse_hours    = !empty($site_settings['warehouse_hours']) ? $site_settings['warehouse_hours'] : 'หน้าร้านเปิดทุกวัน: 08:00 - 19:00 น. | ออนไลน์: 08:00 - 17:00 น.';
$announcement       = !empty($site_settings['announcement_text']) ? $site_settings['announcement_text'] : 'เติบโตเคียงข้างร้านค้าคุณ ยกลังราคาส่ง กำไรเน้นๆ คุ้มค่าทั้งปลีกและส่ง ร่วมเป็นเครือข่ายคู่ค้ากับเรา สต็อกแน่นๆ';
$announcement_color = !empty($site_settings['announcement_color']) ? $site_settings['announcement_color'] : '#FFFFFF';

// ดึงลิงก์โซเชียลมีเดียจากฐานข้อมูล พร้อมค่าสำรองแสดงครบทุกปุ่ม
$social_line_url     = !empty($site_settings['social_line_url']) ? $site_settings['social_line_url'] : 'https://line.me';
$social_facebook_url = !empty($site_settings['social_facebook_url']) ? $site_settings['social_facebook_url'] : 'https://facebook.com';
$social_tiktok_url   = !empty($site_settings['social_tiktok_url']) ? $site_settings['social_tiktok_url'] : 'https://tiktok.com';
$social_youtube_url  = !empty($site_settings['social_youtube_url']) ? $site_settings['social_youtube_url'] : 'https://youtube.com';
$social_shopee       = !empty($site_settings['social_shopee_url']) ? $site_settings['social_shopee_url'] : 'https://shopee.co.th';

// 3. ระบบตรวจจับและดึงข้อมูล Slug แบบสมบูรณ์
$current_slug = '';
if (!empty($_GET['slug'])) {
    $current_slug = trim($_GET['slug']);
} elseif (!empty($_GET['page'])) {
    $current_slug = trim($_GET['page']);
} else {
    foreach ($_GET as $key => $val) {
        $clean_k = trim(str_replace(['slug-', 'slug'], '', $key), '=?& ');
        if (!empty($clean_k) && $clean_k !== 'index_php' && $clean_k !== 'save_settings') {
            $current_slug = $clean_k;
            break;
        }
    }
}
$current_slug = preg_replace('/[^a-zA-Z0-9\-_]/', '', $current_slug);

$slug_content = null;
if (!empty($current_slug) && $db_connected) {
    try {
        $stmt = $active_db->prepare("SELECT * FROM pages WHERE slug = ? LIMIT 1");
        if ($stmt) {
            if ($db_engine === 'pdo') {
                $stmt->execute([$current_slug]);
                $slug_content = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $stmt->bind_param("s", $current_slug);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res) $slug_content = $res->fetch_assoc();
            }
        }
    } catch (Exception $e) {}
}

// 4. ดึงโครงสร้างเมนู
$menu_parents  = [];
$menu_children = [];

if ($db_connected) {
    try {
        $raw_menus = [];
        $sql = "SELECT * FROM `menus` ORDER BY `sort_order` ASC, `id` ASC";
        if ($db_engine === 'pdo') {
            $m_stmt = $active_db->query($sql);
            if ($m_stmt) $raw_menus = $m_stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $m_res = $active_db->query($sql);
            if ($m_res) {
                while ($r = $m_res->fetch_assoc()) $raw_menus[] = $r;
            }
        }

        foreach ($raw_menus as $m) {
            $id         = (int)($m['id'] ?? 0);
            $name       = $m['name'] ?? '';
            $raw_url    = trim($m['url'] ?? '#');
            $parent_id  = (int)($m['parent_'] ?? $m['parent_id'] ?? $m['parent'] ?? 0);
            $sort       = (int)($m['sort_order'] ?? $id);

            $url = $raw_url;
            if (empty($url)) { $url = '#'; }

            $is_external = (preg_match('/^(http:\/\/|https:\/\/|\/\/)/i', $url));

            $item = [
                'id' => $id, 
                'name' => $name, 
                'url' => $url, 
                'sort' => $sort,
                'is_external' => $is_external
            ];

            if ($parent_id === 0) {
                $menu_parents[$id] = $item;
            } else {
                $menu_children[$parent_id][] = $item;
            }
        }
    } catch (Exception $e) {}
}

if (empty($menu_parents)) {
    $menu_parents = [
        1 => ['id' => 1, 'name' => 'หน้าแรก', 'url' => 'index.php', 'is_external' => false],
        2 => ['id' => 2, 'name' => 'ธรรมาภิบาลและความยั่งยืน', 'url' => 'index.php?slug=governance', 'is_external' => false],
        3 => ['id' => 3, 'name' => 'เครือข่ายธุรกิจ', 'url' => 'index.php?slug=network', 'is_external' => false],
        4 => ['id' => 4, 'name' => 'เกี่ยวกับเรา', 'url' => 'index.php?slug=about', 'is_external' => false],
        5 => ['id' => 5, 'name' => 'ทีมงาน HR', 'url' => 'index.php?slug=hr', 'is_external' => false]
    ];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($site_name) ?></title>
    <?php if (!empty($site_favicon)): ?>
        <link rel="icon" href="<?= htmlspecialchars($site_favicon) ?>">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* ==========================================================================
           1. ตัวแปรสีพื้นฐาน (Root Variables)
           ========================================================================== */
        :root { 
            --orange-main: #FF6600; 
            --brand-blue: #1D4ED8; 
            --charcoal: #1A1A1A; 
        }

        /* ==========================================================================
           2. ค่าพื้นฐานทั่วไปของเว็บไซต์ (Global Styles)
           ========================================================================== */
        * { 
            font-family: 'Prompt', sans-serif; 
            box-sizing: border-box; 
        }

        body { 
            background-color: #F8FAFC; 
            color: #1E293B; 
        }

        img, iframe, video {
            max-width: 100%;
            height: auto;
            object-fit: contain;
        }

        /* ==========================================================================
           3. แถบประกาศวิ่ง (Ticker & Marquee)
           ========================================================================== */
        .ticker-bar { 
            background: linear-gradient(90deg, #FF6600 0%, #EA580C 100%); 
            font-size: 0.9rem; 
            padding: 10px 0; 
            overflow: hidden; 
            white-space: nowrap; 
            border-bottom: 3px solid #1A1A1A; 
        }

        @keyframes marquee { 
            0% { transform: translateX(100%); } 
            100% { transform: translateX(-100%); } 
        }

        .ticker-content { 
            display: inline-block; 
            white-space: nowrap; 
            animation: marquee 30s linear infinite; 
        }

        /* ==========================================================================
           4. แถบนำทาง (Navbar & Brand Logo)
           ========================================================================== */
        .navbar-main { 
            background-color: #FFFFFF; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.08); 
            padding: 12px 0; 
            position: sticky; 
            top: 0; 
            z-index: 1030; 
        }

        .navbar-nav .nav-link { 
            transition: all 0.3s ease; 
            border-radius: 6px; 
            padding: 8px 14px !important; 
            color: #333333; 
            font-weight: 500;
            font-size: 0.9rem !important;
            white-space: nowrap;
        }

        .navbar-nav .nav-link:hover { 
            color: #FF6600 !important; 
            background-color: #FFF7ED; 
            transform: translateY(-2px); 
        }

        .navbar-nav .nav-link.active { 
            color: #FFFFFF !important; 
            background-color: #FF6600; 
        }

        .navbar-main .site-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 0 0 auto;
            min-width: 0;
            max-width: 400px;
            padding: 7px 12px;
            margin: 0;
            text-decoration: none;
        }

        .site-brand-logo,
        .site-brand-icon {
            display: block;
            width: 50px;
            height: 50px;
            flex: 0 0 50px;
            object-fit: contain;
        }

        .site-brand-copy {
            display: flex;
            flex-direction: column;
            min-width: 0;
            line-height: 1.25;
        }

        .site-brand-title {
            color: #1a1a1a;
            font-size: 0.95rem !important;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .site-brand-slogan {
            margin-top: 3px;
            color: #475569;
            font-size: 0.72rem !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* แก้ไขช่องค้นหาให้เป็นทรงแคปซูลยาวเสมอ */
        .search-form-box {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            border-radius: 50rem !important;
            width: 100% !important;
            height: 42px !important;
            min-height: 42px !important;
            max-height: 42px !important;
            padding: 0 12px !important;
            aspect-ratio: unset !important;
        }
        @media (min-width: 992px) {
            .navbar-main #desktopNavbar .search-form-box {
                width: 250px !important;
                flex: 0 0 250px !important;
            }
	#mainOffcanvasMenu:not(.show) {
        display: none !important;
    } 
       }

        /* ==========================================================================
           5. ส่วนฮีโร่และแบนเนอร์หลัก (Hero Section)
           ========================================================================== */
        .hero-custom-section {
            background: linear-gradient(135deg, #024376 0%, #0082E6 50%, #00E5FF 100%);
            box-shadow: inset 0 0 40px rgba(0, 229, 255, 0.25);
            border-bottom: 4px solid var(--orange-main, #FF6600);
            border-radius: 0 0 24px 24px;
        }

        .hero-main-title {
            font-size: 4rem;
            line-height: 1.3;
        }

        .hero-banner-image-wrapper {
            position: relative;
            border-radius: 24px;
            overflow: hidden;
            background: #0f172a;
            padding: 3px;
            z-index: 1;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            width: min(100%, 360px);
            margin-inline: auto;
        }

        .hero-banner-image-wrapper::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(transparent, transparent, transparent, #00E5FF);
            animation: borderRotate 4s linear infinite;
            z-index: -2;
        }

        .hero-banner-image-wrapper::after {
            content: '';
            position: absolute;
            inset: 3px;
            background: #1e293b;
            border-radius: 21px;
            z-index: -1;
        }

        @keyframes borderRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .hero-cat-logo {
            display: block;
            height: auto;
            object-fit: contain;
            animation: catFloat 3s ease-in-out infinite;
            width: 100%;
        }

        @keyframes catFloat {
            0%, 100% { transform: translateY(0); }
            50%      { transform: translateY(-7px); }
        }

        .hero-cat-chat-trigger {
            display: block;
            width: 100%;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
        }

        .hero-cat-chat-trigger:focus-visible {
            outline: 3px solid #ff6600;
            outline-offset: 4px;
            border-radius: 20px;
        }

        /* ==========================================================================
           6. การ์ดฟีเจอร์และแอนิเมชัน (Feature Cards)
           ========================================================================== */
        .feature-card-item { 
            transition: all 0.3s ease; 
            border: 1px solid #E2E8F0 !important; 
            animation: cardFloat 4s ease-in-out infinite;
        }

        .feature-card-item:nth-child(2) { animation-delay: 0.5s; }
        .feature-card-item:nth-child(3) { animation-delay: 1s; }
        .feature-card-item:nth-child(4) { animation-delay: 1.5s; }

        @keyframes cardFloat {
            0%, 100% { translate: 0 0; }
            50%      { translate: 0 -5px; }
        }

        /* ==========================================================================
           7. ส่วนท้ายเว็บไซต์และแบนเนอร์ลอย (Footer & Custom Banners)
           ========================================================================== */
        .footer-main { 
            background-color: #070D1D; 
            color: #94A3B8; 
            padding: 60px 0 30px 0; 
            border-top: 4px solid #0369A1; 
        }

        .custom-floating-banner {
            border-radius: 24px;
            border: 2px solid transparent;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15), 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
            overflow: hidden;
        }
        .custom-floating-banner:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.22);
            border-color: #FF6600;
        }

        /* ==========================================================================
           8. การจัดการหน้าจอมือถือและแท็บเล็ต (Responsive Media Queries)
           ========================================================================== */
        @media (max-width: 991.98px) {
            .navbar-main .site-brand {
                max-width: calc(100% - 52px);
                gap: 8px;
                padding: 6px 8px;
            }
            .site-brand-logo,
            .site-brand-icon {
                width: 44px;
                height: 44px;
                flex-basis: 44px;
            }
            .site-brand-title { font-size: 15px !important; }
            .site-brand-slogan { font-size: 10px !important; }
        }

        @media (max-width: 575.98px) {
            .site-brand-logo,
            .site-brand-icon {
                width: 40px;
                height: 40px;
                flex-basis: 40px;
            }
            .site-brand-title { font-size: 13px !important; }
            .site-brand-slogan { font-size: 8px !important; }
        }

        @media (max-width: 767.98px) {
            .hero-custom-section {
                padding-top: 0.15rem !important;
                padding-bottom: 0.15rem !important;
                border-radius: 0 0 8px 8px !important;
            }
            .hero-custom-section .container {
                padding-top: 0.2rem !important;
                padding-bottom: 0.2rem !important;
            }
            
            .hero-main-title {
                font-size: 1.35rem !important;
                line-height: 1.4 !important;
            }

            .hero-custom-section h1.display-4 {
                font-size: 0.9rem !important;
                line-height: 1.1 !important;
                margin-bottom: 0.15rem !important;
            }
            .hero-custom-section .d-inline-flex {
                display: none !important; 
            }
            .hero-custom-section p.text-light {
                font-size: 0.6rem !important;
                margin-bottom: 0.2rem !important;
            }

            .hero-banner-image-wrapper {
                max-width: 80px !important; 
                margin-top: 2px !important;
                margin-bottom: 2px !important;
                border-radius: 10px !important;
            }

            .hero-custom-section .btn {
                padding: 0.2rem 0.4rem !important;
                font-size: 0.6rem !important;
            }
            .hero-custom-section .text-light.opacity-90.small {
                font-size: 0.55rem !important;
            }

            .py-5.my-3.bg-white div[class*="col-"],
            .products-section div[class*="col-"],
            .py-5 div[class*="col-"],
            .store-intro-section div[class*="col-"],
            .feature-card-item {
                flex: 0 0 100% !important;
                max-width: 100% !important;
                width: 100% !important;
                padding-left: 10px !important;
                padding-right: 10px !important;
                margin-bottom: 15px !important;
            }

            .card {
                width: 100% !important;
            }
            .card-body h5,
            .card-body h6,
            .card-body p {
                word-break: normal !important;
                overflow-wrap: normal !important;
            }

            .ratio-16x9 {
                min-height: 200px !important;
                max-height: none !important;
            }
        }
    </style>
</head>
<body>

<!-- แถบประกาศวิ่ง (Ticker Bar) -->
<div class="ticker-bar">
    <div class="container overflow-hidden">
        <div class="ticker-content fw-bold" style="color: <?= htmlspecialchars($announcement_color) ?>;">
            <span class="text-white bg-dark px-2 py-1 rounded me-2 fs-6"><i class="bi bi-megaphone-fill text-warning"></i> ประกาศด่วน:</span> <?= htmlspecialchars($announcement) ?>
            <span class="ms-5"><i class="bi bi-telephone-fill text-warning me-1"></i> สายด่วนติดต่อ: <?= htmlspecialchars($site_phone) ?></span>
        </div>
    </div>
</div>

<!-- แถบนำทาง (Navbar) -->
<nav class="navbar navbar-expand-lg navbar-main">
    <div class="container">
        <!-- โลโก้แบรนด์ -->
        <a class="navbar-brand d-flex align-items-center gap-2 custom-floating-banner text-decoration-none" href="index.php" style="cursor: pointer;" title="กลับสู่หน้าแรก บิ๊กแคท มาร์ท">
            <?php if (!empty($site_logo)): ?>
                <img src="<?= htmlspecialchars($site_logo) ?>" alt="Logo" class="site-brand-logo">
            <?php else: ?>
                <span class="site-brand-icon">🐱</span>
            <?php endif; ?>
            <span class="site-brand-copy">
                <span class="site-brand-title"><?= htmlspecialchars($site_name) ?></span>
                <span class="site-brand-slogan"><?= htmlspecialchars($site_slogan) ?></span>
            </span>
        </a>

        <!-- เมนูแนวนอนและกล่องค้นหาสำหรับคอมพิวเตอร์ (แสดงเฉพาะหน้าจอ Large ขึ้นไป) -->
        <div class="collapse navbar-collapse justify-content-end" id="desktopNavbar">
            <!-- กล่องค้นหาบน Desktop -->
            <form action="search.php" method="get" class="d-none d-lg-flex align-items-center bg-white border rounded-pill shadow-sm px-3 py-1 me-3 search-form-box" role="search">
                <i class="bi bi-search text-muted me-2" style="font-size: 0.85rem;"></i>
                <input type="search" name="q" class="form-control border-0 shadow-none bg-transparent py-1 px-0" placeholder="ค้นหาสินค้า..." aria-label="ค้นหาทั่วเว็บไซต์" minlength="2" required style="font-size: 0.85rem; width: 100%;">
                <button type="submit" class="btn btn-warning text-dark fw-semibold rounded-pill px-2 py-1 text-nowrap shadow-sm" style="font-size: 0.75rem;">ค้นหา</button>
            </form>

            <ul class="navbar-nav align-items-center gap-1">
                <?php foreach ($menu_parents as $parent_id => $parent): ?>
                    <?php 
                        $raw_url = trim($parent['url'] ?? '#');
                        $is_ext = (preg_match('/^(http:\/\/|https:\/\/|\/\/)/i', $raw_url));
                        $target_attr = $is_ext ? 'target="_blank" rel="noopener noreferrer"' : '';
                        $has_children = isset($menu_children[$parent_id]) && count($menu_children[$parent_id]) > 0;
                        $is_active = (basename($_SERVER['PHP_SELF']) == basename($raw_url));
                    ?>
                    <?php if ($has_children): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle <?= $is_active ? 'active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?= htmlspecialchars($parent['name']) ?>
                            </a>
                            <ul class="dropdown-menu shadow border-0 rounded-3">
                                <li><a class="dropdown-item py-2" href="<?= htmlspecialchars($raw_url) ?>" <?= $target_attr ?>>หน้าหลักหมวด</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <?php foreach ($menu_children[$parent_id] as $child): ?>
                                    <?php 
                                        $child_url = trim($child['url'] ?? '#');
                                        $child_ext = (preg_match('/^(http:\/\/|https:\/\/|\/\/)/i', $child_url));
                                        $child_target = $child_ext ? 'target="_blank" rel="noopener noreferrer"' : '';
                                    ?>
                                    <li><a class="dropdown-item py-2" href="<?= htmlspecialchars($child_url) ?>" <?= $child_target ?>><?= htmlspecialchars($child['name']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $is_active ? 'active' : '' ?>" href="<?= htmlspecialchars($raw_url) ?>" <?= $target_attr ?>>
                                <?= htmlspecialchars($parent['name']) ?>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- ปุ่มแฮมเบอร์เกอร์สำหรับมือถือและแท็บเล็ต -->
        <button class="btn btn-light rounded-circle d-flex align-items-center justify-content-center shadow-none border-0 text-dark d-lg-none ms-auto" type="button" data-bs-toggle="offcanvas" data-bs-target="#mainOffcanvasMenu" aria-controls="mainOffcanvasMenu" aria-label="เปิดเมนู" style="width: 40px; height: 40px; font-size: 1.25rem; line-height: 1;">
            ☰
        </button>

        <!-- โครงสร้าง Offcanvas สำหรับมือถือ -->
        <div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="mainOffcanvasMenu" aria-labelledby="mainOffcanvasMenuLabel">
            <div class="offcanvas-header bg-dark text-white px-4 py-3">
                <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2" id="mainOffcanvasMenuLabel" style="font-size: 1.05rem;">
                    <span class="p-2 bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.9rem;">🛍️</span> 
                    เมนูหลัก 
                </h5>
                <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="offcanvas" aria-label="ปิด"></button>
            </div>
            <div class="offcanvas-body px-4 py-4 bg-light">
                
                <!-- ช่องค้นหาในเมนูมือถือ -->
                <form action="search.php" method="get" class="d-flex align-items-center bg-white border rounded-pill shadow-sm mb-4 px-3 py-1 search-form-box" role="search">
                    <i class="bi bi-search text-muted me-2" style="font-size: 0.9rem;"></i>
                    <input type="search" name="q" class="form-control border-0 shadow-none bg-transparent py-2 px-0" placeholder="ค้นหาร้านค้า สินค้า ข่าว..." aria-label="ค้นหาทั่วเว็บไซต์" minlength="2" required style="font-size: 0.9rem; width: 100%;">
                    <button type="submit" class="btn btn-warning text-dark fw-semibold rounded-pill px-3 py-1 text-nowrap shadow-sm" style="font-size: 0.85rem;">ค้นหา</button>
                </form>

                <!-- รายการเมนูในมือถือ -->
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($menu_parents as $parent_id => $parent): ?>
                        <?php 
                            $raw_url = trim($parent['url'] ?? '#');
                            $is_ext = (preg_match('/^(http:\/\/|https:\/\/|\/\/)/i', $raw_url));
                            $target_attr = $is_ext ? 'target="_blank" rel="noopener noreferrer"' : '';
                            $has_children = isset($menu_children[$parent_id]) && count($menu_children[$parent_id]) > 0;
                        ?>

                        <?php if ($has_children): ?>
                            <div class="bg-white rounded-4 shadow-sm overflow-hidden border">
                                <a class="d-flex align-items-center justify-content-between p-3 text-decoration-none fw-semibold text-dark" data-bs-toggle="collapse" href="#subsubmenu<?= $parent_id ?>" role="button" aria-expanded="false">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="fs-5">📌</span> 
                                        <span><?= htmlspecialchars($parent['name']) ?></span>
                                    </div>
                                    <i class="bi bi-chevron-down small opacity-50"></i>
                                </a>
                                <div class="collapse bg-light px-3 py-2 border-top" id="subsubmenu<?= $parent_id ?>">
                                    <ul class="list-unstyled mb-0 d-flex flex-column gap-1">
                                        <li>
                                            <a class="dropdown-item py-2 px-3 rounded text-dark small fw-semibold" href="<?= htmlspecialchars($raw_url) ?>" <?= $target_attr ?>>
                                                🔹 <?= htmlspecialchars($parent['name']) ?> (หน้าหลัก)
                                            </a>
                                        </li>
                                        <?php foreach ($menu_children[$parent_id] as $child): ?>
                                            <?php 
                                                $child_url = trim($child['url'] ?? '#');
                                                $child_ext = (preg_match('/^(http:\/\/|https:\/\/|\/\/)/i', $child_url));
                                                $child_target = $child_ext ? 'target="_blank" rel="noopener noreferrer"' : '';
                                            ?>
                                            <li>
                                                <a class="dropdown-item py-2 px-3 rounded text-secondary small" href="<?= htmlspecialchars($child_url) ?>" <?= $child_target ?>>
                                                    - <?= htmlspecialchars($child['name']) ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php $is_active = (basename($_SERVER['PHP_SELF']) == basename($raw_url)); ?>
                            <a href="<?= htmlspecialchars($raw_url) ?>" <?= $target_attr ?> class="d-flex align-items-center justify-content-between p-3 rounded-4 text-decoration-none fw-semibold shadow-sm transition-all <?= $is_active ? 'bg-primary text-white' : 'bg-white text-dark' ?>">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="fs-5">📌</span> 
                                    <span><?= htmlspecialchars($parent['name']) ?></span>
                                </div>
                                <i class="bi bi-chevron-right small opacity-50"></i>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

            </div>
        </div>
    </div>
</nav>

<?php if (!empty($slug_content)): ?>
    <section class="py-4 bg-white min-vh-100">
        <div class="container" style="max-width: 1000px;">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <?php if (!empty($slug_content['image'])): ?>
                    <img src="<?= htmlspecialchars($slug_content['image']) ?>" class="img-fluid rounded-4 mb-4 w-100" style="max-height: 400px; object-fit: cover;">
                <?php endif; ?>

                <div class="content-body text-secondary lh-lg" style="font-size: 1.05rem;">
                    <?= $slug_content['conter'] ?? $slug_content['content'] ?? $slug_content['detail'] ?? 'ไม่มีเนื้อหาในส่วนนี้' ?>
                </div>

                <div class="mt-5 pt-4 border-top">
                    <a href="index.php" class="btn btn-dark rounded-pill px-4 py-2 fw-bold">
                        <i class="bi bi-arrow-left me-1"></i> กลับหน้าหลัก
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php else: ?>
    
    <!-- Hero Section -->
    <section class="hero-custom-section py-1 position-relative overflow-hidden">
        <div class="container py-4 position-relative" style="z-index: 2;">
            <div class="row align-items-center g-4">
                <div class="col-lg-7 text-lg-start text-center">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill mb-3" 
                         style="background-color: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25);">
                        <span>🚚</span>
                        <span class="text-warning small fw-bold">ศูนย์ค้าส่งและค้าปลีก ใหญ่ที่สุดใน จ.ยโสธร เปิดบริการกว่า 20 ปี</span>
                    </div>

                    <h1 class="fw-bold text-white mb-3 hero-main-title">คิดถึงของยกลังราคาส่ง<br>คิดถึง <span class="text-warning text-nowrap">"พี่บิ๊กแคท มาร์ท"</span></h1>

                    <p class="text-light opacity-90 mb-4" style="font-size: 1.05rem; line-height: 1.6; max-width: 600px;">
                        <?= htmlspecialchars($site_slogan) ?>
                    </p>

                    <div class="d-flex justify-content-lg-start justify-content-center align-items-center gap-3 flex-wrap mb-4">
                        <a href="#b2b-warehouse-zone" class="btn px-4 py-3 rounded-pill fw-bold text-white fs-6 shadow-lg" 
                           style="background: linear-gradient(135deg, #FF6600 0%, #EA580C 100%); border: none;">
                            <i class="bi bi-box-seam me-1"></i> ดูเรทราคาส่งยกลัง 
                        </a>
                    </div>

                    <div class="text-light opacity-90 small d-flex justify-content-lg-start justify-content-center align-items-center gap-3 flex-wrap">
                        <span><i class="bi bi-check-circle-fill text-warning me-1"></i> <?= htmlspecialchars($warehouse_hours) ?></span>
                        <span>|</span>
                        <span><i class="bi bi-telephone-fill text-warning me-1"></i> โทรด่วน: <?= htmlspecialchars($site_phone) ?></span>
                    </div>
                </div>

                <div class="col-lg-5 text-center">
                    <div class="hero-banner-image-wrapper">
                        <button type="button" class="hero-cat-chat-trigger" onclick="openAiChat()" aria-label="เปิดแชตบอท Big Cat">
                            <img src="image/BC%20Big%20Cat%20Logo.jpg" alt="เปิดแชตบอท Big Cat" class="img-fluid w-100 hero-cat-logo">
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: สถิติความสำเร็จ -->
    <section class="py-0 my-4" style="background-color: #F8FAFC; border-top: 1px solid #E2E8F0; border-bottom: 1px solid #E2E8F0;">
        <div class="container py-4">
            <div class="text-center mb-2">
                <span class="badge fw-bold px-3 py-2 rounded-pill mb-2 shadow-sm" style="background-color: #FFEDD5 !important; color: #C2410C !important; border: 1px solid #FDBA74;">
                    🚀 ศักยภาพเครือข่าย บิ๊กแคท มาร์ท
                </span>
                <h2 class="fw-bold text-dark mb-2" style="font-size: clamp(1.4rem, 4.2vw, 1.75rem);">เติบโต มั่นคง และครอบคลุมทั่วภูมิภาค</h2>
                <p class="text-secondary small">ตัวเลขแห่งความไว้วางใจจากร้านค้าและพันธมิตรธุรกิจทั่วประเทศ</p>
            </div>

            <div class="row g-2 justify-content-center">
                <div class="col-12 col-md-4">
                    <div class="card rounded-4 p-4 text-center h-100 shadow-sm custom-floating-banner stat-card-clean bg-white">
                        <div class="mb-3 display-5">🏢</div>
                        <p class="text-muted small fw-bold text-uppercase mb-1">ศูนย์กระจายสินค้า</p>
                        <h3 class="display-5 fw-bold mb-2" style="color: #FF6600;">4 คลังใหญ่</h3>
                        <p class="text-secondary small mb-0">คลังสินค้ามาตรฐาน สต็อกแน่น พร้อมส่งยกลังรวดเร็ว</p>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card rounded-4 p-4 text-center h-100 shadow-sm custom-floating-banner stat-card-clean bg-white">
                        <div class="mb-3 display-5">🌐</div>
                        <p class="text-muted small fw-bold text-uppercase mb-1">พันธมิตรธุรกิจ</p>
                        <h3 class="display-5 fw-bold mb-2" style="color: #FF6600;">4 เครือข่ายหลัก</h3>
                        <p class="text-secondary small mb-0">เชื่อมโยงระบบค้าส่งและซัพพลายเออร์ระดับประเทศ</p>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card rounded-4 p-4 text-center h-100 shadow-sm custom-floating-banner stat-card-clean bg-white">
                        <div class="mb-3 display-5">🤝</div>
                        <p class="text-muted small fw-bold text-uppercase mb-1">เครือข่ายร้านค้า</p>
                        <h3 class="display-5 fw-bold mb-3" style="color: #FF6600;">100+ ร้านค้า</h3>
                        <p class="text-secondary small mb-0">ร้านโชห่วยและมินิมาร์ทในเครือที่เติบโตเคียงข้างกัน</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: ความมั่นใจที่คุณได้รับ -->
    <section class="py-1 my-3 bg-white border-bottom">
        <div class="container py-1">
            <div class="text-center mb-5">
                <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill mb-2 shadow-sm" style="background-color: #FFEDD5 !important; color: #C2410C !important; border: 1px solid #FDBA74;">
                    ⭐ OUR COMMITMENT • ความมั่นใจที่คุณได้รับ
                </span>
                <h2 class="fw-bold text-dark fs-2 mb-2">ทำไมร้านค้าและลูกค้านับหมื่น <br class="d-md-none"> มั่นใจบิ๊กแคทมาร์ท?</h2>                
                <p class="text-secondary small">สร้างความเชื่อมั่นด้วยมาตรฐานการจัดส่งระดับมืออาชีพ ออกใบกำกับภาษีได้จริง</p>
            </div>

            <div class="row g-2">
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 custom-floating-banner rounded-4 p-4 shadow-sm feature-card-item">
                        <div class="d-flex align-items-center justify-content-center mb-3 rounded-4" style="width: 65px; height: 65px; background: #FEF3C7; color: #D97706; font-size: 32px;">📦</div>
                        <h5 class="fw-bold text-dark mb-2">คลังใหญ่ สต็อกพร้อม</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">สต็อกสินค้าหมุนเวียนมากกว่า 5,000 รายการ การันตีมีของพร้อมส่ง ไม่ต้องรอของนาน</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 custom-floating-banner rounded-4 p-4 shadow-sm feature-card-item">
                        <div class="d-flex align-items-center justify-content-center mb-3 rounded-4" style="width: 65px; height: 65px; background: #E0F2FE; color: #0284C7; font-size: 32px;">🚚</div>
                        <h5 class="fw-bold text-dark mb-2">ส่งไวถึงหน้าร้าน</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">มีกองทัพรถขนส่งของตัวเอง ครอบคลุมพื้นที่ จ.ยโสธร และจังหวัดใกล้เคียง จัดส่งตรงเวลาทุกวัน</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 border-0 rounded-4 p-4 shadow-sm feature-card-item">
                        <div class="d-flex align-items-center justify-content-center mb-3 rounded-4" style="width: 65px; height: 65px; background: #DCFCE7; color: #16A34A; font-size: 32px;">📄</div>
                        <h5 class="fw-bold text-dark mb-2">e-Tax ถูกต้อง 100%</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">สามารถออกใบกำกับภาษีเต็มรูปแบบได้ทุกออเดอร์ ถูกต้องตามกฎหมาย นำไปหักเป็นค่าใช้จ่ายได้เลย</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 border-0 rounded-4 p-4 shadow-sm feature-card-item">
                        <div class="d-flex align-items-center justify-content-center mb-3 rounded-4" style="width: 65px; height: 65px; background: #FEE2E2; color: #DC2626; font-size: 32px;">💬</div>
                        <h5 class="fw-bold text-dark mb-2">แอดมินดูแลจริงใจ</h5>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;">มีทีมงานดูแลลูกค้าประจำ คอยตอบคำถาม ติดตามออเดอร์ และประสานงานเคลมสินค้าอย่างรวดเร็ว</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ป้ายภาพโปรโมชัน -->
    <section class="py-1 py-md-5">
        <div class="container"  style="max-width: 1100px;">
            <div class="hero-banner-card shadow-lg custom-floating-banner" style="border-radius: 24px; overflow: hidden; border: 2px solid rgba(0, 168, 255, 0.3);">
                <a href="index.php?slug=home#b2b-rfq">
                    <img src="image/bg.png" alt="บิ๊กแคท มาร์ท ยโสธร - บริการจัดส่งถึงหน้าร้าน ยกลังราคาส่ง" class="w-100 h-100" style="object-fit: cover;">
                </a>
            </div>
        </div>
    </section>

    <!-- สินค้าแนะนำ -->
    <section class="products-section py-1" id="products-list" style="background-color: #F8FAFC;">
        <div class="container py-3 custom-floating-banner">
            <div class="text-center mb-4">
                <span class="badge bg-danger text-white fw-bold px-3 py-2 rounded-pill mb-2">🔥 ตารางเปรียบเทียบความคุ้มค่า</span>
                <h2 class="fw-bold text-dark mb-2 px-2" style="font-size: clamp(1.3rem, 4vw, 1.75rem);">ซื้อเดี่ยว vs สั่งยกลัง คุ้มกว่าเห็นๆ!</h2>
                <p class="text-muted small px-3">ราคาส่งตรงจากโกดัง ยิ่งซื้อยกลังยิ่งคุ้ม กำไรเน้นๆ สำหรับร้านค้า</p>
            </div>

            <div class="row g-3 g-md-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden bg-white feature-card-item">
                        <div class="position-relative bg-light" style="height: 180px; overflow: hidden;">
                            <span class="position-absolute top-0 start-0 m-3 badge bg-dark text-white fw-bold px-3 py-2 rounded-pill" style="font-size: 0.72rem; z-index: 2;">🔥 สินค้าขายดี</span>
                            <img src="https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?auto=format&fit=crop&w=500&q=80" class="card-img-top w-100 h-100" style="object-fit: cover;" alt="Product">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="text-primary fw-bold small mb-1">สินค้าบริโภค</div>
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 0.95rem; min-height: 38px;">บะหมี่กึ่งสำเร็จรูป รสต้มยำกุ้ง (ยกลัง)</h6>
                            <div class="p-3 rounded-3 mb-3 bg-light border mt-auto">
                                <div class="d-flex justify-content-between small mb-1"><span class="text-secondary">ราคาปลีก (ซอง):</span><strong class="text-dark">฿7.00</strong></div>
                                <div class="d-flex justify-content-between small mb-2"><span class="text-secondary">ซื้อยกลัง (30 ซอง):</span><strong class="text-danger fs-6">฿175.00</strong></div>
                                <div class="p-1 rounded text-center fw-bold text-success" style="background-color: #DCFCE7; font-size: 0.75rem;">เฉลี่ย ฿5.8 / ซอง</div>
                            </div>
                            <a href="#b2b-rfq" class="btn btn-warning text-white w-100 rounded-pill btn-sm fw-bold py-2" style="background-color: #FF6600; border:none;">
                                <i class="bi bi-box-seam me-1"></i> สั่งยกลังราคาส่ง
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden bg-white feature-card-item">
                        <div class="position-relative bg-light" style="height: 180px; overflow: hidden;">
                            <span class="position-absolute top-0 start-0 m-3 badge bg-danger text-white fw-bold px-3 py-2 rounded-pill" style="font-size: 0.72rem; z-index: 2;">⚡ เรทส่งทุบราคา</span>
                            <img src="https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?auto=format&fit=crop&w=500&q=80" class="card-img-top w-100 h-100" style="object-fit: cover;" alt="Product">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="text-primary fw-bold small mb-1">สินค้าบริโภค</div>
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 0.95rem; min-height: 38px;">น้ำมันปาล์มโอเลอิน 1 ลิตร</h6>
                            <div class="p-3 rounded-3 mb-3 bg-light border mt-auto">
                                <div class="d-flex justify-content-between small mb-1"><span class="text-secondary">ราคาปลีก (ขวด):</span><strong class="text-dark">฿48.00</strong></div>
                                <div class="d-flex justify-content-between small mb-2"><span class="text-secondary">ซื้อยกลัง (12 ขวด):</span><strong class="text-danger fs-6">฿510.00</strong></div>
                                <div class="p-1 rounded text-center fw-bold text-success" style="background-color: #DCFCE7; font-size: 0.75rem;">เฉลี่ย ฿42.5 / ขวด</div>
                            </div>
                            <a href="#b2b-rfq" class="btn btn-warning text-white w-100 rounded-pill btn-sm fw-bold py-2" style="background-color: #FF6600; border:none;">
                                <i class="bi bi-box-seam me-1"></i> สั่งยกลังราคาส่ง
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100 border-0 rounded-4 shadow-sm overflow-hidden bg-white feature-card-item">
                        <div class="position-relative bg-light" style="height: 180px; overflow: hidden;">
                            <span class="position-absolute top-0 start-0 m-3 badge bg-success text-white fw-bold px-3 py-2 rounded-pill" style="font-size: 0.72rem; z-index: 2;">👑 ร้านชำนิยมสั่ง</span>
                            <img src="https://images.unsplash.com/photo-1585830812416-a6c86bb14576?auto=format&fit=crop&w=500&q=80" class="card-img-top w-100 h-100" style="object-fit: cover;" alt="Product">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="text-primary fw-bold small mb-1">สินค้าอุปโภค</div>
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 0.95rem; min-height: 38px;">น้ำยาปรับผ้านุ่ม สูตรเข้มข้นพิเศษ</h6>
                            <div class="p-3 rounded-3 mb-3 bg-light border mt-auto">
                                <div class="d-flex justify-content-between small mb-1"><span class="text-secondary">ราคาปลีก (ถุง):</span><strong class="text-dark">฿35.00</strong></div>
                                <div class="d-flex justify-content-between small mb-2"><span class="text-secondary">ซื้อยกลัง (24 ถุง):</span><strong class="text-danger fs-6">฿576.00</strong></div>
                                <div class="p-1 rounded text-center fw-bold text-success" style="background-color: #DCFCE7; font-size: 0.75rem;">เฉลี่ย ฿24.0 / ถุง</div>
                            </div>
                            <a href="#b2b-rfq" class="btn btn-warning text-white w-100 rounded-pill btn-sm fw-bold py-2" style="background-color: #FF6600; border:none;">
                                <i class="bi bi-box-seam me-1"></i> สั่งยกลังราคาส่ง
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- เครื่องมือคำนวณราคา -->
    <div class="container my-1 custom-floating-banner">
        <div class="row justify-content-center">
            <div class="col-12" style="max-width: 1100px;">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden text-white" style="background: linear-gradient(135deg, #0f172a, #1e293b);">
                    <div class="row g-0 align-items-center p-3 p-md-5">
                        <div class="col-lg-6 mb-3 mb-lg-0 pe-lg-4">
                            <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill mb-2 shadow-sm">
                                <i class="bi bi-cash-stack me-1"></i> คำนวณความคุ้มค่าทางธุรกิจ & โปรโมชัน
                            </span>
                            <h2 class="fw-bold text-white mb-2" style="font-size: clamp(1.3rem, 4vw, 1.75rem);">จำลองกำไรสำหรับร้านค้าปลีก & โชห่วย</h2>
                            <p class="text-white-50 small mb-0 lh-lg">
                                ลองคำนวณดูว่าเมื่อเปลี่ยนมาสั่งซื้อสินค้าคลังส่งราคาส่งจากบิ๊กแคทมาร์ท จะช่วยเพิ่มผลกำไรและลดต้นทุนให้ร้านของคุณได้มากแค่ไหนในแต่ละเดือน พร้อมรับสิทธิพิเศษและโปรโมชันยกลังทันที!
                            </p>
                        </div>

                        <div class="col-lg-6">
                            <div class="card bg-dark border border-secondary rounded-4 p-3 p-md-4 shadow-sm text-white">
                                <h5 class="fw-bold text-white mb-2 fs-6 d-flex align-items-center">
                                    <i class="bi bi-calculator-fill text-warning me-2"></i> เครื่องมือประเมินความประหยัด
                                </h5>
                                <div class="mb-3">
                                    <label class="form-label small text-white-50 fw-bold">ประมาณการซื้อสินค้าต่อเดือน (บาท)</label>
                                    <input type="number" id="calcMonthlyInput" class="form-control form-control-lg bg-secondary text-white border-0 fw-bold" value="9000" min="1000" step="500">
                                </div>

                                <div class="p-3 rounded bg-black bg-opacity-50 mb-2 border border-secondary">
                                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary">
                                        <span class="small text-white-50">ประหยัดต้นทุนเฉลี่ย (15%):</span>
                                        <strong class="text-success fs-5" id="savingMonthly">฿1,350 / เดือน</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="small text-white-50">ประหยัดรวมต่อปี (+ 12 เดือน):</span>
                                        <strong class="text-warning fs-4" id="savingYearly">฿16,200 / ปี</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- B2B Wholesale & Logistics & Map -->
    <div class="container my-1 custom-floating-banner" id="b2b-warehouse-zone">
        <div class="card border-0 rounded-4 shadow-sm p-2 p-lg-4 bg-white custom-floating-banner" style="border: 1px solid #CBD5E1 !important;">
            <div class="text-center mb-1 pb-1 border-bottom">
                <span class="badge text-white fw-bold px-3 py-2 rounded-pill mb-3 shadow-sm" style="background-color: #047857;">🏢 B2B WHOLESALE & LOGISTICS</span>
                <h2 class="fw-bold text-dark fs-2 mb-2">สั่งซื้อยกลังราคาส่ง <br class="d-md-none"> ร้านในเครือบิ๊กแคทมาร์ท?</h2> 
                <p class="text-muted small mb-0">บริการขอใบเสนอราคาออนไลน์ พร้อมศูนย์กระจายสินค้ามาตรฐาน รองรับการขนส่งทุกรูปแบบ</p>
            </div>

            <div class="row g-5 align-items-stretch">
                <div class="col-lg-6 d-flex flex-column" id="b2b-rfq">
                    <div class="p-4 rounded-4 h-100" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2 mb-1">
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill">ขั้นตอนง่ายๆ</span>
                            <h5 class="fw-bold text-dark mb-1"><i class="bi bi-pencil-square text-success me-1"></i> กรอกข้อมูลขอใบเสนอราคา</h5>
                        </div>
                        <p class="text-secondary small mb-2">เหมาะสำหรับร้านค้าโชห่วย, มินิมาร์ท, โรงแรม, และหน่วยงานราชการ ได้รับเอกสารภายใน 24 ชม.</p>
                        
                        <form action="submit_quotation.php" method="POST" enctype="multipart/form-data" class="mt-auto">
                            <div class="row g-3 mb-1">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">ชื่อผู้ติดต่อ / บริษัท / ร้านค้า *</label>
                                    <input type="text" name="customer_name" class="form-control" required placeholder="ระบุชื่อผู้ติดต่อ">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">เบอร์โทรศัพท์ติดต่อ *</label>
                                    <input type="tel" name="phone" class="form-control" required placeholder="08X-XXX-XXXX">
                                </div>
                            </div>
                            <div class="mb-1">
                                <label class="form-label small fw-bold text-secondary">รายการสินค้าและจำนวนที่ต้องการ *</label>
                                <textarea name="item_details" class="form-control" rows="3" required placeholder="ระบุชื่อสินค้า แบรนด์ และจำนวนยกลังที่ต้องการ..."></textarea>
                            </div>
                            <div class="mb-1">
                                <label class="form-label small fw-bold text-secondary"><i class="bi bi-paperclip text-primary me-1"></i> แนบไฟล์เอกสาร / บิล / รายการสินค้า (ถ้ามี)</label>
                                <input type="file" name="attachment_file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx">
                                <div class="form-text" style="font-size: 0.75rem;">รองรับไฟล์ PDF, Word, รูปภาพ หรือ Excel ขนาดไม่เกิน 5MB</div>
                            </div>
                            <button type="submit" class="btn w-100 py-3 rounded-3 fs-6 fw-bold text-white shadow-sm" style="background-color: #FF6600; border:none;">
                                <i class="bi bi-send-fill me-1"></i> ส่งคำขอใบเสนอราคา
                            </button>
                        </form>
                    </div>
                </div>

                <!-- ส่วนแสดงแผนที่คลังใหญ่ -->
                <div class="col-lg-6 d-flex flex-column">
                    <div class="p-2 rounded-4 h-100 d-flex flex-column" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge text-white fw-bold px-3 py-1 rounded-pill" style="background-color: #047857;">พิกัดคลัง</span>
                            <h2 class="fw-bold text-dark mb-2" style="white-space: nowrap; font-size: clamp(0.7rem, 4.2vw, 1.75rem);">แผนที่คลังใหญ่ "บิ๊กแคทมาร์ท"</h2>
                        </div>
                        
                        <div class="ratio ratio-16x9 rounded-3 overflow-hidden border shadow-sm mb-3">
                            <?php 
                                $map_html = !empty($site_settings['map_embed']) ? $site_settings['map_embed'] : '<iframe src="https://www.google.com/maps/embed?pb=..." style="border:0;" allowfullscreen="" loading="lazy"></iframe>';
                                echo $map_html;
                            ?>
                        </div>

                        <div class="p-3 bg-white rounded-3 border mb-3 text-secondary small">
                            <div class="mb-2"><strong>ที่อยู่:</strong> <?= htmlspecialchars($site_address) ?></div>
                            <div><strong>เวลาทำการ:</strong> <?= htmlspecialchars($warehouse_hours) ?></div>
                        </div>

                        <?php 
                            $map_link = !empty($site_settings['map_link']) ? $site_settings['map_link'] : 'https://maps.google.com'; 
                        ?>
                        <a href="<?= htmlspecialchars($map_link) ?>" target="_blank" class="btn btn-outline-success w-100 py-2 rounded-pill btn-sm fw-bold mt-auto">
                            <i class="bi bi-compass-fill me-1"></i> เปิดแผนที่นำทางด้วย Google Maps
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gallery Section -->
    <?php
    try {
        $trade_query = $active_db->prepare("
            SELECT g.image_path, a.album_title 
            FROM hr_gallery g 
            JOIN hr_albums a ON g.album_id = a.id 
            WHERE a.type = 'trade' 
            ORDER BY g.id DESC
        ");
        $trade_query->execute();
        $trade_images = $trade_query->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $trade_images = [];
    }
    ?>

    <section class="py-2" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
        <div class="container" style="max-width: 1100px;">
            <div class="text-center mb-2">
                <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill mb-2 shadow-sm">
                    🎉 บรรยากาศกิจกรรม & เครือข่ายคู่ค้า
                </span>
                <h2 class="fw-bold text-dark mb-2 responsive-heading">เติบโตไปพร้อมกับบิ๊กแคท มาร์ท</h2>
                <p class="text-secondary small">คลิกที่รูปภาพเพื่อเปิดพรีวิวดูภาพขนาดใหญ่เต็มจอแบบคมชัด</p>
            </div>

            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <div class="card border-0 rounded-4 overflow-hidden bg-white text-center p-3 h-100 card-3d">
                        <div class="position-relative rounded-3 overflow-hidden mb-3 bg-dark d-flex align-items-center justify-content-center" style="min-height: 350px;">
                            <a href="image/pr0.jpeg" data-bs-toggle="modal" data-bs-target="#imagePreviewModal" onclick="showPreview('image/pr0.jpeg', 'เชิญชวนร่วมธุรกิจ บิ๊กแคท มาร์ท'); return false;">
                                <img src="image/pr0.jpeg" alt="เชิญชวนร่วมธุรกิจ บิ๊กแคท มาร์ท" class="w-100 img-fluid rounded-3 preview-img" style="max-height: 400px; object-fit: contain; cursor: pointer;">
                                <div class="zoom-overlay">
                                    <i class="bi bi-zoom-in text-white fs-2"></i>
                                </div>
                            </a>
                        </div>
                        <div>
                            <a href="index.php?slug=home#b2b-rfq" class="btn btn-warning rounded-pill px-5 fw-bold text-dark shadow-sm py-2.5 w-100 btn-3d" style="background-color: #FF6600; border: none; color: #FFF !important;">
                                <i class="bi bi-shop me-1"></i> สมัครร่วมเครือข่ายคู่ค้า / ขอเรทส่ง
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <?php if (!empty($trade_images)): ?>
                    <div id="tradeRightCarousel" class="carousel slide card-3d rounded-4 overflow-hidden shadow-sm bg-white p-3 h-100" data-bs-ride="carousel" style="min-height: 430px;">
                        <div class="carousel-indicators">
                            <?php foreach ($trade_images as $index => $img): ?>
                                <button type="button" data-bs-target="#tradeRightCarousel" data-bs-slide-to="<?= $index ?>" <?= $index === 0 ? 'class="active" aria-current="true"' : '' ?> aria-label="Slide <?= $index + 1 ?>"></button>
                            <?php endforeach; ?>
                        </div>

                        <div class="carousel-inner rounded-3 overflow-hidden bg-dark" style="height: 380px;">
                            <?php foreach ($trade_images as $index => $img): ?>
                                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?> h-100">
                                    <div class="position-relative text-center h-100 d-flex align-items-center justify-content-center" style="cursor: pointer;" onclick="showPreview('<?= htmlspecialchars($img['image_path']) ?>', '<?= htmlspecialchars($img['album_title']) ?>')">
                                        <img src="<?= htmlspecialchars($img['image_path']) ?>" class="d-block w-100 h-100 preview-img" style="object-fit: cover;" alt="<?= htmlspecialchars($img['album_title']) ?>">
                                        <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-75 rounded-3 p-2">
                                            <h6 class="fw-bold text-white mb-0"><?= htmlspecialchars($img['album_title']) ?></h6>
                                            <span class="small text-warning"><i class="bi bi-zoom-in me-1"></i> คลิกเพื่อดูภาพขนาดเต็ม</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <button class="carousel-control-prev" type="button" data-bs-target="#tradeRightCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon bg-dark bg-opacity-50 rounded-circle p-2" aria-hidden="true"></span>
                            <span class="visually-hidden">ก่อนหน้า</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#tradeRightCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon bg-dark bg-opacity-50 rounded-circle p-2" aria-hidden="true"></span>
                            <span class="visually-hidden">ถัดไป</span>
                        </button>
                    </div>
                    <?php else: ?>
                        <div class="card border-0 rounded-4 shadow-sm p-5 text-center text-muted h-100 d-flex align-items-center justify-content-center">
                            ยังไม่มีรูปภาพกิจกรรมการค้าสำหรับแสดงผลสไลด์
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal พรีวิวรูปภาพ -->
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark border-0 rounded-4 overflow-hidden shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title text-warning fw-bold" id="previewModalTitle">พรีวิวรูปภาพ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <img id="modalImageElement" src="" alt="Full Preview" class="img-fluid rounded-3 shadow" style="max-height: 80vh; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>

    <!-- Store Intro & Weather Section -->
    <section class="store-intro-section my-2">
        <div class="container">
            <div class="row g-2">
                <div class="col-lg-8 custom-floating-banner">
                    <div class="card border-0 shadow-sm p-4 rounded-4 h-100 bg-white">
                        <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill mb-2 d-inline-block" style="width: fit-content;"><i class="bi bi-award-fill me-1"></i> การันตีความน่าเชื่อถือ</span>
                        <h3 class="fw-bold text-dark mb-3"><?= htmlspecialchars($site_name) ?></h3>
                        <p class="text-muted small mb-3" style="line-height: 1.7;"><?= htmlspecialchars($site_address) ?></p>
                        <div class="row g-2 small text-secondary mb-3">
                            <div class="col-md-6"><i class="bi bi-shop text-warning me-1"></i> <strong>เวลาทำการ:</strong> <?= htmlspecialchars($warehouse_hours) ?></div>
                            <div class="col-md-6"><i class="bi bi-telephone text-success me-1"></i> <strong>ติดต่อสอบถาม:</strong> <?= htmlspecialchars($site_phone) ?></div>
                        </div>
                        <p class="small text-dark fw-bold mb-0">"ยินดีต้อนรับลูกค้าทุกท่าน สินค้าพร้อมส่งทุกวัน มีบริการเก็บเงินปลายทาง"</p>
                    </div>
                </div>

                <div class="col-lg-4 custom-floating-banner">
                    <div class="card border-0 shadow-sm p-4 rounded-4 h-100 d-flex flex-column justify-content-between bg-white">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-primary small"><i class="bi bi-cloud-sun-fill me-1"></i> สภาพอากาศ จ.ยโสธร</span>
                                <span class="badge bg-light text-muted" style="font-size: 0.7rem;">Live</span>
                            </div>
                            <div class="d-flex align-items-center justify-content-around my-3">
                                <div>
                                    <h2 class="fw-bold text-dark mb-0" id="weatherTemp">--°C</h2>
                                    <p class="text-muted small mb-0" id="weatherCondition">กำลังโหลดข้อมูล...</p>
                                </div>
                                <div class="text-warning display-4">
                                    <i class="bi bi-sun-fill" id="weatherIcon"></i>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-around text-secondary small pt-3 border-top">
                            <span><i class="bi bi-wind me-1"></i> ลม: <span id="weatherWind">-- กม./ชม.</span></span>
                            <span><i class="bi bi-droplet-fill me-1 text-primary"></i> ความชื้น: <span id="weatherHumidity">--%</span></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php endif; ?>

<style>
    .card-3d {
        transition: transform 0.35s cubic-bezier(0.03, 0.98, 0.52, 0.99), box-shadow 0.35s ease;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.8) !important;
    }
    .card-3d:hover {
        transform: translateY(-8px) scale(1.01);
        box-shadow: 0 20px 35px -5px rgba(0, 130, 230, 0.18), 0 10px 15px -5px rgba(0, 0, 0, 0.1);
    }
    .preview-img {
        transition: transform 0.5s ease;
    }
    .card-3d:hover .preview-img, .carousel-item:hover .preview-img {
        transform: scale(1.04);
    }
    .zoom-overlay {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .card-3d:hover .zoom-overlay {
        opacity: 1;
    }
    .btn-3d {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-3d:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 102, 0, 0.4) !important;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. ดึงข้อมูลสภาพอากาศอัตโนมัติ (พิกัด จ.ยโสธร)
        fetch('https://api.open-meteo.com/v1/forecast?latitude=15.7926&longitude=104.1453&current=temperature_2m,relative_humidity_2m,wind_speed_10m')
            .then(response => response.json())
            .then(data => {
                if(data && data.current) {
                    const tempEl = document.getElementById('weatherTemp');
                    const humEl = document.getElementById('weatherHumidity');
                    const windEl = document.getElementById('weatherWind');
                    const condEl = document.getElementById('weatherCondition');

                    if (tempEl) tempEl.innerText = Math.round(data.current.temperature_2m) + '°C';
                    if (humEl) humEl.innerText = data.current.relative_humidity_2m + '%';
                    if (windEl) windEl.innerText = data.current.wind_speed_10m + ' กม./ชม.';
                    if (condEl) condEl.innerText = 'อากาศแจ่มใส';
                }
            }).catch(err => {
                console.error('Weather API Error:', err);
                const condEl = document.getElementById('weatherCondition');
                if (condEl) condEl.innerText = 'ไม่สามารถโหลดข้อมูลได้';
            });
    });

    function showPreview(imgSrc, imgTitle) {
        const modalImg = document.getElementById('modalImageElement');
        const modalTitle = document.getElementById('previewModalTitle');
        if (modalImg) modalImg.src = imgSrc;
        if (modalTitle) modalTitle.innerText = imgTitle;
    }
</script>

<!-- ปุ่ม Back to Top -->
<button type="button" id="backToTopBtn" class="btn btn-warning text-white rounded-circle shadow-lg position-fixed" style="bottom: 25px; left: 25px; z-index: 1050; display: none; width: 45px; height: 45px; background-color: #FF6600; border: none; font-size: 1.2rem;" title="กลับสู่ด้านบน">
    ▲
</button>

<script>
    window.addEventListener('scroll', function() {
        var btn = document.getElementById('backToTopBtn');
        if (window.pageYOffset > 300) {
            btn.style.display = 'flex';
            btn.style.alignItems = 'center';
            btn.style.justifyContent = 'center';
        } else {
            btn.style.display = 'none';
        }
    });

    document.getElementById('backToTopBtn').addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
</script>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>