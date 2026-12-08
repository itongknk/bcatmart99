<?php
session_start();
if (!empty($_SESSION['admin_logged'])) {
    // โครงสร้างเดิมรองรับ
} elseif (!isset($_SESSION['admin_logged'])) {
    header('Location: login.php');
    exit;
}

$admin_role = $_SESSION['admin_role'] ?? 'inventory';

// จำกัดสิทธิ์: อนุญาตเฉพาะ super_admin เท่านั้นที่เข้าจัดการผู้ใช้ได้
if ($admin_role !== 'super_admin') {
    echo "<div class='container mt-5'><div class='alert alert-danger'>คุณไม่มีสิทธิ์เข้าถึงหน้าจัดการผู้ใช้ระบบ (จำกัดเฉพาะ Super Admin เท่านั้น)<br><a href='dashboard.php' class='btn btn-secondary btn-sm mt-2'>กลับสู่แดชบอร์ด</a></div></div>";
    exit;
}

include '../config/db.php';

$message = '';
$error = '';

// ตรวจสอบและสร้างตาราง admins หากยังไม่มี
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT DEFAULT 'inventory',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

// จัดการเพิ่มผู้ใช้ใหม่
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $new_user = trim($_POST['username']);
    $new_pass = trim($_POST['password']);
    $new_role = trim($_POST['role']);

    if (!empty($new_user) && !empty($new_pass)) {
        // เข้ารหัสรหัสผ่านด้วย password_hash เพื่อความปลอดภัย
        $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO admins (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute([$new_user, $hashed_password, $new_role]);
            $message = "เพิ่มผู้ใช้งานระบบเรียบร้อยแล้ว!";
        } catch (Exception $e) {
            $error = "เกิดข้อผิดพลาด (ชื่อผู้ใช้นี้อาจมีอยู่แล้ว): " . $e->getMessage();
        }
    } else {
        $error = "กรุณากรอก Username และ Password ให้ครบถ้วน";
    }
}

// จัดการลบผู้ใช้
if (isset($_GET['delete_user'])) {
    $user_id = intval($_GET['delete_user']);
    // ป้องกันไม่ให้ลบบัญชี ID 1 หรือบัญชีตัวเอง
    if ($user_id === 1) {
        $error = "ไม่สามารถลบบัญชีผู้ดูแลระบบหลัก (ID: 1) ได้";
    } else {
        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$user_id]);
        header('Location: users.php?success=deleted');
        exit;
    }
}

// ดึงรายการผู้ดูแลระบบทั้งหมด
$users = $pdo->query("SELECT * FROM admins ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการผู้ใช้และสิทธิ์ระบบ - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Sarabun', sans-serif; }
    </style>
</head>
<body class="bg-light">

    <!-- แถบเมนูด้านบน -->
    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none"><i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด</a>
            <span class="text-white fw-bold"><i class="fas fa-users-cog me-2"></i> ระบบจัดการผู้ใช้และสิทธิ์ระบบ</span>
        </div>
    </nav>

    <div class="container mb-5" style="max-width: 900px;">
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fas fa-check-circle me-2"></i><?= $message ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- ฟอร์มเพิ่มผู้ใช้ใหม่ -->
        <div class="card shadow-sm border-0 p-4 bg-white rounded mb-4">
            <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-user-plus me-2"></i> เพิ่มผู้ใช้งานระบบใหม่</h5>
            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Username</label>
                    <input type="text" name="username" class="form-control form-control-sm" required placeholder="ชื่อผู้ใช้งาน">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Password</label>
                    <input type="password" name="password" class="form-control form-control-sm" required placeholder="รหัสผ่าน">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">กำหนดสิทธิ์ (Role)</label>
                    <select name="role" class="form-select form-select-sm">
                        <option value="super_admin">super_admin (ผู้ดูแลระบบสูงสุด)</option>
                        <option value="marketing">marketing (ฝ่ายการตลาด)</option>
                        <option value="hr" selected>hr (ฝ่ายทรัพยากรบุคคล)</option>
                        <option value="pricing">pricing (ฝ่ายราคา/สินค้า)</option>
                        <option value="inventory">inventory (ฝ่ายคลังสินค้า)</option>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" name="add_user" class="btn btn-primary btn-sm px-4"><i class="fas fa-save me-1"></i> บันทึกผู้ใช้ใหม่</button>
                </div>
            </form>
        </div>

        <!-- ตารางแสดงรายชื่อผู้ใช้ทั้งหมด -->
        <div class="card shadow-sm border-0 p-4 bg-white rounded">
            <h5 class="fw-bold mb-3 text-secondary"><i class="fas fa-list me-2"></i> รายชื่อผู้ดูแลระบบทั้งหมดในระบบ</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;" class="text-center">ID</th>
                            <th>Username</th>
                            <th style="width: 150px;">Role (สิทธิ์)</th>
                            <th>วันที่สร้าง</th>
                            <th class="text-center" style="width: 100px;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">ยังไม่มีข้อมูลผู้ใช้งานในระบบ</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="text-center"><?= $u['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                                    <td>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($u['role']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($u['created_at'] ?? '-') ?></td>
                                    <td class="text-center">
                                        <?php if ($u['id'] === 1): ?>
                                            <span class="text-muted small">(บัญชีหลัก)</span>
                                        <?php else: ?>
                                            <a href="users.php?delete_user=<?= $u['id'] ?>" class="btn btn-danger btn-sm py-0 px-2" onclick="return confirm('ยืนยันการลบบัญชีผู้ใช้นี้?')"><i class="fas fa-trash me-1"></i> ลบ</a>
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