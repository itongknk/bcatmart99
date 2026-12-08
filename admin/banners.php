<?php
session_start();
if (!isset($_SESSION['admin_logged'])) { header('Location: login.php'); exit; }
include '../config/db.php';

// สร้างโฟลเดอร์ uploads ถ้ายังไม่มี
if (!is_dir('../uploads')) {
    mkdir('../uploads', 0777, true);
}

// เพิ่มแบนเนอร์ใหม่ (รองรับอัปโหลดรูปภาพ)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_banner'])) {
    $link_url = $_POST['link_url'] ?? '#';
    $sort_order = intval($_POST['sort_order'] ?? 1);
    
    $image_url = '';
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == 0) {
        $ext = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
        $filename = 'banner_' . time() . '.' . $ext;
        $target = '../uploads/' . $filename;
        if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $target)) {
            $image_url = 'uploads/' . $filename;
        }
    }

    if (!empty($image_url)) {
        $stmt = $pdo->prepare("INSERT INTO banners (image_url, link_url, sort_order, status) VALUES (?, ?, ?, 1)");
        $stmt->execute([$image_url, $link_url, $sort_order]);
    }
    header('Location: banners.php'); exit;
}

// ลบแบนเนอร์
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([$_GET['delete']]);
    header('Location: banners.php'); exit;
}

$banners = $pdo->query("SELECT * FROM banners ORDER BY sort_order ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการแบนเนอร์สไลด์</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-success shadow-sm mb-4">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand"><i class="fas fa-arrow-left me-1"></i> กลับแดชบอร์ด</a>
            <span class="text-white">จัดการแบนเนอร์สไลด์หน้าแรก</span>
        </div>
    </nav>
    <div class="container mb-5">
        <!-- ฟอร์มเพิ่มแบนเนอร์ -->
        <div class="card shadow-sm border-0 p-4 mb-4">
            <h5 class="fw-bold mb-3">➕ เพิ่มแบนเนอร์สไลด์ใหม่</h5>
            <form method="POST" enctype="multipart/form-data" class="row g-3">
                <input type="hidden" name="add_banner" value="1">
                <div class="col-md-5">
                    <label class="form-label">อัปโหลดรูปภาพแบนเนอร์</label>
                    <input type="file" name="banner_image" class="form-control" accept="image/*" required>
                    <div class="form-text">แนะนำขนาดสัดส่วนกว้าง x สูง (เช่น 1200x400 พิกเซล)</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">ลิงก์ปลายทางเมื่อคลิก (URL)</label>
                    <input type="text" name="link_url" class="form-control" placeholder="เช่น #products หรือ หน้าเพจอื่นๆ">
                </div>
                <div class="col-md-2">
                    <label class="form-label">ลำดับการแสดง</label>
                    <input type="number" name="sort_order" class="form-control" value="1">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">บันทึก</button>
                </div>
            </form>
        </div>

        <!-- ตารางแสดงรายการแบนเนอร์ พร้อมพรีวิวรูปภาพ -->
        <div class="card shadow-sm border-0 p-4">
            <h5 class="fw-bold mb-3">🖼️ รายการแบนเนอร์ทั้งหมด</h5>
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th style="width: 15%;">ตัวอย่างรูป</th>
                        <th>ลิงก์ปลายทาง</th>
                        <th style="width: 10%;">ลำดับ</th>
                        <th style="width: 15%;">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($banners)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">ยังไม่มีแบนเนอร์ในระบบ</td></tr>
                    <?php else: ?>
                        <?php foreach($banners as $b): ?>
                        <tr>
                            <td>
                                <img src="../<?= htmlspecialchars($b['image_url']) ?>" class="rounded shadow-sm" style="width: 120px; height: 50px; object-fit: cover;">
                            </td>
                            <td><code><?= htmlspecialchars($b['link_url'] ?: '#') ?></code></td>
                            <td><span class="badge bg-secondary"><?= $b['sort_order'] ?></span></td>
                            <td>
                                <a href="banners.php?delete=<?= $b['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('ยืนยันการลบแบนเนอร์นี้?')"><i class="fas fa-trash-alt"></i> ลบ</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>