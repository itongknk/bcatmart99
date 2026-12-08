<?php
session_start();
if (!empty($_SESSION['admin_logged'])) { 
    // โครงสร้างเดิมรองรับ
} elseif (!isset($_SESSION['admin_logged'])) { 
    header('Location: login.php'); 
    exit; 
}

$admin_role = $_SESSION['admin_role'] ?? 'inventory';

$allowed_roles = ['super_admin', 'marketing', 'hr', 'pricing', 'inventory'];
if (!in_array($admin_role, $allowed_roles, true)) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>คุณไม่มีสิทธิ์เข้าถึงหน้าการจัดการนี้<br><a href='dashboard.php' class='btn btn-secondary btn-sm mt-2'>กลับสู่แดชบอร์ด</a></div></div>";
    exit;
}

include '../config/db.php';

$message = '';
$error = '';

// ฟังก์ชันสำหรับย่อและบีบอัดรูปภาพอัตโนมัติ
function compressAndUploadImage($file_input, $target_dir, $max_width = 1200, $quality = 80) {
    if (!isset($file_input) || $file_input['error'] != 0) {
        return '';
    }

    $file_tmp  = $file_input['tmp_name'];
    $file_name = $file_input['name'];
    $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($file_ext, $allowed_exts, true)) {
        return '';
    }

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $new_filename = 'img_' . time() . '_' . rand(1000, 9999) . '.jpg';
    $destination = rtrim($target_dir, '/') . '/' . $new_filename;
    $db_folder_path = str_replace('../', '', $target_dir);

    list($orig_width, $orig_height, $image_type) = getimagesize($file_tmp);

    switch ($image_type) {
        case IMAGETYPE_JPEG:
            $source_image = imagecreatefromjpeg($file_tmp);
            break;
        case IMAGETYPE_PNG:
            $source_image = imagecreatefrompng($file_tmp);
            break;
        case IMAGETYPE_WEBP:
            $source_image = imagecreatefromwebp($file_tmp);
            break;
        default:
            return '';
    }

    if ($orig_width > $max_width) {
        $new_width = $max_width;
        $new_height = floor($orig_height * ($max_width / $orig_width));
    } else {
        $new_width = $orig_width;
        $new_height = $orig_height;
    }

    $virtual_image = imagecreatetruecolor($new_width, $new_height);

    if ($image_type == IMAGETYPE_PNG || $image_type == IMAGETYPE_WEBP) {
        imagecolortransparent($virtual_image, imagecolorallocatealpha($virtual_image, 0, 0, 0, 127));
        imagealphablending($virtual_image, false);
        imagesavealpha($virtual_image, true);
    }

    imagecopyresampled($virtual_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);
    imagejpeg($virtual_image, $destination, $quality);

    imagedestroy($source_image);
    imagedestroy($virtual_image);

    return rtrim($db_folder_path, '/') . '/' . $new_filename;
}

// จัดการการลบ/สลับสถานะต่างๆ (รักษาฟังก์ชันเดิมครบถ้วน)
if (isset($_GET['delete_job'])) {
    $job_id = intval($_GET['delete_job']);
    $stmt = $pdo->prepare("SELECT file_path FROM job_positions WHERE id = ?");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch();
    if ($job && !empty($job['file_path']) && file_exists('../' . $job['file_path'])) {
        @unlink('../' . $job['file_path']);
    }
    $del = $pdo->prepare("DELETE FROM job_positions WHERE id = ?");
    $del->execute([$job_id]);
    header('Location: settings.php?success=deleted_job');
    exit;
}

if (isset($_GET['toggle_job'])) {
    $job_id = intval($_GET['toggle_job']);
    $stmt = $pdo->prepare("SELECT status FROM job_positions WHERE id = ?");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch();
    if ($job) {
        $new_status = ($job['status'] === 'open') ? 'closed' : 'open';
        $up = $pdo->prepare("UPDATE job_positions SET status = ? WHERE id = ?");
        $up->execute([$new_status, $job_id]);
    }
    header('Location: settings.php?success=toggled_job');
    exit;
}

if (isset($_GET['delete_event'])) {
    $event_id = intval($_GET['delete_event']);
    $del = $pdo->prepare("DELETE FROM hr_events WHERE id = ?");
    $del->execute([$event_id]);
    header('Location: settings.php?success=deleted_event');
    exit;
}

if (isset($_GET['delete_album'])) {
    $album_id = intval($_GET['delete_album']);
    $stmt_imgs = $pdo->prepare("SELECT image_path FROM hr_gallery WHERE album_id = ?");
    $stmt_imgs->execute([$album_id]);
    $imgs = $stmt_imgs->fetchAll();
    foreach ($imgs as $img) {
        if (!empty($img['image_path']) && file_exists('../' . $img['image_path'])) {
            @unlink('../' . $img['image_path']);
        }
    }
    $pdo->prepare("DELETE FROM hr_gallery WHERE album_id = ?")->execute([$album_id]);
    $pdo->prepare("DELETE FROM hr_albums WHERE id = ?")->execute([$album_id]);
    header('Location: settings.php?success=deleted_album');
    exit;
}

