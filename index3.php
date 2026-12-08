<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - หน้าแรก (Compact UI & Consolidated 5 Zones)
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
        :root { 
            --orange-main: #FF6600; 
            --brand-blue: #1D4ED8; 
            --charcoal: #1A1A1A; 
        }
        * { font-family: 'Prompt', sans-serif; box-sizing: border-box; }
        body { background-color: #F8FAFC; color: #1E293B; }
        img, iframe, video { max-width: 100%; height: auto; object-fit: contain; }

        .ticker-bar { 
            background: linear-gradient(90deg, #FF6600 0%, #EA580C 100%); 
            font-size: 0.85rem; padding: 8px 0; overflow: hidden; white-space: nowrap; border-bottom: 2px solid #1A1A1A; 
        }
        @keyframes marquee { 0% { transform: translateX(100%); } 100% { transform: translateX(-100%); } }
        .ticker-content { display: inline-block; white-space: nowrap; animation: marquee 30s linear infinite; }

        .navbar-main { 
            background-color: #FFFFFF; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 10px 0; position: sticky; top: 0; z-index: 1030; 
        }
        .navbar-nav .nav-link { 
            transition: all 0.3s ease; border-radius: 6px; padding: 6px 12px !important; color: #333333; font-weight: 500; font-size: 0.88rem !important; white-space: nowrap;
        }
        .navbar-nav .nav-link:hover { color: #FF6600 !important; background-color: #FFF7ED; }
        .navbar-nav .nav-link.active { color: #FFFFFF !important; background-color: #FF6600; }

        .site-brand { display: flex; align-items: center; gap: 8px; text-decoration: none; }
        .site-brand-logo { width: 42px; height: 42px; object-fit: contain; }
        .site-brand-copy { display: flex; flex-direction: column; line-height: 1.2; }
        .site-brand-title { color: #1a1a1a; font-size: 0.9rem !important; font-weight: 700; }
        .site-brand-slogan { color: #475569; font-size: 0.68rem !important; }

        .compact-zone { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; padding: 16px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
        .section-title { font-size: 1.05rem; font-weight: 700; color: #1E293B; display: flex; align-items: center; gap: 8px; margin-bottom: 12px; border-bottom: 2px solid #F1F5F9; padding-bottom: 8px; }

        @media (max-width: 991.98px) {
            #mainOffcanvasMenu:not(.show) { display: none !important; }
        }
    </style>
</head>
<body>

<!-- ZONE 01 — Header, Navigation & Ticker -->
<div class="ticker-bar">
    <div class="container overflow-hidden">
        <div class="ticker-content fw-bold" style="color: <?= htmlspecialchars($announcement_color) ?>;">
            <span class="text-white bg-dark px-2 py-0.5 rounded me-2" style="font-size: 0.8rem;"><i class="bi bi-megaphone-fill text-warning"></i> ประกาศด่วน:</span> <?= htmlspecialchars($announcement) ?>
            <span class="ms-5"><i class="bi bi-telephone-fill text-warning me-1"></i> สายด่วนติดต่อ: <?= htmlspecialchars($site_phone) ?></span>
        </div>
    </div>
</div>

<nav class="navbar navbar-expand-lg navbar-main">
    <div class="container">
        <a class="navbar-brand site-brand" href="index.php">
            <?php if (!empty($site_logo)): ?>
                <img src="<?= htmlspecialchars($site_logo) ?>" alt="Logo" class="site-brand-logo">
            <?php else: ?>
                <span class="fs-4">🐱</span>
            <?php endif; ?>
            <span class="site-brand-copy">
                <span class="site-brand-title"><?= htmlspecialchars($site_name) ?></span>
                <span class="site-brand-slogan"><?= htmlspecialchars($site_slogan) ?></span>
            </span>
        </a>

        <div class="collapse navbar-collapse justify-content-end" id="desktopNavbar">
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
                                    <li><a class="dropdown-item py-2" href="<?= htmlspecialchars($child['url']) ?>"><?= htmlspecialchars($child['name']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $is_active ? 'active' : '' ?>" href="<?= htmlspecialchars($raw_url) ?>" <?= $target_attr ?>><?= htmlspecialchars($parent['name']) ?></a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>

        <button class="btn btn-light rounded-circle d-flex align-items-center justify-content-center shadow-none border-0 text-dark d-lg-none ms-auto" type="button" data-bs-toggle="offcanvas" data-bs-target="#mainOffcanvasMenu" aria-controls="mainOffcanvasMenu" style="width: 40px; height: 40px; font-size: 1.25rem;">
            ☰
        </button>

        <div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="mainOffcanvasMenu">
            <div class="offcanvas-header bg-dark text-white px-4 py-3">
                <h5 class="offcanvas-title fw-bold">🛍️ เมนูหลัก</h5>
                <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body px-4 py-4 bg-light">
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($menu_parents as $parent_id => $parent): ?>
                        <a href="<?= htmlspecialchars($parent['url']) ?>" class="p-3 rounded-3 bg-white text-dark text-decoration-none fw-semibold shadow-sm">
                            📌 <?= htmlspecialchars($parent['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</nav>

<div class="container my-3" style="max-width: 1100px;">
    <?php if (!empty($slug_content)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <?php if (!empty($slug_content['image'])): ?>
                <img src="<?= htmlspecialchars($slug_content['image']) ?>" class="img-fluid rounded-4 mb-4 w-100" style="max-height: 400px; object-fit: cover;">
            <?php endif; ?>
            <div class="content-body text-secondary lh-lg">
                <?= $slug_content['conter'] ?? $slug_content['content'] ?? $slug_content['detail'] ?? 'ไม่มีเนื้อหาในส่วนนี้' ?>
            </div>
            <div class="mt-4 pt-3 border-top">
                <a href="index.php" class="btn btn-dark rounded-pill px-4 py-2 fw-bold"><i class="bi bi-arrow-left me-1"></i> กลับหน้าหลัก</a>
            </div>
        </div>
    <?php else: ?>

        <!-- ZONE 02 — Business Overview & Products (แนะนำธุรกิจและสินค้า) -->
        <div class="compact-zone">
            <div class="section-title text-primary"><i class="bi bi-shop"></i> 01 / แนะนำธุรกิจและบริการหลัก</div>
            <div class="row g-3 align-items-center">
                <div class="col-lg-5">
                    <h4 class="fw-bold text-dark mb-2"><?= htmlspecialchars($site_name) ?></h4>
                    <p class="text-secondary small mb-3"><?= htmlspecialchars($site_slogan) ?></p>
                    <a href="index.php?slug=about" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold"><i class="bi bi-info-circle me-1"></i> เกี่ยวกับเรา / วิสัยทัศน์</a>
                </div>
                <div class="col-lg-7">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <i class="bi bi-box-seam text-primary fs-3"></i>
                                <div class="fw-bold small text-dark mt-1">สินค้าค้าส่ง</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <i class="bi bi-cart-check text-success fs-3"></i>
                                <div class="fw-bold small text-dark mt-1">สินค้าค้าปลีก</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <i class="bi bi-star text-warning fs-3"></i>
                                <div class="fw-bold small text-dark mt-1">สินค้าแนะนำ</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ZONE 03 — Retail Network & Promotions (เครือข่ายธุรกิจและโปรโมชั่น) -->
        <div class="compact-zone">
            <div class="section-title text-success"><i class="bi bi-network-wired"></i> 02 / เครือข่ายธุรกิจและโปรโมชั่น</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border h-100 d-flex flex-column justify-content-between">
                        <div>
                            <h6 class="fw-bold text-dark mb-1"><i class="bi bi-shop-window text-success me-1"></i> เครือข่ายร้านคุ้มจริง & พันธมิตร</h6>
                            <p class="text-muted small mb-2">เชื่อมโยงเครือข่ายร้านโชห่วยและมินิมาร์ทใน จ.ยโสธร และจังหวัดใกล้เคียงกว่า 100+ ร้านค้า</p>
                        </div>
                        <a href="index.php?slug=network" class="btn btn-sm btn-success rounded-pill px-3 fw-bold align-self-start">ดูเครือข่ายทั้งหมด</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border h-100 d-flex flex-column justify-content-between">
                        <div>
                            <h6 class="fw-bold text-dark mb-1"><i class="bi bi-tags text-warning me-1"></i> โปรโมชั่นสินค้าราคาพิเศษ</h6>
                            <p class="text-muted small mb-2">อัปเดตเรทราคาส่งยกลัง โบรชัวร์ส่วนลดประจำเดือน และดีลคุ้มค่าสำหรับร้านค้าปลีก</p>
                        </div>
                        <a href="index.php?slug=update" class="btn btn-sm btn-warning rounded-pill px-3 fw-bold text-dark align-self-start">ดูโปรโมชั่นล่าสุด</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ZONE 04 — News, Activities & Corporate HR (ข่าวสารและองค์กร) -->
        <div class="compact-zone">
            <div class="section-title text-dark"><i class="bi bi-newspaper"></i> 03 / ข่าวสาร กิจกรรม และองค์กร</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <h6 class="fw-bold text-secondary small text-uppercase mb-2"><i class="bi bi-megaphone me-1"></i> ข่าวสารและอัปเดตล่าสุด</h6>
                    <?php 
                    try {
                        $news_list = $active_db->query("SELECT title, slug FROM pages WHERE status = 'published' ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    } catch (Exception $e) { $news_list = []; }
                    ?>
                    <ul class="list-unstyled small mb-0">
                        <?php if(empty($news_list)): ?>
                            <li class="text-muted">ยังไม่มีประกาศข่าวสาร</li>
                        <?php else: ?>
                            <?php foreach($news_list as $n): ?>
                                <li class="mb-2 pb-1 border-bottom"><a href="index.php?slug=<?= htmlspecialchars($n['slug']) ?>" class="text-decoration-none text-dark fw-semibold text-truncate d-block"><i class="bi bi-chevron-right text-primary me-1"></i> <?= htmlspecialchars($n['title']) ?></a></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold text-secondary small text-uppercase mb-2"><i class="bi bi-calendar-event me-1"></i> ปฏิทินกิจกรรม HR</h6>
                    <?php 
                    try {
                        $hr_list = $active_db->query("SELECT event_title, event_date FROM hr_events ORDER BY event_date ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    } catch (Exception $e) { $hr_list = []; }
                    ?>
                    <ul class="list-unstyled small mb-0">
                        <?php if(empty($hr_list)): ?>
                            <li class="text-muted">ยังไม่มีตารางกิจกรรม</li>
                        <?php else: ?>
                            <?php foreach($hr_list as $ev): ?>
                                <li class="mb-2 pb-1 border-bottom d-flex justify-content-between align-items-center">
                                    <span class="text-dark fw-semibold text-truncate pe-2"><i class="bi bi-dot text-success"></i> <?= htmlspecialchars($ev['event_title']) ?></span>
                                    <span class="badge bg-light text-secondary border flex-shrink-0"><?= htmlspecialchars($ev['event_date']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- ZONE 05 — Operations, Support & Contact (ติดต่อ Helpdesk, แผนที่ และบริการช่วยเหลือ) -->
        <div class="compact-zone" id="helpdeskSection">
            <div class="section-title text-danger"><i class="bi bi-headset"></i> 04 / ติดต่อและศูนย์ช่วยเหลือ (Helpdesk & Support)</div>
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="p-3 bg-light rounded-3 border h-100">
                        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-geo-alt-fill text-danger me-1"></i> ข้อมูลติดต่อ & แผนที่คลังใหญ่</h6>
                        <p class="small text-secondary mb-2"><?= htmlspecialchars($site_address) ?></p>
                        <p class="small text-secondary mb-3"><i class="bi bi-telephone text-success me-1"></i> โทร: <?= htmlspecialchars($site_phone) ?> | <i class="bi bi-clock text-warning me-1"></i> <?= htmlspecialchars($warehouse_hours) ?></p>
                        <div class="ratio ratio-16x9 rounded overflow-hidden border">
                            <?= !empty($site_settings['map_embed']) ? $site_settings['map_embed'] : '<iframe src="https://www.google.com/maps/embed?pb=..." style="border:0;" allowfullscreen="" loading="lazy"></iframe>' ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="p-3 bg-light rounded-3 border h-100">
                        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-ticket-detailed text-primary me-1"></i> ส่ง Ticket แจ้งปัญหาออนไลน์</h6>
                        <form action="index.php#helpdeskSection" method="POST">
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-secondary mb-1">ชื่อผู้แจ้ง / ร้านค้า *</label>
                                <input type="text" name="sender_name" class="form-control form-control-sm" required placeholder="ระบุชื่อของคุณ">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-secondary mb-1">แผนกที่ต้องการติดต่อ *</label>
                                <select name="department" class="form-select form-select-sm" required>
                                    <option value="IT Support">IT Support</option>
                                    <option value="HR">ฝ่ายทรัพยากรบุคคล (HR)</option>
                                    <option value="Accounting">ฝ่ายบัญชีและการเงิน</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-secondary mb-1">หัวข้อปัญหา *</label>
                                <input type="text" name="issue_title" class="form-control form-control-sm" required placeholder="ระบุหัวข้อปัญหา">
                            </div>
                            <button type="submit" name="submit_ticket" class="btn btn-primary btn-sm w-100 fw-bold rounded-pill py-2"><i class="bi bi-send me-1"></i> ส่งคำร้องขอความช่วยเหลือ</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

<footer class="bg-dark text-white py-4 mt-auto">
    <div class="container text-center small text-white-50">
        <p class="mb-1"><?= htmlspecialchars($site_name) ?> — <?= htmlspecialchars($site_address) ?></p>
        <p class="mb-0">Copyright © 2026 Big Cat Mart Yasothon. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
// ฟังก์ชันสั่งเปิดกล่อง AI Chatbot เมื่อคลิกที่การ์ดสินค้าค้าส่ง
        function openAIChatBot() {
            const chatBox = document.getElementById('aiChatBox');
            const floatingChatContainer = document.getElementById('floatingChatContainer');
            const floatingMainIcon = document.getElementById('floatingMainIcon');
            
            if (chatBox) {
                chatBox.style.display = 'flex';
                if (floatingChatContainer) {
                    floatingChatContainer.classList.remove('active');
                }
                if (floatingMainIcon) {
                    floatingMainIcon.className = 'fas fa-comments fa-lg';
                }
                const userInput = document.getElementById('aiUserInput');
                if (userInput) {
                    userInput.focus();
                }
            }
        }
</script>
</body>
</html>