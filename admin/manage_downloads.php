<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - ระบบจัดการเอกสารดาวน์โหลด & ประกาศ HR (Manage Downloads)
// =========================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_connected = false;
$active_db = null;

$possible_paths = [
    __DIR__ . '/../config/db.php',
    __DIR__ . '/config/db.php',
    __DIR__ . '/../config/database.php',
    __DIR__ . '/config/database.php',
    __DIR__ . '/../db.php',
    __DIR__ . '/db.php'
];

foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        @require_once $path;
        break;
    }
}

foreach (['pdo', 'conn', 'db', 'connect'] as $var_name) {
    if (isset($$var_name) && $$var_name instanceof PDO) {
        $active_db = $$var_name;
        $db_connected = true;
        break;
    }
}

$success_msg = '';
$error_msg = '';

$upload_dir = __DIR__ . '/../uploads/downloads/';
if (!is_dir($upload_dir)) {
    @mkdir($upload_dir, 0777, true);
}

// 1. จัดการการลบไฟล์
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $active_db->prepare("SELECT file_path FROM downloads WHERE id = ?");
        $stmt->execute([$id]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($file && file_exists(__DIR__ . '/../' . $file['file_path'])) {
            @unlink(__DIR__ . '/../' . $file['file_path']);
        }

        $del_stmt = $active_db->prepare("DELETE FROM downloads WHERE id = ?");
        $del_stmt->execute([$id]);
        $success_msg = 'ลบเอกสารเรียบร้อยแล้ว!';
    } catch (Exception $e) {
        $error_msg = 'เกิดข้อผิดพลาดในการลบ: ' . $e->getMessage();
    }
}

// 2. จัดการการอัปโหลดไฟล์ใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'General');

    if (!empty($title) && isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['document_file']['tmp_name'];
        $file_name = $_FILES['document_file']['name'];
        $file_size = $_FILES['document_file']['size'];
        
        $allowed_exts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'rar', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_exts)) {
            $new_filename = 'doc_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target_path = $upload_dir . $new_filename;

            if (move_uploaded_file($file_tmp, $target_path)) {
                $db_path = 'uploads/downloads/' . $new_filename;
                try {
                    $ins = $active_db->prepare("INSERT INTO downloads (title, category, file_path, file_size, created_at) VALUES (?, ?, ?, ?, NOW())");
                    $ins->execute([$title, $category, $db_path, $file_size]);
                    $success_msg = 'อัปโหลดเอกสารเข้าสู่ระบบสำเร็จ!';
                } catch (Exception $e) {
                    $error_msg = 'บันทึกฐานข้อมูลผิดพลาด: ' . $e->getMessage();
                }
            } else {
                $error_msg = 'ไม่สามารถย้ายไฟล์ไปยังโฟลเดอร์ปลายทางได้';
            }
        } else {
            $error_msg = 'ไม่อนุญาตให้อัปโหลดไฟล์นามสกุล .' . $ext;
        }
    } else {
        $error_msg = 'กรุณากรอกชื่อเอกสารและเลือกไฟล์ที่ต้องการอัปโหลด';
    }
}

// 3. ดึงรายการเอกสารทั้งหมด
$downloads = [];
try {
    // สร้างตารางอัตโนมัติหากยังไม่มี
    $active_db->exec("CREATE TABLE IF NOT EXISTS downloads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        category VARCHAR(100) DEFAULT 'General',
        file_path VARCHAR(255) NOT NULL,
        file_size INT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );");

    $downloads = $active_db->query("SELECT * FROM downloads ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $downloads = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการไฟล์เอกสารดาวน์โหลด (Downloads) | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f1f5f9; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
    </style>
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <span class="navbar-brand fw-bold"><i class="bi bi-file-earmark-arrow-down-fill me-2"></i> จัดการไฟล์เอกสารดาวน์โหลด (Downloads)</span>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="bi bi-speedometer2 me-1"></i> กลับ Dashboard</a>
        </div>
    </nav>

    <div class="container pb-5">
        
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($success_msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error_msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- ฟอร์มสำหรับอัปโหลดไฟล์ -->
            <div class="col-lg-4">
                <div class="card card-custom p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-upload text-primary me-2"></i> อัปโหลดเอกสารใหม่</h5>
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">ชื่อเอกสาร / หัวข้อแบบฟอร์ม *</label>
                            <input type="text" name="title" class="form-control" required placeholder="เช่น แบบฟอร์มขอลาหยุดงาน">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">หมวดหมู่เอกสาร</label>
                            <select name="category" class="form-select">
                                <option value="แบบฟอร์ม HR">แบบฟอร์ม HR</option>
                                <option value="ประกาศบริษัท">ประกาศบริษัท</option>
                                <option value="คู่มือการทำงาน">คู่มือการทำงาน</option>
                                <option value="ทั่วไป">ทั่วไป / ทั่วไป</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold">เลือกไฟล์เอกสาร (PDF, Word, Excel, ZIP, รูปภาพ) *</label>
                            <input type="file" name="document_file" class="form-control" required accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.jpg,.jpeg,.png">
                        </div>
                        <button type="submit" name="upload_file" class="btn btn-success w-100 py-2 fw-bold rounded-pill">
                            <i class="bi bi-cloud-arrow-up-fill me-1"></i> อัปโหลดเอกสาร
                        </button>
                    </form>
                </div>
            </div>

            <!-- ตารางแสดงรายการไฟล์ที่มีอยู่ -->
            <div class="col-lg-8">
                <div class="card card-custom p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-folder2-open text-warning me-2"></i> รายการเอกสารทั้งหมดในระบบ</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light small">
                                <tr>
                                    <th>#</th>
                                    <th>ชื่อเอกสาร</th>
                                    <th>หมวดหมู่</th>
                                    <th>วันที่เพิ่ม</th>
                                    <th class="text-end">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($downloads) > 0): ?>
                                    <?php $i = 1; foreach ($downloads as $row): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($row['title']) ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($row['category'] ?? 'ทั่วไป') ?></span></td>
                                            <td class="small text-muted"><?= htmlspecialchars($row['created_at']) ?></td>
                                            <td class="text-end">
                                                <a href="../<?= htmlspecialchars($row['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="ดู / ดาวน์โหลด">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="manage_downloads.php?delete=<?= $row['id'] ?>" onclick="return confirm('คุณต้องการลบเอกสารนี้ใช่หรือไม่?');" class="btn btn-sm btn-outline-danger" title="ลบ">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted small">ยังไม่มีเอกสารในระบบ</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>