// Handler: เพิ่มประกาศงาน
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_job'])) {
    $job_title  = trim($_POST['job_title'] ?? '');
    $dept_name  = trim($_POST['job_department'] ?? '');
    $job_desc   = trim($_POST['job_description'] ?? '');
    $file_path  = '';
    
    if (!empty($job_title) && !empty($dept_name)) {
        if (isset($_FILES['job_file']) && $_FILES['job_file']['error'] == 0) {
            $allowed_exts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($_FILES['job_file']['name'], PATHINFO_EXTENSION));
            $file_size = $_FILES['job_file']['size'];
            $max_size = 5 * 1024 * 1024;

            if (!in_array($ext, $allowed_exts, true)) {
                $error = "ไม่อนุญาตให้อัปโหลดไฟล์ประเภทนี้";
            } elseif ($file_size > $max_size) {
                $error = "ไฟล์แนบมีขนาดใหญ่เกินไป (จำกัดไม่เกิน 5MB)";
            } else {
                $filename = 'job_' . time() . '.' . $ext;
                $target_dir = '../uploads/';
                if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
                $target = $target_dir . $filename;
                if (move_uploaded_file($_FILES['job_file']['tmp_name'], $target)) {
                    $file_path = 'uploads/' . $filename;
                }
            }
        }

        if (empty($error)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO job_positions (title, department, description, file_path, status) VALUES (?, ?, ?, ?, 'open')");
                $stmt->execute([$job_title, $dept_name, $job_desc, $file_path]);
                $message = "เพิ่มประกาศรับสมัครงานเรียบร้อยแล้ว!";
            } catch (Exception $e) { $error = "เกิดข้อผิดพลาด: " . $e->getMessage(); }
        }
    } else { $error = "กรุณากรอกชื่อตำแหน่งและแผนกให้ครบถ้วน"; }
}

// Handler: เพิ่มกิจกรรม HR
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_event'])) {
    $event_title = trim($_POST['event_title'] ?? '');
    $event_date  = trim($_POST['event_date'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    
    if (!empty($event_title) && !empty($event_date)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO hr_events (event_title, event_date, location) VALUES (?, ?, ?)");
            $stmt->execute([$event_title, $event_date, $location]);
            $message = "เพิ่มกิจกรรม HR สำเร็จ!";
        } catch (Exception $e) { $error = "เกิดข้อผิดพลาด: " . $e->getMessage(); }
    } else { $error = "กรุณากรอกชื่องานและวันที่จัดกิจกรรมให้ครบถ้วน"; }
}

// Handler: เพิ่มอัลบั้มและแกลเลอรี HR
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_album_gallery'])) {
    $album_title = trim($_POST['album_title'] ?? '');
    if (!empty($album_title) && isset($_FILES['gal_images'])) {
        try {
            $stmt_album = $pdo->prepare("INSERT INTO hr_albums (album_title) VALUES (?)");
            $stmt_album->execute([$album_title]);
            $album_id = $pdo->lastInsertId();

            $file_count = count($_FILES['gal_images']['name']);
            $success_count = 0;
            
            for ($i = 0; $i < $file_count; $i++) {
                if ($_FILES['gal_images']['error'][$i] == 0) {
                    $single_file = [
                        'name'     => $_FILES['gal_images']['name'][$i],
                        'type'     => $_FILES['gal_images']['type'][$i],
                        'tmp_name' => $_FILES['gal_images']['tmp_name'][$i],
                        'error'    => $_FILES['gal_images']['error'][$i],
                        'size'     => $_FILES['gal_images']['size'][$i]
                    ];
                    $image_path = compressAndUploadImage($single_file, '../uploads/hr_gallery/', 1200, 80);
                    if (!empty($image_path)) {
                        $stmt_img = $pdo->prepare("INSERT INTO hr_gallery (album_id, image_path) VALUES (?, ?)");
                        $stmt_img->execute([$album_id, $image_path]);
                        $success_count++;
                    }
                }
            }
            if ($success_count > 0) {
                $message = "สร้างอัลบั้ม '{$album_title}' พร้อมอัปโหลดรูปภาพสำเร็จ {$success_count} รูป!";
            } else {
                $pdo->prepare("DELETE FROM hr_albums WHERE id = ?")->execute([$album_id]);
                $error = "ไม่สามารถอัปโหลดรูปภาพในอัลบั้มได้";
            }
        } catch (Exception $e) { $error = "เกิดข้อผิดพลาด: " . $e->getMessage(); }
    } else { $error = "กรุณากรอกชื่ออัลบั้มและเลือกรูปภาพอย่างน้อย 1 รูป"; }
}

if (isset($_GET['delete_slide']) && ($admin_role === 'super_admin' || $admin_role === 'marketing')) {
    $slide_id = intval($_GET['delete_slide']);
    $stmt = $pdo->prepare("SELECT image_path FROM slider_images WHERE id = ?");
    $stmt->execute([$slide_id]);
    $slide = $stmt->fetch();
    if ($slide) {
        if (file_exists('../' . $slide['image_path'])) { @unlink('../' . $slide['image_path']); }
        $del = $pdo->prepare("DELETE FROM slider_images WHERE id = ?");
        $del->execute([$slide_id]);
    }
    header('Location: settings.php?success=deleted_slide');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_popup_banner']) && ($admin_role === 'super_admin' || $admin_role === 'marketing')) {
    $target_url = trim($_POST['target_url'] ?? '');
    if (isset($_FILES['popup_image']) && $_FILES['popup_image']['error'] == 0) {
        $popup_path = compressAndUploadImage($_FILES['popup_image'], '../uploads/', 1200, 80);
        if (!empty($popup_path)) {
            try {
                $pdo->exec("UPDATE popup_banners SET status = 'inactive'");
                $stmt = $pdo->prepare("INSERT INTO popup_banners (image_path, target_url, status) VALUES (?, ?, 'active')");
                $stmt->execute([$popup_path, $target_url]);
                $message = "อัปโหลดและเปิดใช้งาน Popup Banner เรียบร้อยแล้ว!";
            } catch (Exception $e) { $error = "เกิดข้อผิดพลาดฐานข้อมูล: " . $e->getMessage(); }
        } else { $error = "ไม่สามารถบีบอัดไฟล์รูปภาพ Popup ได้"; }
    } else { $error = "กรุณาเลือกรูปภาพสำหรับทำ Popup Banner"; }
}

