<?php
// เชื่อมต่อฐานข้อมูลและตั้งค่าระบบ (ปรับเปลี่ยนชื่อไฟล์เชื่อมต่อตามโปรเจกต์จริงของคุณ เช่น db.php หรือ connect.php)
require_once 'config/db.php'; 

// รับค่า slug จาก URL (เช่น page.php?slug=partners)
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    header("Location: index.php");
    exit;
}

// ดึงข้อมูลหน้าเพจ/เนื้อหาจากฐานข้อมูลตาม Slug
$stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? AND status = 'published' LIMIT 1");
$stmt->execute([$slug]);
$page = $stmt->fetch(PDO::FETCH_ASSOC);

// หากไม่พบข้อมูลหน้าเพจ ให้แสดงหน้าแจ้งเตือนหรือเด้งกลับหน้าแรก
if (!$page) {
    // กรณีเผื่อเก็บในตารางอื่น สามารถปรับ Query เพิ่มเติมตามโครงสร้างจริงได้
    $page = [
        'title' => 'ไม่พบหน้าที่คุณต้องการ',
        'content' => 'ขออภัย ไม่พบข้อมูลที่คุณค้นหาในระบบ',
        'category' => 'general'
    ];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page['title']) ?> - บิ๊กแคท มาร์ท (BigCatMart)</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
	<link rel="stylesheet" href="style.css">
    <style>
        .card-3d {
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05), 0 1px 3px rgba(0, 0, 0, 0.03);
            transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1);
        }
        .card-3d:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(15, 32, 66, 0.1), 0 4px 6px rgba(0, 0, 0, 0.04);
        }
        body {
            background-color: #f8fafc;
            font-family: 'Sarabun', sans-serif;
        }
    </style>
</head>
<body>

    <!-- ส่วนหัว (Navbar หรือ Header กลาง) -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-box-seam text-warning me-2"></i> บิ๊กแคท มาร์ท (BigCatMart)
            </a>
            <div class="ms-auto">
                <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="bi bi-house-door me-1"></i> หน้าแรก
                </a>
            </div>
        </div>
    </nav>

    <!-- Header Banner เฉพาะแต่ละหน้า -->
    <header class="py-5 text-white text-center shadow-sm" style="background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);">
        <div class="container py-4">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold mb-2 shadow-sm text-uppercase">
                <?= htmlspecialchars($page['category'] ?? 'Information') ?>
            </span>
            <h1 class="fw-bold mb-2"><?= htmlspecialchars($page['title']) ?></h1>
            <p class="text-white-50 mb-0">ระบบจัดการข้อมูลและศูนย์บริการข้อมูลอย่างเป็นทางการ</p>
        </div>
    </header>

    <!-- Main Content Body (ดึงดีไซน์ 3D Card มาตรฐานมาแสดงผล) -->
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card card-3d border-0 rounded-4 p-4 p-md-5 bg-white">
                    <!-- เนื้อหาหลักที่ดึงมาจากฐานข้อมูล -->
                    <div class="content-body text-secondary">
                        <?php if (!empty($page['image'])): ?>
                            <div class="text-center mb-4">
                                <img src="<?= htmlspecialchars($page['image']) ?>" alt="<?= htmlspecialchars($page['title']) ?>" class="img-fluid rounded-4 shadow-sm" style="max-height: 400px; object-fit: cover; width: 100%;">
                            </div>
                        <?php endif; ?>

                        <!-- แสดงผลเนื้อหา HTML จากฐานข้อมูล -->
                        <div class="fs-6 lh-lg">
                            <?= $page['content'] ?>
                        </div>
                    </div>

                    <!-- ปุ่มย้อนกลับ -->
                    <div class="mt-5 pt-3 border-top text-start">
                        <a href="index.php" class="btn btn-dark rounded-pill px-4 shadow-sm">
                            <i class="bi bi-arrow-left me-1"></i> กลับสู่หน้าแรก
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-dark text-white-50 py-4 text-center border-top">
        <div class="container small">
            &copy; 2026 บริษัท บิ๊กแคท มาร์ท จำกัด. สงวนลิขสิทธิ์ทุกประการ
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.5org/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>