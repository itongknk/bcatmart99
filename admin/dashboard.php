<?php
session_start();
if (!empty($_SESSION['admin_logged'])) {
    // โครงสร้างเดิมรองรับ
} elseif (!isset($_SESSION['admin_logged'])) {
    header('Location: login.php');
    exit;
}

$admin_role = $_SESSION['admin_role'] ?? 'inventory';
$admin_username = $_SESSION['admin_username'] ?? 'Admin';

include '../config/db.php';

// ดึงข้อมูลสถิติต่างๆ สำหรับแสดงผลบนการ์ดสรุป
try {
    $ticket_count = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn() ?: 0;
    $pending_ticket = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'รอรับเรื่อง'")->fetchColumn() ?: 0;
    
    $check_product = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='products'")->fetch();
    $product_count = $check_product ? ($pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() ?: 0) : 0;

    $check_pages = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='pages'")->fetch();
    $page_count = $check_pages ? ($pdo->query("SELECT COUNT(*) FROM pages")->fetchColumn() ?: 0) : 0;

    $check_admins = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='admins'")->fetch();
    $admin_count = $check_admins ? ($pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn() ?: 0) : 0;

    // ดึงสถิติตาราง Downloads
    $check_downloads = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='downloads'")->fetch();
    $downloads_count = $check_downloads ? ($pdo->query("SELECT COUNT(*) FROM downloads")->fetchColumn() ?: 0) : 0;
} catch (Exception $e) {
    $ticket_count = $pending_ticket = $product_count = $page_count = $admin_count = $downloads_count = 0;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แดชบอร์ดผู้ดูแลระบบ - Admin Panel</title>
	<link rel="icon" type="image/png" href="../image/cat-favicon.png?v=2">
	<link rel="shortcut icon" type="image/png" href="../image/cat-favicon.png?v=2">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Sarabun', sans-serif; }
        .stat-card { border: none; border-radius: 8px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); transition: transform 0.2s, box-shadow 0.2s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <!-- แถบเมนูด้านบน -->
    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <span class="navbar-brand text-white fw-bold d-flex align-items-center gap-2">
                <i class="fas fa-user-shield"></i> Admin Panel (ผู้ใช้: <?= htmlspecialchars($admin_username) ?> | สิทธิ์: <span class="badge bg-warning text-dark"><?= htmlspecialchars($admin_role) ?></span>)
            </span>
            <div class="d-flex gap-2">
                <a href="../index.php" target="_blank" class="btn btn-light btn-sm fw-bold text-primary"><i class="fas fa-globe me-1"></i> ดูหน้าเว็บ</a>
                <a href="logout.php" class="btn btn-danger btn-sm fw-bold"><i class="fas fa-sign-out-alt me-1"></i> ออกจากระบบ</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5 flex-grow-1">
        <!-- ส่วนต้อนรับและสถิติภาพรวม -->
        <div class="mb-4">
            <h3 class="fw-bold text-dark">ยินดีต้อนรับสู่ระบบจัดการหลังบ้าน</h3>
            <p class="text-muted small">ระบบควบคุมและบริหารจัดการข้อมูลเว็บไซต์ คลังสินค้า และระบบช่วยเหลือ Helpdesk</p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white border-start border-primary border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">Ticket ทั้งหมด</span>
                            <h3 class="fw-bold text-dark mb-0"><?= $ticket_count ?></h3>
                        </div>
                        <div class="text-primary fs-2"><i class="fas fa-ticket-alt"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white border-start border-warning border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">รอดำเนินการ</span>
                            <h3 class="fw-bold text-dark mb-0"><?= $pending_ticket ?></h3>
                        </div>
                        <div class="text-warning fs-2"><i class="fas fa-clock"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white border-start border-success border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">เอกสารดาวน์โหลด</span>
                            <h3 class="fw-bold text-dark mb-0"><?= $downloads_count ?></h3>
                        </div>
                        <div class="text-success fs-2"><i class="fas fa-file-download"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card p-3 bg-white border-start border-dark border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">ผู้ดูแลระบบทั้งหมด</span>
                            <h3 class="fw-bold text-dark mb-0"><?= $admin_count ?></h3>
                        </div>
                        <div class="text-dark fs-2"><i class="fas fa-users-cog"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- เมนูควบคุมระบบ -->
        <h5 class="fw-bold mb-3 text-secondary"><i class="fas fa-th-large me-2"></i> เมนูควบคุมระบบ</h5>
        <div class="row g-4">
            
            <!-- เมนูจัดการ Ticket -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-primary">
                            <i class="fas fa-ticket-alt fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">จัดการ Ticket แจ้งปัญหา</h5>
                        <p class="text-muted small">ตรวจสอบและอัปเดตสถานะการแจ้งซ่อม/ปัญหาของพนักงาน</p>
                        <a href="tickets.php" class="btn btn-primary btn-sm px-4">เข้าสู่เมนูจัดการ Ticket</a>
                    </div>
                </div>
            </div>

            <!-- เมนูจัดการเพจเนื้อหา -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-info">
                            <i class="fas fa-file-alt fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">จัดการเพจเนื้อหา</h5>
                        <p class="text-muted small">เพิ่ม แก้ไข หรือลบบทความ ข่าวสาร และหน้าเพจต่างๆ ในเว็บไซต์</p>
                        <a href="pages.php" class="btn btn-info btn-sm px-4 text-white">จัดการเพจเนื้อหา</a>
                    </div>
                </div>
            </div>

            <!-- เมนูจัดการเมนูเว็บไซต์ -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-success">
                            <i class="fas fa-bars fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">จัดการเมนูเว็บไซต์</h5>
                        <p class="text-muted small">เพิ่ม/แก้ไขเมนูหลัก เมนูลูก (Dropdown) และจัดลำดับการแสดงผลหน้าเว็บ</p>
                        <a href="menus.php" class="btn btn-success btn-sm px-4">จัดการเมนูเว็บไซต์</a>
                    </div>
                </div>
            </div>

            <!-- เมนูจัดการข้อมูล HR & รับสมัครงาน -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-danger">
                            <i class="fas fa-briefcase fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">จัดการข้อมูล HR & รับสมัครงาน</h5>
                        <p class="text-muted small">จัดการตำแหน่งงานว่าง, ผู้สมัคร, ปฏิทินกิจกรรม และภาพกิจกรรมบริษัท</p>
                        <a href="settings.php" class="btn btn-danger btn-sm px-4">เข้าสู่เมนู HR & ตั้งค่า</a>
                    </div>
                </div>
            </div>

            <!-- เมนูจัดการเอกสารดาวน์โหลด (เพิ่มใหม่เพื่อให้คลิกเข้า manage_downloads.php ได้ง่าย) -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-file-download fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">จัดการเอกสารดาวน์โหลด</h5>
                        <p class="text-muted small">อัปโหลด แก้ไข พรีวิว และจัดการคู่มือพนักงานและแบบฟอร์มเอกสาร</p>
                        <a href="manage_downloads.php" class="btn btn-warning btn-sm px-4 text-dark fw-bold">จัดการเอกสารดาวน์โหลด</a>
                    </div>
                </div>
            </div>

            <!-- เมนูจัดการผู้ใช้และสิทธิ์ระบบ -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-dark">
                            <i class="fas fa-users-cog fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">จัดการผู้ใช้และสิทธิ์ระบบ</h5>
                        <p class="text-muted small">เพิ่มบัญชีผู้ดูแลระบบ กำหนดสิทธิ์ Role (HR, Pricing, Inventory ฯลฯ)</p>
                        <a href="users.php" class="btn btn-dark btn-sm px-4">จัดการผู้ใช้ระบบ</a>
                    </div>
                </div>
            </div>

            <!-- เมนูตั้งค่าเว็บไซต์สำหรับ Super Admin หรือ Marketing -->
            <?php if ($admin_role === 'super_admin' || $admin_role === 'marketing'): ?>
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-success">
                            <i class="fas fa-sliders-h fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">ตั้งค่าเว็บไซต์ & Widget</h5>
                        <p class="text-muted small">จัดการสไลด์โชว์, โลโก้, ป้าย Popup Banner และการตั้งค่าระบบหลัก</p>
                        <a href="settings.php" class="btn btn-success btn-sm px-4">ตั้งค่าเว็บไซต์</a>
                    </div>
                </div>
            </div>
		<!-- เมนูจัดการสินค้า -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100 stat-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-danger">
                            <i class="fas fa-users-cog fa-3x"></i>
                        </div>
                        <h5 class="fw-bold text-dark">เมนูจัดการสินค้า</h5>
                        <p class="text-muted small">เพิ่มจัดการสินค้า/ กำหนดหมวดสินค้า</p>
                        <a href="products.php" class="btn btn-danger btn-sm px-4">ระบบจัดการสินค้า</a>
                    </div>
                </div>
            </div>

            <?php endif; ?>

        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-auto small">
        Copyright 2026 Big C Mart Yasothon - Admin Control Panel
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>