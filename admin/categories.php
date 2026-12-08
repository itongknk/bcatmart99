<?php
session_start();
if (!isset($_SESSION['admin_logged'])) { header('Location: login.php'); exit; }
include '../config/db.php';

$message = '';
$error = '';

// เพิ่มหมวดหมู่ใหม่
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_cat'])) {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
        $message = "เพิ่มหมวดหมู่สำเร็จ!";
    } else {
        $error = "กรุณากรอกชื่อหมวดหมู่";
    }
}

// ลบหมวดหมู่ (พร้อมตรวจสอบความปลอดภัยว่ามีสินค้าค้างอยู่หรือไม่)
if (isset($_GET['delete'])) {
    $cat_id = (int)$_GET['delete'];
    
    // ตรวจสอบว่ามีสินค้าใช้งานหมวดหมู่นี้อยู่หรือไม่
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $check_stmt->execute([$cat_id]);
    $product_count = $check_stmt->fetchColumn();

    if ($product_count > 0) {
        $error = "ไม่สามารถลบหมวดหมู่นี้ได้ เนื่องจากมีสินค้าใช้งานอยู่ ($product_count รายการ)";
    } else {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$cat_id]);
        $message = "ลบหมวดหมู่เรียบร้อยแล้ว!";
    }
}

// ดึงข้อมูลหมวดหมู่ทั้งหมด พร้อมนับจำนวนสินค้าในแต่ละหมวดหมู่
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการหมวดหมู่สินค้า - Admin Control Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <!-- Navbar -->
    <nav class="navbar navbar-dark bg-success shadow-sm mb-4">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none">
                <i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด
            </a>
            <span class="text-white fw-bold">ระบบจัดการและดูลิสต์หมวดหมู่สินค้า</span>
        </div>
    </nav>

    <div class="container flex-grow-1" style="max-width: 800px;">

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- ฟอร์มเพิ่มหมวดหมู่ใหม่ -->
        <div class="card shadow-sm border-0 p-4 mb-4 bg-white">
            <h5 class="fw-bold mb-3 text-success"><i class="fas fa-plus-circle me-2"></i> เพิ่มหมวดหมู่ใหม่</h5>
            <form method="POST" class="input-group">
                <input type="hidden" name="add_cat" value="1">
                <input type="text" name="name" class="form-control" placeholder="ระบุชื่อหมวดหมู่สินค้า..." required>
                <button type="submit" class="btn btn-success px-4">
                    <i class="fas.fa-save me-1"></i> บันทึก
                </button>
            </form>
        </div>

        <!-- ตารางแสดงลิสต์หมวดหมู่ทั้งหมด -->
        <div class="card shadow-sm border-0 p-4 bg-white">
            <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-tags me-2"></i> รายการหมวดหมู่ทั้งหมดในระบบ</h5>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th style="width: 10%;">#</th>
                            <th style="width: 45%;">ชื่อหมวดหมู่</th>
                            <th style="width: 30%;" class="text-center">จำนวนสินค้าในหมวด</th>
                            <th style="width: 15%;" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($categories)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">ยังไม่มีข้อมูลหมวดหมู่สินค้า</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($categories as $index => $c): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($c['name']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-primary rounded-pill px-3 py-1">
                                        <?= number_format($c['product_count']) ?> รายการ
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="categories.php?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('ยืนยันการลบหมวดหมู่นี้?')" title="ลบหมวดหมู่">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white text-center py-3 border-top mt-auto">
        <div class="container text-muted small">
            Admin Control Panel &copy; 2026
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>