if (isset($_GET['delete_popup']) && ($admin_role === 'super_admin' || $admin_role === 'marketing')) {
    $pop_id = intval($_GET['delete_popup']);
    $stmt = $pdo->prepare("SELECT image_path FROM popup_banners WHERE id = ?");
    $stmt->execute([$pop_id]);
    $pop = $stmt->fetch();
    if ($pop) {
        if (file_exists('../' . $pop['image_path'])) { @unlink('../' . $pop['image_path']); }
        $del = $pdo->prepare("DELETE FROM popup_banners WHERE id = ?");
        $del->execute([$pop_id]);
    }
    header('Location: settings.php?success=deleted_popup');
    exit;
}

// ดึงข้อมูลปัจจุบันมาก่อนเพื่อทำ Secret Preservation
$current_settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch() ?: [];

// บันทึกการตั้งค่าเว็บไซต์ (Centralized Settings) พร้อมระบบ Secret Preservation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings']) && ($admin_role === 'super_admin' || $admin_role === 'marketing')) {
    $site_name = trim($_POST['site_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $line_id = trim($_POST['line_id'] ?? '');
    $footer_text = trim($_POST['footer_text'] ?? '');
    $notice_title = trim($_POST['notice_title'] ?? '');
    $notice_content = trim($_POST['notice_content'] ?? '');
    $notice_url = trim($_POST['notice_url'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $map_embed = trim($_POST['map_embed'] ?? '');
    $facebook_page_url = trim($_POST['facebook_page_url'] ?? '');
    $youtube_embed_url = trim($_POST['youtube_embed_url'] ?? '');
    $tiktok_url = trim($_POST['tiktok_url'] ?? '');
    $footer_recent_limit = intval($_POST['footer_recent_limit'] ?? 6);

    // Secret Preservation: ถ้าผู้ดูแลไม่กรอกค่าใหม่ ให้รักษาค่าเดิมไว้ ไม่ให้ถูกทับด้วยค่าว่าง
    $gemini_api_key    = !empty($_POST['gemini_api_key']) ? trim($_POST['gemini_api_key']) : ($current_settings['gemini_api_key'] ?? '');
    $line_notify_token = !empty($_POST['line_notify_token']) ? trim($_POST['line_notify_token']) : ($current_settings['line_notify_token'] ?? '');
    $smtp_pass         = !empty($_POST['smtp_pass']) ? trim($_POST['smtp_pass']) : ($current_settings['smtp_pass'] ?? '');

    $enable_line_notify = isset($_POST['enable_line_notify']) ? 1 : 0;
    $smtp_host   = trim($_POST['smtp_host'] ?? 'smtp.gmail.com');
    $smtp_port   = intval($_POST['smtp_port'] ?? 587);
    $smtp_user   = trim($_POST['smtp_user'] ?? '');
    $enable_smtp = isset($_POST['enable_smtp']) ? 1 : 0;

    $enable_ticker = isset($_POST['enable_ticker']) ? 1 : 0;
    $enable_floating_chat = isset($_POST['enable_floating_chat']) ? 1 : 0;
    $enable_slider = isset($_POST['enable_slider']) ? 1 : 0;
    $enable_facebook = isset($_POST['enable_facebook']) ? 1 : 0;
    $enable_youtube = isset($_POST['enable_youtube']) ? 1 : 0;
    $enable_articles = isset($_POST['enable_articles']) ? 1 : 0;
    $enable_tiktok = isset($_POST['enable_tiktok']) ? 1 : 0;
    $enable_popup = isset($_POST['enable_popup']) ? 1 : 0;

    $logo = $current_settings['logo'] ?? '';
    $favicon = $current_settings['favicon'] ?? '';

    if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] == 0) {
        $logo_compressed = compressAndUploadImage($_FILES['logo_file'], '../uploads/', 400, 90);
        if(!empty($logo_compressed)) { $logo = $logo_compressed; }
    }

    if (isset($_FILES['favicon_file']) && $_FILES['favicon_file']['error'] == 0) {
        $fav_compressed = compressAndUploadImage($_FILES['favicon_file'], '../uploads/', 150, 90);
        if(!empty($fav_compressed)) { $favicon = $fav_compressed; }
    }

    if (isset($_FILES['slider_files'])) {
        $file_count = count($_FILES['slider_files']['name']);
        for ($i = 0; $i < $file_count; $i++) {
            if ($_FILES['slider_files']['error'][$i] == 0) {
                $single_file = [
                    'name' => $_FILES['slider_files']['name'][$i],
                    'type' => $_FILES['slider_files']['type'][$i],
                    'tmp_name' => $_FILES['slider_files']['tmp_name'][$i],
                    'error' => $_FILES['slider_files']['error'][$i],
                    'size' => $_FILES['slider_files']['size'][$i]
                ];
                $img_path = compressAndUploadImage($single_file, '../uploads/', 1200, 80);
                if (!empty($img_path)) {
                    $ins = $pdo->prepare("INSERT INTO slider_images (image_path) VALUES (?)");
                    $ins->execute([$img_path]);
                }
            }
        }
    }

    try {
        $settings_id = $current_settings['id'] ?? 1;
        $stmt = $pdo->prepare("UPDATE settings SET site_name = ?, phone = ?, line_id = ?, footer_text = ?, notice_title = ?, notice_content = ?, notice_url = ?, enable_ticker = ?, enable_floating_chat = ?, enable_slider = ?, enable_facebook = ?, facebook_page_url = ?, enable_youtube = ?, youtube_embed_url = ?, enable_articles = ?, enable_tiktok = ?, tiktok_url = ?, logo = ?, favicon = ?, address = ?, map_embed = ?, footer_recent_limit = ?, gemini_api_key = ?, line_notify_token = ?, enable_line_notify = ?, enable_popup = ?, smtp_host = ?, smtp_port = ?, smtp_user = ?, smtp_pass = ?, enable_smtp = ? WHERE id = ?");
        $stmt->execute([
            $site_name, $phone, $line_id, $footer_text, 
            $notice_title, $notice_content, $notice_url,
            $enable_ticker, $enable_floating_chat, $enable_slider,
            $enable_facebook, $facebook_page_url, 
            $enable_youtube, $youtube_embed_url, $enable_articles, 
            $enable_tiktok, $tiktok_url,
            $logo, $favicon, $address, $map_embed, $footer_recent_limit,
            $gemini_api_key, $line_notify_token, $enable_line_notify, $enable_popup,
            $smtp_host, $smtp_port, $smtp_user, $smtp_pass, $enable_smtp,
            $settings_id
        ]);
        $message = "บันทึกการตั้งค่าระบบเรียบร้อยแล้ว!";
        // อัปเดตข้อมูลปัจจุบันใหม่หลังบันทึก
        $current_settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch() ?: [];
    } catch (Exception $e) { $error = "เกิดข้อผิดพลาด: " . $e->getMessage(); }
}

$settings      = $current_settings;
$sliders       = $pdo->query("SELECT * FROM slider_images ORDER BY id DESC")->fetchAll() ?: [];
$popup_banners = $pdo->query("SELECT * FROM popup_banners ORDER BY id DESC")->fetchAll() ?: [];
$hr_events     = $pdo->query("SELECT * FROM hr_events ORDER BY event_date ASC")->fetchAll() ?: [];
$hr_albums     = $pdo->query("SELECT * FROM hr_albums ORDER BY id DESC")->fetchAll() ?: [];
$hr_gallery    = $pdo->query("SELECT g.*, a.album_title FROM hr_gallery g LEFT JOIN hr_albums a ON g.album_id = a.id ORDER BY g.id DESC")->fetchAll() ?: [];
$jobs          = $pdo->query("SELECT * FROM job_positions ORDER BY id DESC")->fetchAll() ?: [];
$applicants    = $pdo->query("SELECT a.*, j.title as job_title FROM job_applications a LEFT JOIN job_positions j ON a.job_id = j.id ORDER BY a.id DESC LIMIT 10")->fetchAll() ?: [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบจัดการ HR และตั้งค่าเว็บไซต์ - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .settings-card { border: none; border-radius: 12px; box-shadow: 0 0.15rem 1.25rem rgba(58, 59, 69, 0.05); margin-bottom: 24px; }
        .nav-pills .nav-link { color: #495057; font-weight: 600; border-radius: 8px; padding: 10px 16px; transition: all 0.2s; }
        .nav-pills .nav-link.active { background-color: #0d6efd; color: #fff; box-shadow: 0 4px 12px rgba(13, 110, 253, 0.25); }
        .nav-pills .nav-link:hover:not(.active) { background-color: #e9ecef; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none"><i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด</a>
            <span class="text-white fw-bold">
                <?= $admin_role === 'hr' ? 'ระบบจัดการข้อมูล HR (ฝ่ายทรัพยากรบุคคล)' : 'ระบบจัดการหลังบ้าน & ตั้งค่าเว็บไซต์' ?>
            </span>
        </div>
    </nav>

    <div class="container mb-5" style="max-width: 1100px;">
        <?php if (!empty($message)): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

        <?php if ($admin_role === 'super_admin' || $admin_role === 'marketing'): ?>
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-lg-3 mb-4">
                    <div class="card settings-card p-3 bg-white sticky-top" style="top: 20px;">
                        <h6 class="fw-bold text-muted text-uppercase small mb-3 px-2">หมวดหมู่การตั้งค่า</h6>
                        <div class="nav flex-column nav-pills gap-1" id="settingsTab" role="tablist" aria-orientation="vertical">
                            <button class="nav-link active text-start" id="tab-brand-link" data-bs-toggle="pill" data-bs-target="#tab-brand" type="button" role="tab"><i class="fas fa-globe me-2"></i> Website & Brand</button>
                            <button class="nav-link text-start" id="tab-promo-link" data-bs-toggle="pill" data-bs-target="#tab-promo" type="button" role="tab"><i class="fas fa-bullhorn me-2"></i> Announcement & Promo</button>
                            <button class="nav-link text-start" id="tab-homepage-link" data-bs-toggle="pill" data-bs-target="#tab-homepage" type="button" role="tab"><i class="fas fa-desktop me-2"></i> Homepage Sections</button>
                            <button class="nav-link text-start" id="tab-social-link" data-bs-toggle="pill" data-bs-target="#tab-social" type="button" role="tab"><i class="fas fa-share-alt me-2"></i> Social & Contact</button>
                            <button class="nav-link text-start" id="tab-footer-link" data-bs-toggle="pill" data-bs-target="#tab-footer" type="button" role="tab"><i class="fas fa-shoe-prints me-2"></i> Footer</button>
                            <button class="nav-link text-start" id="tab-system-link" data-bs-toggle="pill" data-bs-target="#tab-system" type="button" role="tab"><i class="fas fa-cogs me-2"></i> System & Integration</button>
                        </div>
                        <hr class="my-3">
                        <div class="d-grid">
                            <button type="submit" name="save_settings" class="btn btn-primary fw-bold"><i class="fas fa-save me-2"></i> บันทึกการตั้งค่าทั้งหมด</button>
                        </div>
                    </div>
                </div>

                <div class="col-lg-9">
                    <div class="tab-content" id="settingsTabContent">
                        
                        <!-- หมวดที่ 1: Website & Brand -->
                        <div class="tab-pane fade show active" id="tab-brand" role="tabpanel">
                            <div class="card settings-card p-4 bg-white">
                                <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-globe me-2"></i> 1. Website & Brand (เว็บไซต์และแบรนด์)</h5>
                                <hr class="mb-4">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">โลโก้เว็บไซต์ (Logo)</label>
                                        <input type="file" name="logo_file" class="form-control mb-2" accept="image/*">
                                        <?php if(!empty($settings['logo'])): ?>
                                            <div class="p-2 bg-light border rounded text-center">
                                                <img src="../<?= htmlspecialchars($settings['logo']) ?>" height="50" class="object-fit-contain">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">ไอคอนเว็บ (Favicon)</label>
                                        <input type="file" name="favicon_file" class="form-control mb-2" accept="image/*">
                                        <?php if(!empty($settings['favicon'])): ?>
                                            <div class="p-2 bg-light border rounded text-center">
                                                <img src="../<?= htmlspecialchars($settings['favicon']) ?>" height="30" class="object-fit-contain">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">ชื่อเว็บไซต์ (Site Name)</label>
                                    <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 2: Announcement & Promotion -->
                        <div class="tab-pane fade" id="tab-promo" role="tabpanel">
                            <div class="card settings-card p-4 bg-white">
                                <h5 class="fw-bold mb-3 text-warning"><i class="fas fa-bullhorn me-2"></i> 2. Announcement & Promotion (ประกาศและโปรโมชัน)</h5>
                                <hr class="mb-4">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="enable_ticker" value="1" id="tickerSwitch" <?= (($settings['enable_ticker'] ?? 1) == 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="tickerSwitch">เปิดใช้งานแถบประกาศวิ่ง (Promo Ticker)</label>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">หัวข้อแถบประกาศ</label>
                                    <input type="text" name="notice_title" class="form-control" value="<?= htmlspecialchars($settings['notice_title'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">รายละเอียดประกาศ</label>
                                    <textarea name="notice_content" class="form-control" rows="2"><?= htmlspecialchars($settings['notice_content'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">URL อ่านเพิ่มเติม (Notice URL)</label>
                                    <input type="text" name="notice_url" class="form-control" value="<?= htmlspecialchars($settings['notice_url'] ?? '') ?>">
                                </div>

                                <hr class="my-4">
                                <h6 class="fw-bold text-danger mb-3"><i class="fas fa-image me-2"></i> จัดการ Popup Banner แรกเข้า</h6>
                                <div class="p-3 bg-light rounded border mb-3">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="enable_popup" value="1" id="popupSwitch" <?= (($settings['enable_popup'] ?? 1) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-bold text-danger" for="popupSwitch">เปิดใช้งานป้ายโฆษณาแรกเข้า (Popup Banner)</label>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">อัปโหลดรูปภาพ Popup ใหม่</label>
                                            <input type="file" name="popup_image" class="form-control form-control-sm" accept="image/*">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold">ลิงก์ปลายทางเมื่อคลิก (Target URL)</label>
                                            <input type="text" name="target_url" class="form-control form-control-sm" placeholder="https://...">
                                        </div>
                                        <div class="col-12 mt-2">
                                            <button type="submit" name="add_popup_banner" class="btn btn-danger btn-sm px-4"><i class="fas fa-upload me-1"></i> อัปโหลดและเปิดใช้งาน Popup</button>
                                        </div>
                                    </div>
                                </div>
                                <!-- แสดง Popup Banner ปัจจุบัน -->
                                <div class="row g-2">
                                    <?php foreach ($popup_banners as $pop): ?>
                                        <div class="col-md-4 text-center">
                                            <div class="border rounded bg-light p-2">
                                                <img src="../<?= htmlspecialchars($pop['image_path']) ?>" class="img-fluid rounded mb-2" style="height: 100px; object-fit: cover;">
                                                <span class="badge <?= $pop['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?> d-block mb-1"><?= $pop['status'] ?></span>
                                                <a href="settings.php?delete_popup=<?= $pop['id'] ?>" class="btn btn-outline-danger btn-sm w-100 py-0" onclick="return confirm('ยืนยันลบ Popup นี้?')"><i class="fas fa-trash"></i> ลบ</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 3: Homepage Sections -->
                        <div class="tab-pane fade" id="tab-homepage" role="tabpanel">
                            <div class="card settings-card p-4 bg-white">
                                <h5 class="fw-bold mb-3 text-success"><i class="fas fa-desktop me-2"></i> 3. Homepage Sections (การแสดงผลหน้าแรก)</h5>
                                <hr class="mb-4">
                                <div class="p-3 bg-light rounded mb-4 border">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="enable_slider" value="1" id="sliderSwitch" <?= (($settings['enable_slider'] ?? 1) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="sliderSwitch">เปิดใช้งานสไลด์โชว์โบรชัวร์หน้าแรก</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="enable_articles" value="1" id="articlesSwitch" <?= (($settings['enable_articles'] ?? 1) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="articlesSwitch">เปิดใช้งานบล็อกบทความ 4 เสาหลัก</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="enable_youtube" value="1" id="youtubeSwitch" <?= (($settings['enable_youtube'] ?? 1) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="youtubeSwitch">เปิดใช้งานบล็อกวิดีโอ YouTube</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="enable_facebook" value="1" id="facebookSwitch" <?= (($settings['enable_facebook'] ?? 0) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="facebookSwitch">เปิดใช้งานบล็อก Facebook Page Plugin</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="enable_tiktok" value="1" id="tiktokSwitch" <?= (($settings['enable_tiktok'] ?? 0) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="tiktokSwitch">เปิดใช้งานบล็อกช่อง TikTok องค์กร</label>
                                    </div>
                                </div>

                                <h6 class="fw-bold mb-2">จัดการรูปภาพสไลด์โชว์หน้าแรก (Hero Slider)</h6>
                                <div class="mb-3">
                                    <input type="file" name="slider_files[]" class="form-control" accept="image/*" multiple>
                                </div>
                                <div class="row g-2 p-2 bg-light border rounded mb-4">
                                    <?php if (empty($sliders)): ?>
                                        <div class="text-center text-muted py-2 small">ยังไม่มีรูปภาพสไลด์ในระบบ</div>
                                    <?php else: ?>
                                        <?php foreach ($sliders as $slide): ?>
                                            <div class="col-md-3 position-relative text-center">
                                                <div class="border rounded bg-white p-1 shadow-sm">
                                                    <img src="../<?= htmlspecialchars($slide['image_path']) ?>" class="img-fluid rounded" style="height: 80px; object-fit: cover; width: 100%;">
                                                    <a href="settings.php?delete_slide=<?= $slide['id'] ?>" class="btn btn-danger btn-sm w-100 mt-1 py-0" style="font-size:0.75rem;" onclick="return confirm('ยืนยันลบรูปภาพนี้?')"><i class="fas fa-trash me-1"></i> ลบ</a>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 4: Social Media & Contact -->
                        <div class="tab-pane fade" id="tab-social" role="tabpanel">
                            <div class="card settings-card p-4 bg-white">
                                <h5 class="fw-bold mb-3 text-info"><i class="fas fa-share-alt me-2"></i> 4. Social Media & Contact (โซเชียลมีเดียและช่องทางติดต่อ)</h5>
                                <hr class="mb-4">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">เบอร์โทรศัพท์กลาง</label>
                                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">LINE ID</label>
                                        <input type="text" name="line_id" class="form-control" value="<?= htmlspecialchars($settings['line_id'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">ลิงก์ Facebook Fanpage URL</label>
                                    <input type="text" name="facebook_page_url" class="form-control" value="<?= htmlspecialchars($settings['facebook_page_url'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">YouTube Embed Code (Iframe)</label>
                                    <textarea name="youtube_embed_url" class="form-control" rows="2"><?= htmlspecialchars($settings['youtube_embed_url'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">ลิงก์ช่อง TikTok</label>
                                    <input type="text" name="tiktok_url" class="form-control" value="<?= htmlspecialchars($settings['tiktok_url'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 5: Footer -->
                        <div class="tab-pane fade" id="tab-footer" role="tabpanel">
                            <div class="card settings-card p-4 bg-white">
                                <h5 class="fw-bold mb-3 text-secondary"><i class="fas fa-shoe-prints me-2"></i> 5. Footer (ข้อมูลส่วนท้ายเว็บไซต์)</h5>
                                <hr class="mb-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">ที่อยู่สำนักงาน</label>
                                    <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Google Maps Embed (Iframe)</label>
                                    <textarea name="map_embed" class="form-control" rows="3"><?= htmlspecialchars($settings['map_embed'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">ข้อความลิขสิทธิ์ (Footer Copyright)</label>
                                    <input type="text" name="footer_text" class="form-control" value="<?= htmlspecialchars($settings['footer_text'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">จำนวนหน้าเพจอัปเดตล่าสุดที่แสดงใน Footer</label>
                                    <input type="number" name="footer_recent_limit" class="form-control" min="1" max="20" value="<?= htmlspecialchars($settings['footer_recent_limit'] ?? '6') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 6: System & Integration -->
                        <div class="tab-pane fade" id="tab-system" role="tabpanel">
                            <div class="card settings-card p-4 bg-white">
                                <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-cogs me-2"></i> 6. System & Integration (ระบบและส่วนเชื่อมต่อ)</h5>
                                <hr class="mb-4">
                                <div class="form-check form-switch mb-4">
                                    <input class="form-check-input" type="checkbox" name="enable_floating_chat" value="1" id="chatSwitch" <?= (($settings['enable_floating_chat'] ?? 1) == 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="chatSwitch">เปิดใช้งานปุ่มลอยติดต่อด่วน & AI Chatbot</label>
                                </div>

                                <h6 class="fw-bold text-danger mb-2"><i class="fas fa-envelope-open-text me-2"></i> ตั้งค่าระบบส่งอีเมล SMTP</h6>
                                <div class="mb-4 p-3 bg-light rounded border">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="enable_smtp" value="1" id="smtpSwitch" <?= (($settings['enable_smtp'] ?? 1) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-bold text-dark" for="smtpSwitch">เปิดใช้งานระบบส่งอีเมลแจ้งเตือนอัตโนมัติ (SMTP)</label>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-8 mb-2">
                                            <label class="form-label small fw-bold">SMTP Host</label>
                                            <input type="text" name="smtp_host" class="form-control form-control-sm" value="<?= htmlspecialchars($settings['smtp_host'] ?? 'smtp.gmail.com') ?>">
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <label class="form-label small fw-bold">SMTP Port</label>
                                            <input type="number" name="smtp_port" class="form-control form-control-sm" value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label small fw-bold">อีเมลผู้ส่งหลัก (Gmail Username)</label>
                                            <input type="email" name="smtp_user" class="form-control form-control-sm" value="<?= htmlspecialchars($settings['smtp_user'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label small fw-bold">Google App Password (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)</label>
                                            <input type="password" name="smtp_pass" class="form-control form-control-sm" placeholder="••••••••••••••••">
                                        </div>
                                    </div>
                                </div>

                                <h6 class="fw-bold text-primary mb-2"><i class="fas fa-robot me-2"></i> Google Gemini API Key</h6>
                                <div class="mb-4 p-3 bg-light rounded border">
                                    <input type="password" name="gemini_api_key" class="form-control" placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยนค่าเดิม">
                                </div>

                                <h6 class="fw-bold text-success mb-2"><i class="fab fa-line me-2"></i> LINE Notify Integration</h6>
                                <div class="mb-3 p-3 bg-light rounded border">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="enable_line_notify" value="1" id="lineNotifySwitch" <?= (($settings['enable_line_notify'] ?? 0) == 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-bold text-dark" for="lineNotifySwitch">เปิดใช้งานการแจ้งเตือนผ่าน LINE Notify</label>
                                    </div>
                                    <input type="password" name="line_notify_token" class="form-control" placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยนค่าเดิม">
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </form>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- ส่วนที่เติมเต็ม: ระบบจัดการ HR & Job Openings -->
        <!-- ========================================== -->
        
        <!-- 1. Job Openings (ประกาศรับสมัครงาน) -->
        <div class="card settings-card p-4 bg-white mt-4">
            <h5 class="fw-bold mb-3 text-danger"><i class="fas fa-briefcase me-2"></i> 1. จัดการประกาศรับสมัครงาน (Job Openings)</h5>
            <form method="POST" enctype="multipart/form-data" class="row g-2 mb-3 p-3 bg-light rounded border">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">ชื่อตำแหน่งงาน</label>
                    <input type="text" name="job_title" class="form-control form-control-sm" required placeholder="เช่น พนักงานขาย, เจ้าหน้าที่ IT">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">แผนก / ฝ่าย</label>
                    <input type="text" name="job_department" class="form-control form-control-sm" required placeholder="เช่น ฝ่ายการตลาด">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" name="add_job" class="btn btn-danger btn-sm w-100"><i class="fas fa-plus me-1"></i> ประกาศตำแหน่งงาน</button>
                </div>
                <div class="col-md-8 mt-2">
                    <input type="text" name="job_description" class="form-control form-control-sm" placeholder="รายละเอียดคุณสมบัติผู้สมัครเบื้องต้น...">
                </div>
                <div class="col-md-4 mt-2">
                    <input type="file" name="job_file" class="form-control form-control-sm" accept=".pdf,image/*">
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>ตำแหน่ง</th>
                            <th>แผนก</th>
                            <th>ไฟล์แนบ</th>
                            <th>สถานะ</th>
                            <th class="text-center" style="width: 140px;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($jobs)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">ยังไม่มีตำแหน่งงานที่เปิดรับสมัคร</td></tr>
                        <?php else: ?>
                            <?php foreach ($jobs as $j): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($j['title']) ?></strong></td>
                                    <td><?= htmlspecialchars($j['department']) ?></td>
                                    <td>
                                        <?php if(!empty($j['file_path'])): ?>
                                            <a href="../<?= htmlspecialchars($j['file_path']) ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.75rem;"><i class="fas fa-file-alt me-1"></i> ดูไฟล์</a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $j['status'] === 'open' ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $j['status'] === 'open' ? 'เปิดรับสมัคร' : 'ปิดรับแล้ว' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="settings.php?toggle_job=<?= $j['id'] ?>" class="btn btn-warning btn-sm py-0 px-2" title="สลับสถานะ"><i class="fas fa-sync-alt"></i></a>
                                        <a href="settings.php?delete_job=<?= $j['id'] ?>" class="btn btn-danger btn-sm py-0 px-2" onclick="return confirm('ยืนยันลบประกาศตำแหน่งนี้?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. HR Events (กิจกรรมบริษัท / HR) -->
        <div class="card settings-card p-4 bg-white mt-4">
            <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-calendar-alt me-2"></i> 2. จัดการกิจกรรมและปฏิทิน HR (HR Events)</h5>
            <form method="POST" class="row g-2 mb-3 p-3 bg-light rounded border">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">ชื่องานกิจกรรม</label>
                    <input type="text" name="event_title" class="form-control form-control-sm" required placeholder="เช่น งานเลี้ยงปีใหม่, อบรมภายใน">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">วันที่จัดกิจกรรม</label>
                    <input type="date" name="event_date" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">สถานที่</label>
                    <input type="text" name="location" class="form-control form-control-sm" placeholder="สถานที่จัดงาน">
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" name="add_event" class="btn btn-primary btn-sm px-4"><i class="fas fa-plus me-1"></i> บันทึกกิจกรรม HR</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>ชื่องานกิจกรรม</th>
                            <th>วันที่</th>
                            <th>สถานที่</th>
                            <th class="text-center" style="width: 100px;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($hr_events)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">ยังไม่มีกิจกรรมในระบบ</td></tr>
                        <?php else: ?>
                            <?php foreach ($hr_events as $ev): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($ev['event_title']) ?></strong></td>
                                    <td><?= htmlspecialchars($ev['event_date']) ?></td>
                                    <td><?= htmlspecialchars($ev['location'] ?? '-') ?></td>
                                    <td class="text-center">
                                        <a href="settings.php?delete_event=<?= $ev['id'] ?>" class="btn btn-danger btn-sm py-0 px-2" onclick="return confirm('ยืนยันลบกิจกรรมนี้?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3 & 4. HR Albums & Gallery (อัลบั้มรูปภาพกิจกรรม) -->
        <div class="card settings-card p-4 bg-white mt-4">
            <h5 class="fw-bold mb-3 text-success"><i class="fas fa-images me-2"></i> 3 & 4. จัดการอัลบั้มภาพกิจกรรม (HR Albums & Gallery)</h5>
            <form method="POST" enctype="multipart/form-data" class="row g-2 mb-3 p-3 bg-light rounded border">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">ชื่ออัลบั้มภาพ</label>
                    <input type="text" name="album_title" class="form-control form-control-sm" required placeholder="เช่น กิจกรรมท่องเที่ยวประจำปี">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">เลือกรูปภาพ (อัปโหลดได้หลายรูป)</label>
                    <input type="file" name="gal_images[]" class="form-control form-control-sm" accept="image/*" multiple required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" name="add_album_gallery" class="btn btn-success btn-sm w-100"><i class="fas fa-upload me-1"></i> สร้างอัลบั้มและอัปโหลด</button>
                </div>
            </form>

            <div class="row g-3">
                <?php if (empty($hr_albums)): ?>
                    <div class="col-12 text-center text-muted py-3">ยังไม่มีอัลบั้มภาพในระบบ</div>
                <?php else: ?>
                    <?php foreach ($hr_albums as $alb): ?>
                        <div class="col-md-6">
                            <div class="border rounded p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-dark mb-0"><i class="fas fa-folder-open text-warning me-1"></i> <?= htmlspecialchars($alb['album_title']) ?></h6>
                                    <a href="settings.php?delete_album=<?= $alb['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 0.75rem;" onclick="return confirm('ยืนยันลบอัลบั้มนี้พร้อมรูปภาพทั้งหมด?')"><i class="fas fa-trash me-1"></i> ลบอัลบั้ม</a>
                                </div>
                                <div class="row g-2">
                                    <?php 
                                    $stmt_gal = $pdo->prepare("SELECT * FROM hr_gallery WHERE album_id = ?");
                                    $stmt_gal->execute([$alb['id']]);
                                    $album_images = $stmt_gal->fetchAll() ?: [];
                                    ?>
                                    <?php if (empty($album_images)): ?>
                                        <div class="col-12 text-muted small text-center py-2">ไม่มีรูปภาพในอัลบั้มนี้</div>
                                    <?php else: ?>
                                        <?php foreach ($album_images as $img): ?>
                                            <div class="col-3">
                                                <img src="../<?= htmlspecialchars($img['image_path']) ?>" class="img-fluid rounded border shadow-sm" style="height: 60px; object-fit: cover; width: 100%;">
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- 5. Job Applications (รายการผู้สมัครงานล่าสุด) -->
        <div class="card settings-card p-4 bg-white mt-4">
            <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-users me-2"></i> 5. รายการผู้สมัครงานล่าสุด (Job Applications)</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>วันที่สมัคร</th>
                            <th>ผู้สมัคร</th>
                            <th>ตำแหน่งที่สมัคร</th>
                            <th>เบอร์โทร / อีเมล</th>
                            <th>เรซูเม่ / ไฟล์แนบ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($applicants)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">ยังไม่มีประวัติผู้สมัครงานในระบบ</td></tr>
                        <?php else: ?>
                            <?php foreach ($applicants as $app): ?>
                                <tr>
                                    <td><?= htmlspecialchars($app['applied_at'] ?? '-') ?></td>
                                    <td><strong><?= htmlspecialchars($app['applicant_name']) ?></strong></td>
                                    <td><span class="badge bg-primary"><?= htmlspecialchars($app['job_title'] ?? 'ไม่ระบุตำแหน่ง') ?></span></td>
                                    <td><?= htmlspecialchars($app['phone']) ?><br><small class="text-muted"><?= htmlspecialchars($app['email'] ?? '-') ?></small></td>
                                    <td>
                                        <?php if(!empty($app['resume_path'])): ?>
                                            <a href="../<?= htmlspecialchars($app['resume_path']) ?>" target="_blank" class="btn btn-outline-success btn-sm py-0 px-2" style="font-size: 0.75rem;"><i class="fas fa-file-download me-1"></i> ดาวน์โหลดเรซูเม่</a>
                                        <?php else: ?>
                                            <span class="text-muted">ไม่มีไฟล์</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>