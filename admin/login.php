<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - หน้าเข้าสู่ระบบพนักงาน (admin/login.php)
// =========================================================================
session_start();
include '../config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // ดึงข้อมูลผู้ใช้จากตาราง admins
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin) {
        // ตรวจสอบรหัสผ่าน (รองรับทั้งแบบ Hash และแบบข้อความปกติเพื่อความยืดหยุ่น)
        $is_valid = false;
        if (password_verify($password, $admin['password'])) {
            $is_valid = true;
        } elseif ($admin['password'] === $password) {
            $is_valid = true;
        }

        if ($is_valid) {
            $_SESSION['admin_logged'] = true;
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_role'] = $admin['role'] ?? 'inventory';
            $_SESSION['user_id'] = $admin['id'] ?? 1; // รองรับการเช็คสิทธิ์ร่วมกับหน้าบ้าน
            
            // ==========================================================
            // SMART REDIRECT: พาผู้ใช้กลับมาหน้าพอร์ทัลหลักฝั่งหน้าบ้านทันที
            // เพื่อให้สามารถใช้งานปฏิทินและแกลเลอรี่ภายในได้โดยไม่ติดอยู่ในหน้าแอดมิน
            // ==========================================================
            header('Location: ../jobs.php');
            exit;
        } else {
            $error = 'รหัสผ่านไม่ถูกต้อง!';
        }
    } else {
        $error = 'ไม่พบชื่อผู้ใช้นี้ในระบบ!';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เข้าสู่ระบบพนักงาน | บิ๊กแคท มาร์ท</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f1f5f9; height: 100vh; }
    </style>
</head>
<body class="d-flex align-items-center py-5">
    <div class="container" style="max-width: 400px;">
        <div class="card shadow-sm border-0 p-4 rounded-4">
            <div class="text-center mb-4">
                <div style="width: 50px; height: 50px; background: #FF6600; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #FFF; margin: 0 auto 12px; font-size: 24px;">🐱</div>
                <h4 class="fw-bold text-dark mb-0">เข้าสู่ระบบพนักงาน</h4>
                <p class="text-muted small">บริษัท บิ๊กแคท มาร์ท จำกัด</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small rounded-3"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Username</label>
                    <input type="text" name="username" class="form-control rounded-3" required autocomplete="username">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Password</label>
                    <input type="password" name="password" class="form-control rounded-3" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-warning w-100 fw-bold rounded-3 text-dark py-2">เข้าสู่ระบบ</button>
            </form>
            <div class="text-center mt-3">
                <a href="../jobs.php" class="text-decoration-none small text-muted">← กลับหน้าพอร์ทัลหลัก</a>
            </div>
        </div>
    </div>
</body>
</html>