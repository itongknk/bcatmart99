<?php
session_start();
include 'config/db.php';

// 1. ดึงข้อมูลการตั้งค่าเว็บไซต์ (Centralized Settings)
try {
    $settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch() ?: [];
} catch (Exception $e) {
    $settings = [];
}

// กำหนดค่า Default ป้องกันตัวแปรหายหรือไม่มีค่า
$siteName       = $settings['site_name'] ?? 'บิ๊กแคทมาร์ท ยโสธร';
$siteLogo       = $settings['logo'] ?? '';
$siteFavicon    = $settings['favicon'] ?? '';
$phoneNo        = $settings['phone'] ?? '';
$lineId         = $settings['line_id'] ?? '';
$addressText    = $settings['address'] ?? '';
$mapEmbedCode   = $settings['map_embed'] ?? '';
$footerText     = $settings['footer_text'] ?? '';

// สถานะ Toggle จาก Settings (ค่าเริ่มต้นเป็น 1 หรือ 0 ตามความเหมาะสม)
$enablePopup    = intval($settings['enable_popup'] ?? 1);
$enableSlider   = intval($settings['enable_slider'] ?? 1);
$enableTicker   = intval($settings['enable_ticker'] ?? 1);
$enableChat     = intval($settings['enable_floating_chat'] ?? 1);
$enableArticles = intval($settings['enable_articles'] ?? 1);
$enableYoutube  = intval($settings['enable_youtube'] ?? 1);
$enableFacebook = intval($settings['enable_facebook'] ?? 0);
$enableTiktok   = intval($settings['enable_tiktok'] ?? 0);

// ข้อมูลโซเชียลและประกาศ
$noticeTitle    = trim($settings['notice_title'] ?? '');
$noticeContent  = trim($settings['notice_content'] ?? '');
$noticeUrl      = trim($settings['notice_url'] ?? '');
$fbPageUrl      = trim($settings['facebook_page_url'] ?? '');
$ytEmbedUrl     = trim($settings['youtube_embed_url'] ?? '');
$tiktokUrl      = trim($settings['tiktok_url'] ?? '');

// 2. ดึงข้อมูลสไลด์โชว์ (เฉพาะเมื่อเปิดใช้งาน)
$slider_images = [];
if ($enableSlider === 1) {
    try {
        $slider_images = $pdo->query("SELECT * FROM slider_images ORDER BY id DESC")->fetchAll() ?: [];
    } catch (Exception $e) {
        $slider_images = [];
    }
}

// 3. ตรวจสอบสถานะการเปิด-ปิด Popup Banner (แสดงเฉพาะสถานะ active และเมื่อเปิดใช้งานใน settings)
$popup_banner = null;
if ($enablePopup === 1) {
    try {
        $check_table = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='popup_banners'")->fetch();
        if ($check_table) {
            $popup_banner = $pdo->query("SELECT * FROM popup_banners WHERE status = 'active' ORDER BY id DESC LIMIT 1")->fetch();
        }
    } catch (Exception $e) {
        $popup_banner = null;
    }
}

// โฟลเดอร์รูปภาพโปรโมชั่นสำรอง
$promo_dir = 'image/';
$promo_images = [];
if (is_dir($promo_dir)) {
    $files = scandir($promo_dir);
    foreach ($files as $file) {
        if (strpos(strtolower($file), 'promo') === 0) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $promo_images[] = $promo_dir . $file;
            }
        }
    }
}

// ตรวจสอบ Slug หน้าเพจ (เฉพาะที่เผยแพร่แล้ว status = 'published')
$slug = $_GET['slug'] ?? '';
$page_detail = null;

if (!empty($slug)) {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? AND status = 'published'");
    $stmt->execute([$slug]);
    $page_detail = $stmt->fetch();
}

// เชื่อมต่อระบบ AI Chatbot กับ bot_service.py ผ่าน shell_exec
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['chat_question'])) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $user_question = trim($_POST['chat_question']);
    if ($user_question === '') {
        echo json_encode(["status" => "error", "reply" => "กรุณาระบุคำถามครับ"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!function_exists('shell_exec')) {
        echo json_encode(["status" => "error", "reply" => "เซิร์ฟเวอร์ปิดใช้งาน shell_exec"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $python_path = "python";
    $script_path = __DIR__ . DIRECTORY_SEPARATOR . "ai_backend" . DIRECTORY_SEPARATOR . "bot_service.py";

    if (!file_exists($script_path)) {
        echo json_encode(["status" => "error", "reply" => "ไม่พบไฟล์ ai_backend/bot_service.py"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cmd = escapeshellarg($python_path) . " " . escapeshellarg($script_path) . " " . escapeshellarg($user_question) . " 2>&1";
    $output = shell_exec($cmd);

    if ($output === null || trim($output) === '') {
        echo json_encode(["status" => "error", "reply" => "ไม่ได้รับคำตอบจากระบบบอท (output ว่าง)"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(["status" => "success", "reply" => trim($output)], JSON_UNESCAPED_UNICODE);
    exit;
}
// ฟังก์ชันส่ง Line Notify
function sendLineNotify($message, $token) {
    if (empty($token)) { return false; }
    $queryData = array('message' => $message);
    $queryData = http_build_query($queryData, '', '&');
    $headerOptions = array(
        'http' => array(
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n" .
                        "Authorization: Bearer " . trim($token) . "\r\n",
            'content' => $queryData,
            'timeout' => 5
        )
    );
    $context = stream_context_create($headerOptions);
    return @file_get_contents("https://notify-api.line.me/api/notify", false, $context);
}

// จัดการการส่งใบเสนอราคา (Quotation / RFQ)
$quote_msg = '';
$quote_success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quotation'])) {
    $company_name = trim($_POST['company_name'] ?? '');
    $contact_name = trim($_POST['contact_name'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $item_details = trim($_POST['item_details'] ?? '');

    if (!empty($company_name) && !empty($contact_name) && !empty($phone) && !empty($item_details)) {
        try {
            $check_q_table = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='quotations'")->fetch();
            if (!$check_q_table) {
                $pdo->exec("CREATE TABLE IF NOT EXISTS quotations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    company_name TEXT,
                    contact_name TEXT,
                    phone TEXT,
                    item_details TEXT,
                    status TEXT DEFAULT 'รอออกใบเสนอราคา',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
            }

            $stmt = $pdo->prepare("INSERT INTO quotations (company_name, contact_name, phone, item_details, status) VALUES (?, ?, ?, ?, 'รอออกใบเสนอราคา')");
            $stmt->execute([$company_name, $contact_name, $phone, $item_details]);

            $line_enabled = intval($settings['enable_line_notify'] ?? 0);
            $line_token   = trim($settings['line_notify_token'] ?? '');

            if ($line_enabled === 1 && !empty($line_token)) {
                $line_message = "\n📦 มีคำขอใบเสนอราคา (Quotation) ใหม่!\n" .
                                 "----------------------------------\n" .
                                 "🏢 ร้านค้า/บริษัท: " . $company_name . "\n" .
                                 "👤 ผู้ติดต่อ: " . $contact_name . "\n" .
                                 "📞 เบอร์โทร: " . $phone . "\n" .
                                 "🛒 รายการสินค้า: " . $item_details . "\n" .
                                 "⚡ สถานะ: รอออกใบเสนอราคา";
                sendLineNotify($line_message, $line_token);
            }

            $quote_success = true;
            $quote_msg = "ส่งคำขอใบเสนอราคาเรียบร้อยแล้ว ทีมงานจะติดต่อกลับเพื่อแจ้งเรทราคาส่งโดยเร็วที่สุด!";
        } catch (Exception $e) {
            $quote_msg = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage();
        }
    } else {
        $quote_msg = "กรุณากรอกข้อมูลให้ครบถ้วนทุกช่องครับ";
    }
}

// ดึงข้อมูลบทความและหมวดหมู่ต่างๆ (จำกัดค่า footer_recent_limit ด้วย intval ปลอดภัยต่อ SQL)
try {
    $update_items     = $pdo->query("SELECT * FROM pages WHERE type = 'update' AND status = 'published' ORDER BY id DESC LIMIT 3")->fetchAll() ?: [];
    $news_items       = $pdo->query("SELECT * FROM pages WHERE type = 'news' AND status = 'published' ORDER BY id DESC LIMIT 3")->fetchAll() ?: [];
    $governance_items = $pdo->query("SELECT * FROM pages WHERE type = 'governance' AND status = 'published' ORDER BY id DESC LIMIT 3")->fetchAll() ?: [];

    $footer_limit = max(1, min(20, intval($settings['footer_recent_limit'] ?? 6)));
    $stmt_recent = $pdo->prepare("SELECT title, slug FROM pages WHERE status = 'published' ORDER BY id DESC LIMIT ?");
    $stmt_recent->bindValue(1, $footer_limit, PDO::PARAM_INT);
    $stmt_recent->execute();
    $recent_pages = $stmt_recent->fetchAll() ?: [];

    $downloads_list = [];
    $check_dl = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='downloads'")->fetch();
    if ($check_dl) {
        $downloads_list = $pdo->query("SELECT * FROM downloads ORDER BY id DESC LIMIT 4")->fetchAll() ?: [];
    }
} catch (Exception $e) {
    $update_items = $news_items = $governance_items = $recent_pages = $downloads_list = [];
}

// สแกนไฟล์วิดีโอทั้งหมดในโฟลเดอร์ assets/video/
$videoDir = "assets/video/";
$videoFiles = [];
if (is_dir($videoDir)) {
    $files = scandir($videoDir);
    foreach ($files as $file) {
        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mp4') {
            $videoFiles[] = $videoDir . $file;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteName) ?></title>
    <?php if (!empty($siteFavicon)): ?>
        <link rel="icon" href="<?= htmlspecialchars($siteFavicon) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #f4f6f9;
            --card-bg: #ffffff;
            --text-color: #333333;
            --border-color: #e3e6f0;
        }
        [data-theme="dark"] {
            --bg-color: #121212;
            --card-bg: #1e1e1e;
            --text-color: #e0e0e0;
            --border-color: #2c2c2c;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Sarabun', sans-serif;
            color: var(--text-color);
            transition: background-color 0.3s, color 0.3s;
        }

        .card-custom {
            border: 1px solid var(--border-color);
            border-radius: 12px;
            background: var(--card-bg);
            padding: 20px;
            height: 100%;
            box-shadow: 0 0.15rem 1.25rem rgba(58, 59, 69, 0.05);
            transition: all 0.25s ease-in-out;
        }
        .card-custom:hover { box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1); }

        .section-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0d6efd;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 10px;
            margin-bottom: 16px;
            gap: 8px;
            position: relative;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background-color: #0d6efd;
        }
        .section-title span { flex: 1; word-break: break-word; }
        .section-title a { font-size: 0.8rem; text-decoration: none; font-weight: 500; color: #6c757d; white-space: nowrap; }
        .section-title a:hover { color: #0d6efd; }

        .promo-banner-wrapper { position: relative; overflow: hidden; border-radius: 10px; cursor: pointer; }
        .promo-banner-img { width: 100%; max-height: 450px; object-fit: cover; border-radius: 10px; transition: transform 0.5s ease; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .promo-banner-wrapper:hover .promo-banner-img { transform: scale(1.02); }

        .floating-chat { position: fixed; bottom: 25px; right: 20px; z-index: 1000; display: flex; flex-direction: column; gap: 8px; align-items: flex-end; }
        .floating-buttons-group { display: flex; flex-direction: column; gap: 8px; transition: all 0.3s ease; max-height: 0; opacity: 0; overflow: hidden; pointer-events: none; }
        .floating-chat.active .floating-buttons-group { max-height: 200px; opacity: 1; pointer-events: auto; }
        .ai-chat-box { position: fixed; bottom: 140px; right: 20px; width: 360px; height: 450px; background: var(--card-bg); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); z-index: 1001; display: none; flex-direction: column; overflow: hidden; border: 1px solid var(--border-color); }
        .ai-chat-header { background: #0d6efd; color: white; padding: 12px 15px; font-weight: bold; display: flex; justify-content: space-between; align-items: center; }
        .ai-chat-body { flex: 1; padding: 15px; overflow-y: auto; background: var(--bg-color); font-size: 0.9rem; display: flex; flex-direction: column; gap: 10px; }
        .ai-chat-footer { padding: 10px 15px; background: var(--card-bg); border-top: 1px solid var(--border-color); display: flex; gap: 8px; }

        .navbar-nav-scroll { max-width: 100%; overflow-x: auto; flex-wrap: nowrap; white-space: nowrap; padding-bottom: 4px; }
        .navbar-nav-scroll::-webkit-scrollbar { height: 4px; }
        .navbar-nav-scroll::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.4); border-radius: 4px; }

        .content-body, .content-body *, .content-body table, .content-body tr, .content-body td, .content-body th { color: #333333 !important; }
        .floating-search-container { position: sticky; top: 0; z-index: 1000; background-color: #ffffff; padding: 10px 15px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); transition: all 0.3s ease; }
        .sticky-search-wrapper { position: sticky; top: 0; z-index: 1030; background-color: #ffffff; padding: 10px 15px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05); width: 100%; }

        .slider-container { width: 100%; height: 450px; background-color: #000; }
        .slider-img { width: 100%; height: 100%; object-fit: cover; object-position: center; }
        @media (max-width: 992px) { .slider-container { height: 350px; } }
        @media (max-width: 576px) { .slider-container { height: 220px; } }

        .colorful-card { border: 1px solid rgba(0, 0, 0, 0.05) !important; transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .colorful-card:hover { transform: translateY(-3px); box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.12) !important; }
        .card-blue { background-color: #e7f1ff !important; color: #0d6efd; }
        .card-green { background-color: #d1e7dd !important; color: #198754; }
        .card-yellow { background-color: #fff3cd !important; color: #ffc107; }
        .card-red { background-color: #f8d7da !important; color: #dc3545; }
        .card-purple { background-color: #e2d9f3 !important; color: #6f42c1; }
        .card-teal { background-color: #cff4fc !important; color: #0dcaf0; }
        .card-dark-soft { background-color: #f1f3f5 !important; color: #212529; }

        /* โหมดย่อลอยมุมซ้ายล่างเมื่อเลื่อนพ้นบล็อกวิดีโอหลัก (ไม่ทับปุ่มแชทมุมขวาล่าง) */
        #videoContainerWrapper.floating-mode {
            position: fixed !important;
            bottom: 85px !important;
            left: 14px !important;
            right: auto !important;
            width: 210px !important;
            height: 118px !important;
            margin: 0 !important;
            z-index: 998 !important;
            transition: all 0.25s ease;
        }
        #videoContainerWrapper.floating-mode .card,
        #videoContainerWrapper.floating-mode .ratio {
            width: 100% !important;
            height: 100% !important;
            aspect-ratio: auto !important;
            margin: 0 !important;
            border-radius: 12px !important;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35) !important;
        }
        @media (min-width: 768px) {
            #videoContainerWrapper.floating-mode {
                bottom: 95px !important;
                left: 24px !important;
                width: 280px !important;
                height: 158px !important;
            }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- แถบประกาศด่วน (Ticker) -->
    <?php if ($enableTicker === 1 && !empty($noticeTitle)): ?>
    <div class="bg-warning text-dark py-1 px-3 small border-bottom shadow-sm">
        <div class="container d-flex align-items-center justify-content-between">
            <div class="text-truncate">
                <i class="fas fa-bullhorn me-1"></i> <strong><?= htmlspecialchars($noticeTitle) ?>:</strong> <?= htmlspecialchars($noticeContent) ?>
            </div>
            <?php if (!empty($noticeUrl)): ?>
                <a href="<?= htmlspecialchars($noticeUrl) ?>" class="btn btn-sm btn-dark py-0 px-2 text-warning fw-bold" style="font-size: 0.7rem;">รายละเอียด</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- กล่องค้นหาและแถบเมนูแบบตรึงติดด้านบน (Sticky) -->
    <div class="sticky-top bg-light shadow-sm" style="top: 0; z-index: 1030;">
        <div class="container py-1 bg-white border-bottom">
            <div class="sticky-search-wrapper">
                <form action="search.php" method="get" class="d-flex align-items-center position-relative w-100 mx-auto" style="max-width: 450px;">
                    <div class="input-group input-group-sm shadow-none">
                        <span class="input-group-text bg-white border-end-0 text-muted ps-2 py-1">
                            <i class="fas fa-search" style="font-size: 0.8rem;"></i>
                        </span>
                        <input type="text" name="q" class="form-control border-start-0 border-end-0 ps-1 py-1"
                               placeholder="ค้นหาสินค้า โปรโมชั่น ข่าวสาร..."
                               value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8') : '' ?>"
                               minlength="2" maxlength="120" required autocomplete="off" style="font-size: 0.82rem;">
                        <?php if (!empty($_GET['q'])): ?>
                            <a href="search.php" class="input-group-text bg-white border-start-0 border-end-0 text-secondary text-decoration-none py-1 px-2" title="ล้างคำค้นหา">
                                <i class="fas fa-times" style="font-size: 0.8rem;"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-none py-2 mb-0">
            <div class="container">
                <a class="navbar-brand fw-bold fs-6 d-flex align-items-center text-white text-decoration-none me-3" href="index.php">
                    <?php if (!empty($siteLogo)): ?>
                        <img src="<?= htmlspecialchars($siteLogo) ?>" height="22" class="me-2 rounded bg-white p-1" alt="Logo">
                    <?php else: ?>
                        <i class="fas fa-store text-warning me-2"></i>
                    <?php endif; ?>
                    <span class="text-truncate" style="max-width: 160px; font-size: 0.95rem;"><?= htmlspecialchars($siteName) ?></span>
                </a>

                <button class="navbar-toggler border-0 py-0 px-2 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon" style="width: 1em; height: 1em;"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNavbar">
                    <ul class="navbar-nav ms-auto mb-1 mb-lg-0 gap-lg-2 navbar-nav-scroll align-items-lg-center">
                        <?php
                        try {
                            $main_menus = $pdo->query("SELECT * FROM menus WHERE parent_id = 0 ORDER BY sort_order ASC, id ASC")->fetchAll();
                            if ($main_menus) {
                                foreach ($main_menus as $m) {
                                    $m_id   = $m['id'];
                                    $m_name = htmlspecialchars($m['name']);
                                    $m_url  = htmlspecialchars($m['url']);

                                    $stmt_sub = $pdo->prepare("SELECT * FROM menus WHERE parent_id = ? ORDER BY sort_order ASC, id ASC");
                                    $stmt_sub->execute([$m_id]);
                                    $sub_menus = $stmt_sub->fetchAll();

                                    if (!empty($sub_menus)) {
                                        echo '<li class="nav-item dropdown flex-shrink-0">';
                                        echo '<a class="nav-link dropdown-toggle text-white fw-semibold small py-1" href="#" id="menuDrop'.$m_id.'" role="button" data-bs-toggle="dropdown" aria-expanded="false">';
                                        echo '<i class="fas fa-folder me-1"></i> '.$m_name;
                                        echo '</a>';
                                        echo '<ul class="dropdown-menu shadow border-0" aria-labelledby="menuDrop'.$m_id.'">';
                                        foreach ($sub_menus as $sub) {
                                            echo '<li><a class="dropdown-item py-1 small" href="'.htmlspecialchars($sub['url']).'"><i class="fas fa-angle-right me-2 text-primary"></i> '.htmlspecialchars($sub['name']).'</a></li>';
                                        }
                                        echo '</ul>';
                                        echo '</li>';
                                    } else {
                                        $icon = '<i class="fas fa-link me-1"></i> ';
                                        if (strpos($m_url, 'index.php') !== false && $m_url == 'index.php') {
                                            $icon = '<i class="fas fa-home me-1"></i> ';
                                        }
                                        echo '<li class="nav-item flex-shrink-0"><a class="nav-link text-white fw-semibold small py-1" href="'.$m_url.'">'.$icon.$m_name.'</a></li>';
                                    }
                                }
                            } else {
                                echo '<li class="nav-item flex-shrink-0"><a class="nav-link text-white fw-semibold small py-1" href="index.php"><i class="fas fa-home me-1"></i> หน้าแรก</a></li>';
                            }
                        } catch (Exception $e) {
                            echo '<li class="nav-item flex-shrink-0"><a class="nav-link text-white fw-semibold small py-1" href="index.php"><i class="fas fa-home me-1"></i> หน้าแรก</a></li>';
                        }
                        ?>
                        <li class="nav-item flex-shrink-0">
                            <a class="nav-link text-white fw-semibold small py-1" href="index.php#quoteSection"><i class="fas fa-file-invoice-dollar me-1"></i> ขอใบเสนอราคา</a>
                        </li>
                        <li class="nav-item flex-shrink-0 ms-lg-2 my-1 my-lg-0">
                            <button id="themeToggleBtn" class="btn btn-sm btn-outline-light rounded-pill px-2 py-0" style="font-size: 0.7rem;" title="สลับโหมด">
                                <i class="fas fa-moon" id="themeIcon"></i> <span id="themeText">โหมดมืด</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </div>

    <!-- Main Content Area -->
    <div class="container flex-grow-1 mb-4 px-2 px-md-3">
        <?php if ($page_detail): ?>
            <div class="card shadow-sm p-4 bg-white mb-4 border-0 rounded-4">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-3">
                        <li class="breadcrumb-item"><a href="index.php">หน้าแรก</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($page_detail['title']) ?></li>
                    </ol>
                </nav>
                <h2 class="fw-bold text-primary mb-3"><?= htmlspecialchars($page_detail['title']) ?></h2>
                <?php if (!empty($page_detail['image']) && file_exists($page_detail['image'])): ?>
                    <img src="<?= htmlspecialchars($page_detail['image']) ?>" class="img-fluid rounded-3 mb-4 shadow-sm" style="max-height: 350px; width: 100%; object-fit: cover;" alt="Page Image">
                <?php endif; ?>
                <div class="content-body lh-lg"><?= $page_detail['content'] ?></div>
                <div class="mt-4 pt-3 border-top">
                    <a href="index.php" class="btn btn-secondary btn-sm rounded-pill px-3"><i class="fas fa-arrow-left me-1"></i> กลับหน้าแรก</a>
                </div>
            </div>
        <?php else: ?>

            <!-- ZONE หลัก -->
            <div class="card shadow-sm border-0 mb-2 bg-white p-4 rounded-4">

                <!-- ส่วนที่ 1: แนะนำธุรกิจ -->
                <div class="mb-3">
                    <div class="section-title text-primary border-primary mb-3">
                        <span><i class="fas fa-store me-1"></i> แนะนำธุรกิจและบริการหลัก</span>
                    </div>
                    <div class="text-start">
                        <h4 class="fw-bold text-dark mb-1">
                            <?= htmlspecialchars($siteName) ?>
                        </h4>
                        <p class="text-muted small mb-2">
                            ศูนย์ค้าส่งและกระจายสินค้า ยกลังราคาส่ง บริการจัดส่งถึงหน้าร้าน
                        </p>
                        <div class="d-flex flex-row flex-nowrap align-items-center gap-2 mt-3">
    <a href="index.php?slug=about" class="btn btn-outline-primary btn-sm rounded-pill px-2 py-1 flex-fill text-nowrap" style="font-size: 0.72rem;">
        <i class="fas fa-info-circle me-1"></i> เกี่ยวเรา / วิสัยทัศน์
    </a>
    <a href="csr.php" class="btn btn-outline-primary btn-sm rounded-pill px-2 py-1 flex-fill text-nowrap" style="font-size: 0.72rem;">
        <i class="fas fa-hands-helping me-1"></i> กิจกรรมเพื่อสังคม (CSR)
    </a>
</div>
                    </div>
                </div>

                <!-- SECTION: Playlist Video Showcase + Auto Floating -->
                <div class="my-3" id="videoContainerWrapper">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-black position-relative">
                        <div class="ratio ratio-21x9 w-100" id="videoRatioBox">
                            <?php if (!empty($videoFiles)): ?>
                                <video id="playlistVideo" autoplay muted playsinline preload="auto" class="w-100 h-100" style="object-fit: cover;" poster="assets/bg.png">
                                    Your browser does not support the video tag.
                                </video>
                                <button type="button" id="closeFloatingBtn"
                                        class="btn-close btn-close-white position-absolute top-0 end-0 m-2 bg-dark bg-opacity-75 p-2 rounded-circle shadow"
                                        style="display: none; z-index: 1005; font-size: 0.65rem;"
                                        onclick="closeFloatingVideo(event)" title="ปิดวิดีโอลอย"></button>
                            <?php else: ?>
                                <div class="d-flex align-items-center justify-content-center text-white h-100 small">
                                    <i class="fas fa-exclamation-triangle me-2 text-warning"></i> ไม่พบไฟล์วิดีโอในโฟลเดอร์ assets/video/
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ส่วนที่ 2: สไลด์โชว์โปรโมชัน -->
                <?php if ($enableSlider === 1 && !empty($slider_images)): ?>
                <div id="businessPromoCarousel" class="carousel slide mb-1" data-bs-ride="carousel">
                    <div class="carousel-indicators">
                        <?php foreach ($slider_images as $index => $slide): ?>
                            <button type="button" data-bs-target="#businessPromoCarousel" data-bs-slide-to="<?= $index ?>" <?= $index === 0 ? 'class="active"' : '' ?>></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="carousel-inner rounded-3 shadow-sm">
                        <?php foreach ($slider_images as $index => $slide): ?>
                            <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                                <div class="promo-banner-wrapper">
                                    <img src="<?= htmlspecialchars($slide['image_path']) ?>" class="d-block w-100 promo-banner-img" alt="Promotion Banner" style="max-height: 350px; object-fit: cover;">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ส่วนหมวดหมู่สินค้าและบริการ -->
                <div class="border-top pt-3 mt-3">
                    <div class="section-title text-primary border-primary mb-2" style="font-size: 0.9rem;">
                        <span><i class="fas fa-th-large me-1"></i> หมวดหมู่สินค้าและบริการ</span>
                    </div>

                    <div class="row g-2 text-center">
                        <div class="col-3">
                            <a href="javascript:void(0);" onclick="openAIChatBot()" class="text-decoration-none">
                                <div class="rounded-3 p-2 h-100 shadow-sm colorful-card card-blue">
                                    <i class="fas fa-boxes-stacked mb-1" style="font-size: 1.2rem;"></i>
                                    <span class="d-block text-dark fw-bold text-truncate" style="font-size: 0.65rem;">สินค้าค้าส่ง</span>
                                </div>
                            </a>
                        </div>
                        <div class="col-3">
                            <a href="product.php" class="text-decoration-none">
                                <div class="rounded-3 p-2 h-100 shadow-sm colorful-card card-green">
                                    <i class="fas fa-shopping-cart mb-1" style="font-size: 1.2rem;"></i>
                                    <span class="d-block text-dark fw-bold text-truncate" style="font-size: 0.65rem;">สินค้าค้าปลีก</span>
                                </div>
                            </a>
                        </div>
                        <div class="col-3">
                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#promoGalleryModal" class="text-decoration-none">
                                <div class="rounded-3 p-2 h-100 shadow-sm colorful-card card-yellow">
                                    <i class="fas fa-star mb-1" style="font-size: 1.2rem;"></i>
                                    <span class="d-block text-dark fw-bold text-truncate" style="font-size: 0.65rem;">สินค้าแนะนำ</span>
                                </div>
                            </a>
                        </div>
                        <div class="col-3">
                            <a href="#quoteSection" class="text-decoration-none">
                                <div class="rounded-3 p-2 h-100 shadow-sm colorful-card card-red">
                                    <i class="fas fa-file-invoice-dollar mb-1" style="font-size: 1.2rem;"></i>
                                    <span class="d-block text-dark fw-bold text-truncate" style="font-size: 0.65rem;">ขอใบเสนอราคา</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- เครือข่ายธุรกิจ -->
                <div class="border-top pt-3 mt-3">
                    <label class="form-label text-muted small fw-bold mb-2"><i class="fas fa-network-wired me-1"></i> เครือข่ายธุรกิจ</label>
                    <div class="row g-2 text-center">
                        <div class="col-6">
                            <a href="history.php#network-map" class="text-decoration-none">
                                <div class="p-2 rounded-3 h-100 shadow-sm colorful-card card-purple">
                                    <i class="fas fa-store mb-1"></i>
                                    <span class="d-block text-dark small fw-bold" style="font-size: 0.75rem;">สาขาหลัก & ย่อย</span>
                                </div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="history.php" class="text-decoration-none">
                                <div class="p-2 rounded-3 h-100 shadow-sm colorful-card card-teal">
                                    <i class="fas fa-handshake mb-1"></i>
                                    <span class="d-block text-dark small fw-bold" style="font-size: 0.75rem;">พันธมิตรการค้า</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ZONE 03: ข่าวสาร กิจกรรม และองค์กร -->
            <?php if ($enableArticles === 1): ?>
            <div class="card shadow-sm border-0 mb-2 bg-white p-4 rounded-4">
                <div class="section-title text-primary border-primary mb-1">
                    <span><i class="fas fa-newspaper me-2"></i> 03 / ข่าวสาร กิจกรรม และองค์กร</span>
                </div>

                <div class="mb-1">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-secondary"><i class="fas fa-newspaper text-primary me-1"></i> ข่าวสารและกิจกรรมล่าสุด</span>
                        <a href="index.php?slug=update" class="text-decoration-none small text-muted">ดูทั้งหมด <i class="fas fa-chevron-right"></i></a>
                    </div>

                    <?php
                    $updates_list = $pdo->query("SELECT title, slug, 'update' as category FROM pages WHERE type = 'update' AND status = 'published' ORDER BY id DESC LIMIT 2")->fetchAll() ?: [];
                    $news_list    = $pdo->query("SELECT title, slug, 'news' as category FROM pages WHERE type = 'news' AND status = 'published' ORDER BY id DESC LIMIT 2")->fetchAll() ?: [];
                    $events_list  = $pdo->query("SELECT event_title as title, 'events' as category FROM hr_events ORDER BY event_date ASC LIMIT 2")->fetchAll() ?: [];
                    $all_activities = array_merge($updates_list, $news_list, $events_list);
                    $limited_activities = array_slice($all_activities, 0, 3);
                    ?>

                    <?php if (empty($limited_activities)): ?>
                        <p class="text-muted small text-center py-2">ยังไม่มีข้อมูลข่าวสารหรือกิจกรรม</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush small">
                            <?php foreach ($limited_activities as $item): ?>
                                <a href="<?= isset($item['slug']) ? 'index.php?slug=' . htmlspecialchars($item['slug']) : 'jobs.php?tab=events' ?>" class="list-group-item list-group-item-action px-0 py-2 d-flex justify-content-between align-items-center text-truncate">
                                    <span class="text-dark text-truncate">
                                        <i class="fas fa-angle-right text-primary me-2"></i> <?= htmlspecialchars($item['title']) ?>
                                    </span>
                                    <span class="badge bg-light text-secondary border ms-2 flex-shrink-0">
                                        <?= $item['category'] === 'events' ? 'กิจกรรม' : 'ข่าวสาร' ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ปฏิทินกิจกรรม HR -->
                <div class="border-top pt-3 mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-secondary"><i class="fas fa-calendar-alt text-success me-1"></i> ปฏิทินกิจกรรม HR</span>
                        <a href="jobs.php?tab=events" class="text-decoration-none small text-muted">ดูทั้งหมด <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <?php
                    try {
                        $events = $pdo->query("SELECT * FROM hr_events ORDER BY event_date ASC LIMIT 3")->fetchAll() ?: [];
                    } catch (Exception $e) { $events = []; }
                    ?>
                    <?php if (empty($events)): ?>
                        <p class="text-muted small text-center py-2">ยังไม่มีตารางกิจกรรม</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($events as $ev): ?>
                                <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light border-start border-3 border-success">
                                    <div class="text-truncate me-2">
                                        <strong class="small text-dark d-block text-truncate"><?= htmlspecialchars($ev['event_title']) ?></strong>
                                        <span class="text-muted" style="font-size: 0.75rem;"><i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($ev['location'] ?? 'สำนักงานใหญ่') ?></span>
                                    </div>
                                    <span class="badge bg-white text-dark border px-2 py-1 flex-shrink-0" style="font-size: 0.7rem;">
                                        <?= date('d/m/Y', strtotime($ev['event_date'])) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- อัลบั้มภาพกิจกรรมพนักงาน -->
                <div class="border-top pt-3 mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-secondary"><i class="fas fa-images text-warning me-1"></i> อัลบั้มภาพกิจกรรมพนักงาน</span>
                        <a href="jobs.php?tab=gallery" class="text-decoration-none small text-muted">ดูทั้งหมด <i class="fas fa-chevron-right"></i></a>
                    </div>
                    <?php
                    try {
                        $albums = $pdo->query("SELECT * FROM hr_albums ORDER BY id DESC LIMIT 2")->fetchAll() ?: [];
                    } catch (Exception $e) { $albums = []; }
                    ?>
                    <?php if (empty($albums)): ?>
                        <p class="text-muted small text-center py-2">ยังไม่มีอัลบั้มภาพ</p>
                    <?php else: ?>
                        <div class="row g-2">
                            <?php foreach ($albums as $alb):
                                $stmt_cov = $pdo->prepare("SELECT image_path FROM hr_gallery WHERE album_id = ? ORDER BY id ASC LIMIT 1");
                                $stmt_cov->execute([$alb['id']]);
                                $cov = $stmt_cov->fetch();
                                $cover_img = $cov['image_path'] ?? '';

                                $stmt_cnt = $pdo->prepare("SELECT COUNT(*) FROM hr_gallery WHERE album_id = ?");
                                $stmt_cnt->execute([$alb['id']]);
                                $total_img = $stmt_cnt->fetchColumn();
                            ?>
                                <div class="col-6">
                                    <div class="d-flex align-items-center border rounded-3 p-2 bg-light shadow-sm gap-2">
                                        <div class="position-relative rounded-2 overflow-hidden flex-shrink-0" style="width: 50px; height: 35px; background: #eee;">
                                            <?php if (!empty($cover_img)): ?>
                                                <img src="<?= htmlspecialchars($cover_img) ?>" class="w-100 h-100" style="object-fit: cover;" alt="Cover">
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <strong class="small text-dark d-block text-truncate" style="font-size: 0.75rem;"><?= htmlspecialchars($alb['album_title']) ?></strong>
                                            <span class="text-muted" style="font-size: 0.65rem;"><?= $total_img ?> รูป</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- YouTube / Facebook / TikTok Embed Sections -->
            <?php if (($enableYoutube === 1 && !empty($ytEmbedUrl)) || ($enableFacebook === 1 && !empty($fbPageUrl)) || ($enableTiktok === 1 && !empty($tiktokUrl))): ?>
            <div class="card shadow-sm border-0 mb-2 bg-white p-3 rounded-4">
                <div class="section-title text-primary border-primary mb-3" style="font-size: 0.95rem;">
                    <span><i class="fas fa-video me-2"></i> วิดีโอและสื่อสังคมออนไลน์</span>
                </div>
                <div class="row g-2">
                    <?php if ($enableYoutube === 1 && !empty($ytEmbedUrl)): ?>
                    <div class="col-12">
                        <div class="ratio ratio-16x9 rounded overflow-hidden shadow-sm mb-2">
                            <?= $ytEmbedUrl ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($enableFacebook === 1 && !empty($fbPageUrl)): ?>
                    <div class="<?= (!empty($fbPageUrl) && !empty($tiktokUrl) && $enableFacebook === 1 && $enableTiktok === 1) ? 'col-6' : 'col-12' ?>">
                        <a href="<?= htmlspecialchars($fbPageUrl) ?>" target="_blank" class="p-2 border rounded-3 text-center text-decoration-none d-block h-100 colorful-card card-blue shadow-sm">
                            <div class="mb-1"><i class="fab fa-facebook fa-lg"></i></div>
                            <span class="fw-bold text-dark text-truncate" style="font-size: 0.75rem;">Facebook</span>
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php if ($enableTiktok === 1 && !empty($tiktokUrl)): ?>
                    <div class="<?= (!empty($fbPageUrl) && !empty($tiktokUrl) && $enableFacebook === 1 && $enableTiktok === 1) ? 'col-6' : 'col-12' ?>">
                        <a href="<?= htmlspecialchars($tiktokUrl) ?>" target="_blank" class="p-2 border rounded-3 text-center text-decoration-none d-block h-100 colorful-card card-dark-soft shadow-sm">
                            <div class="mb-1"><i class="fab fa-tiktok fa-lg text-dark"></i></div>
                            <span class="fw-bold text-dark text-truncate" style="font-size: 0.75rem;">TikTok</span>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- ZONE ฟอร์มขอใบเสนอราคา -->
            <div class="card shadow-sm border-0 mb-3 bg-white p-3 p-md-4 rounded-4" id="quoteSection">
                <div class="section-title text-primary border-primary mb-3 pb-2 border-bottom" style="font-size: 0.95rem;">
                    <span><i class="fas fa-file-invoice-dollar me-2"></i> ขอใบเสนอราคา (B2B Wholesale)</span>
                </div>

                <?php if (!empty($quote_msg)): ?>
                    <div class="alert <?= $quote_success ? 'alert-success' : 'alert-danger' ?> alert-dismissible fade show py-2 small" role="alert">
                        <?= htmlspecialchars($quote_msg) ?>
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="bg-light p-2.5 rounded-3 mb-3 border border-light-subtle">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 text-secondary" style="font-size: 0.78rem;">
                        <span><i class="fas fa-phone-alt text-success me-1"></i> โทร: <a href="tel:<?= htmlspecialchars($phoneNo ?? '') ?>" class="text-dark fw-bold text-decoration-none"><?= htmlspecialchars($phoneNo ?: '-') ?></a></span>
                        <span><i class="fab fa-line text-success me-1"></i> Line: <span class="text-dark fw-bold"><?= htmlspecialchars($lineId ?: '-') ?></span></span>
                        <span><i class="fas fa-envelope text-primary me-1"></i> support@bigcatmart.com</span>
                    </div>
                </div>

                <form method="POST" action="index.php#quoteSection">
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">ชื่อร้านค้า / บริษัท</label>
                            <input type="text" name="company_name" class="form-control form-control-sm shadow-none" required placeholder="ระบุชื่อร้านหรือบริษัท">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold text-dark mb-1">ชื่อผู้ติดต่อ</label>
                            <input type="text" name="contact_name" class="form-control form-control-sm shadow-none" required placeholder="ระบุชื่อผู้ประสานงาน">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold text-dark mb-1">เบอร์โทรศัพท์ติดต่อกลับ</label>
                        <input type="text" name="phone" class="form-control form-control-sm shadow-none" required placeholder="เบอร์โทรศัพท์มือถือ">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark mb-1">รายการสินค้าและจำนวนยกลังที่ต้องการ</label>
                        <textarea name="item_details" class="form-control form-control-sm shadow-none" rows="3" required placeholder="ระบุชื่อสินค้า จำนวนลัง หรือความต้องการพิเศษ..."></textarea>
                    </div>

                    <div class="text-center">
                        <button type="submit" name="submit_quotation" class="btn btn-primary btn-sm w-100 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-paper-plane me-1"></i> ส่งคำขอใบเสนอราคา
                        </button>
                    </div>
                </form>
            </div>

        <?php endif; ?>
    </div>

    <!-- Floating Contact & AI Chatbot -->
    <?php if ($enableChat === 1): ?>
    <div class="floating-chat" id="floatingChatContainer">
        <div class="floating-buttons-group" id="floatingButtonsGroup">
            <button id="aiChatToggleBtn" class="btn btn-danger rounded-circle shadow-lg d-flex align-items-center justify-content-center text-white" style="width: 45px; height: 45px;" title="ผู้ช่วยอัจฉริยะ">
                <i class="fas fa-robot"></i>
            </button>
            <?php if (!empty($phoneNo)): ?>
                <a href="tel:<?= htmlspecialchars($phoneNo) ?>" class="btn btn-success rounded-circle shadow-lg d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;" title="โทรด่วน">
                    <i class="fas fa-phone-alt text-white"></i>
                </a>
            <?php endif; ?>
            <?php if (!empty($lineId)): ?>
                <a href="https://line.me/ti/p/~<?= urlencode($lineId) ?>" target="_blank" class="btn btn-primary rounded-circle shadow-lg d-flex align-items-center justify-content-center bg-success border-0" style="width: 45px; height: 45px;" title="LINE OA">
                    <i class="fab fa-line text-white" style="font-size: 1.2rem;"></i>
                </a>
            <?php endif; ?>
        </div>
        <button id="floatingMainBtn" class="btn btn-primary rounded-circle shadow-lg d-flex align-items-center justify-content-center text-white" style="width: 52px; height: 52px;" title="เมนูติดต่อด่วน">
            <i class="fas fa-comments fa-lg" id="floatingMainIcon"></i>
        </button>
    </div>

    <div id="aiChatBox" class="ai-chat-box">
        <div class="ai-chat-header">
            <span><i class="fas fa-robot me-1"></i> ผู้ช่วยอัจฉริยะ</span>
            <button type="button" id="aiChatCloseBtn" class="btn-close btn-close-white btn-sm"></button>
        </div>
        <div id="aiChatContent" class="ai-chat-body">
            <div class="bg-white p-2 rounded shadow-sm border text-dark">สวัสดีครับ สอบถามข้อมูลสินค้าหรือขอใบเสนอราคาได้เลยครับ 😊</div>
        </div>
        <div class="ai-chat-footer">
            <input type="text" id="aiUserInput" class="form-control form-control-sm" placeholder="พิมพ์คำถาม...">
            <button type="button" id="aiSendBtn" class="btn btn-danger btn-sm px-3">ส่ง</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Popup Banner Modal -->
    <?php if ($enablePopup === 1 && !empty($popup_banner)): ?>
    <div class="modal fade" id="welcomePopupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-white border-0 shadow-lg overflow-hidden rounded-4">
                <div class="modal-header bg-primary text-white py-2">
                    <h5 class="modal-title fs-6"><i class="fas fa-bullhorn me-2"></i> โบรชัวร์ & โปรโมชั่นแนะนำ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-0 bg-dark">
                    <?php if (!empty($popup_banner['target_url'])): ?>
                        <a href="<?= htmlspecialchars($popup_banner['target_url']) ?>" target="_blank">
                            <img src="<?= htmlspecialchars($popup_banner['image_path']) ?>" class="img-fluid w-100" alt="Popup Banner">
                        </a>
                    <?php else: ?>
                        <img src="<?= htmlspecialchars($popup_banner['image_path']) ?>" class="img-fluid w-100" alt="Popup Banner">
                    <?php endif; ?>
                </div>
                <div class="modal-footer bg-light justify-content-between py-2">
                    <span class="text-muted small">ตรวจสอบโปรโมชั่นสุดคุ้มและสิทธิพิเศษมากมายได้ทันที</span>
                    <button type="button" class="btn btn-dark btn-sm px-4 fw-bold rounded-pill" data-bs-dismiss="modal">ปิดหน้านี้</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php include 'footer.php'; ?>

    <!-- Cookie Consent -->
    <div id="cookieConsentBanner" class="position-fixed bottom-0 start-0 end-0 bg-dark text-white p-3 shadow-lg border-top border-secondary" style="z-index: 9999; display: none;">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="small text-white-50">เว็บไซต์นี้ใช้คุกกี้เพื่อประสบการณ์ที่ดี <a href="index.php?slug=privacy-policy" class="text-warning">นโยบายความเป็นส่วนตัว</a></div>
            <button id="acceptCookieBtn" class="btn btn-warning btn-sm fw-bold text-dark px-3 rounded-pill">ยอมรับทั้งหมด</button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let isFloatingClosedByUser = false;

        function closeFloatingVideo(event) {
            if (event) event.stopPropagation();
            isFloatingClosedByUser = true;
            const wrapper = document.getElementById('videoContainerWrapper');
            const closeBtn = document.getElementById('closeFloatingBtn');
            if (wrapper) wrapper.classList.remove('floating-mode');
            if (closeBtn) closeBtn.style.display = 'none';
        }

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

        document.addEventListener("DOMContentLoaded", function() {
            // ระบบเล่นวิดีโอทั้งหมดในโฟลเดอร์แบบวนซ้ำ
            const playlist = <?= json_encode($videoFiles); ?>;
            let currentIndex = 0;
            const videoElement = document.getElementById('playlistVideo');
            const wrapper = document.getElementById('videoContainerWrapper');
            const closeBtn = document.getElementById('closeFloatingBtn');

            function playVideo(index) {
                if (!videoElement || playlist.length === 0) return;
                videoElement.src = playlist[index];
                videoElement.load();
                videoElement.play().catch(function(error) {
                    console.log("Autoplay prevented: ", error);
                });
            }

            if (videoElement && playlist.length > 0) {
                playVideo(currentIndex);
                videoElement.addEventListener('ended', function() {
                    currentIndex = (currentIndex + 1) % playlist.length;
                    playVideo(currentIndex);
                });
            }

            // ระบบย่อลอยมุมซ้ายล่างเมื่อเลื่อนพ้นบล็อกวิดีโอหลัก
            if (wrapper && videoElement) {
                const observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        const rect = wrapper.getBoundingClientRect();
                        const passedTop = rect.bottom < 80;
                        if (passedTop && window.scrollY > 150 && !isFloatingClosedByUser) {
                            wrapper.classList.add('floating-mode');
                            if (closeBtn) closeBtn.style.display = 'block';
                        } else if (!passedTop) {
                            wrapper.classList.remove('floating-mode');
                            if (closeBtn) closeBtn.style.display = 'none';
                            isFloatingClosedByUser = false;
                        }
                    });
                }, { threshold: [0, 0.1] });

                observer.observe(wrapper);

                window.addEventListener('scroll', function() {
                    const rect = wrapper.getBoundingClientRect();
                    if (!wrapper.classList.contains('floating-mode') && rect.bottom < 80 && window.scrollY > 150 && !isFloatingClosedByUser) {
                        wrapper.classList.add('floating-mode');
                        if (closeBtn) closeBtn.style.display = 'block';
                    } else if (wrapper.classList.contains('floating-mode') && window.scrollY <= 120) {
                        wrapper.classList.remove('floating-mode');
                        if (closeBtn) closeBtn.style.display = 'none';
                        isFloatingClosedByUser = false;
                    }
                }, { passive: true });
            }

            if (!localStorage.getItem('cookie_accepted')) {
                document.getElementById('cookieConsentBanner').style.display = 'block';
            }
            document.getElementById('acceptCookieBtn').addEventListener('click', function() {
                localStorage.setItem('cookie_accepted', 'true');
                document.getElementById('cookieConsentBanner').style.display = 'none';
            });

            <?php if ($enablePopup === 1 && !empty($popup_banner)): ?>
            if (!sessionStorage.getItem('popup_shown')) {
                var welcomeModal = new bootstrap.Modal(document.getElementById('welcomePopupModal'));
                welcomeModal.show();
                sessionStorage.setItem('popup_shown', 'true');
            }
            <?php endif; ?>

            const currentTheme = localStorage.getItem('theme') || 'light';
            if (currentTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
                document.getElementById('themeIcon').className = 'fas fa-sun';
                document.getElementById('themeText').innerText = 'โหมดสว่าง';
            }
        });

        const themeToggleBtn = document.getElementById('themeToggleBtn');
        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', () => {
                let theme = document.documentElement.getAttribute('data-theme');
                if (theme === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'light');
                    localStorage.setItem('theme', 'light');
                    document.getElementById('themeIcon').className = 'fas fa-moon';
                    document.getElementById('themeText').innerText = 'โหมดมืด';
                } else {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    localStorage.setItem('theme', 'dark');
                    document.getElementById('themeIcon').className = 'fas fa-sun';
                    document.getElementById('themeText').innerText = 'โหมดสว่าง';
                }
            });
        }

        const floatingChatContainer = document.getElementById('floatingChatContainer');
        const floatingMainBtn = document.getElementById('floatingMainBtn');
        const floatingMainIcon = document.getElementById('floatingMainIcon');

        if (floatingMainBtn) {
            floatingMainBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                floatingChatContainer.classList.toggle('active');
                if (floatingChatContainer.classList.contains('active')) {
                    floatingMainIcon.className = 'fas fa-times fa-lg';
                } else {
                    floatingMainIcon.className = 'fas fa-comments fa-lg';
                }
            });
            document.addEventListener('click', (e) => {
                if (floatingChatContainer && !floatingChatContainer.contains(e.target)) {
                    floatingChatContainer.classList.remove('active');
                    if (floatingMainIcon) floatingMainIcon.className = 'fas fa-comments fa-lg';
                }
            });
        }

        const chatToggleBtn = document.getElementById('aiChatToggleBtn');
        const chatBox = document.getElementById('aiChatBox');
        const chatCloseBtn = document.getElementById('aiChatCloseBtn');
        const sendBtn = document.getElementById('aiSendBtn');
        const userInput = document.getElementById('aiUserInput');
        const chatContent = document.getElementById('aiChatContent');

        if (chatToggleBtn) {
            chatToggleBtn.addEventListener('click', () => {
                chatBox.style.display = chatBox.style.display === 'flex' ? 'none' : 'flex';
                floatingChatContainer.classList.remove('active');
                if (floatingMainIcon) floatingMainIcon.className = 'fas fa-comments fa-lg';
            });
        }
        if (chatCloseBtn) {
            chatCloseBtn.addEventListener('click', () => {
                chatBox.style.display = 'none';
            });
        }

        function sendQuestion() {
            const question = userInput.value.trim();
            if (!question) return;
            chatContent.innerHTML += `<div class="align-self-end bg-danger text-white p-2 rounded shadow-sm" style="max-width: 80%;">${escapeHtml(question)}</div>`;
            userInput.value = '';
            chatContent.scrollTop = chatContent.scrollHeight;

            const formData = new FormData();
            formData.append('chat_question', question);

            fetch('index.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                chatContent.innerHTML += `<div class="bg-white p-2 rounded shadow-sm border text-dark" style="max-width: 80%; white-space: pre-line;">${escapeHtml(data.reply)}</div>`;
                chatContent.scrollTop = chatContent.scrollHeight;
            }).catch(() => {
                chatContent.innerHTML += `<div class="bg-danger text-white p-2 rounded shadow-sm" style="max-width: 80%;">เกิดข้อผิดพลาดในการเชื่อมต่อระบบ AI</div>`;
            });
        }
        if (sendBtn) sendBtn.addEventListener('click', sendQuestion);
        if (userInput) userInput.addEventListener('keypress', (e) => { if (e.key === 'Enter') sendQuestion(); });

        function escapeHtml(text) {
            return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
        }
    </script>

    <!-- Modal แสดงรายการภาพโปรโมชั่น -->
    <div class="modal fade" id="promoGalleryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-white border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header bg-primary text-white py-2">
                    <h5 class="modal-title fs-6"><i class="fas fa-images me-2"></i> รายการภาพโปรโมชั่นและสินค้าแนะนำ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 bg-light">
                    <?php if (empty($promo_images)): ?>
                        <div class="text-center text-muted py-4 small">ไม่พบไฟล์ภาพโปรโมชั่น (ชื่อไฟล์ต้องขึ้นต้นด้วย promo ในโฟลเดอร์ที่กำหนด)</div>
                    <?php else: ?>
                        <div class="row g-2">
                            <?php foreach ($promo_images as $img_path): ?>
                                <div class="col-md-4 col-6">
                                    <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100 bg-white">
                                        <img src="<?= htmlspecialchars($img_path) ?>" class="card-img-top promo-thumb" style="height: 140px; object-fit: cover; cursor: pointer;" alt="Promo Image" onclick="openLightbox('<?= htmlspecialchars($img_path) ?>')">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer bg-white py-2 justify-content-end">
                    <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal ย่อยสำหรับแสดงภาพขนาดใหญ่ (Lightbox) -->
    <div class="modal fade" id="imageLightboxModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-transparent border-0 text-center position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 p-2 bg-dark rounded-circle" data-bs-dismiss="modal" aria-label="Close" style="z-index: 1070;"></button>
                <div class="modal-body p-0">
                    <img id="lightboxImage" src="" class="img-fluid rounded-4 shadow-lg" style="max-height: 85vh; object-fit: contain;" alt="Full Size Promo">
                </div>
            </div>
        </div>
    </div>

    <script>
    function openLightbox(imageSrc) {
        const lightboxImg = document.getElementById('lightboxImage');
        if (lightboxImg) {
            lightboxImg.src = imageSrc;
            var lightboxModal = new bootstrap.Modal(document.getElementById('imageLightboxModal'));
            lightboxModal.show();
        }
    }
    </script>
</body>
</html>