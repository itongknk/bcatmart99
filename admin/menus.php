<?php
session_start();
if (!isset($_SESSION['admin_logged'])) { header('Location: login.php'); exit; }
include '../config/db.php';

$message = '';
$error = '';

// ตรวจสอบและสร้างคอลัมน์ parent_id ถ้ายังไม่มีในตาราง menus
try {
    $pdo->exec("ALTER TABLE menus ADD COLUMN parent_id INTEGER DEFAULT 0");
} catch (Exception $e) {}

// ตัวแปรสำหรับโหมดแก้ไข
$edit_mode = false;
$edit_menu = ['id' => '', 'name' => '', 'url' => '', 'parent_id' => 0, 'sort_order' => 0];

// ตรวจสอบว่าเป็นการกดปุ่มแก้ไขหรือไม่ (ดึงข้อมูลเดิมมาใส่ฟอร์ม)
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt_edit = $pdo->prepare("SELECT * FROM menus WHERE id = ?");
    $stmt_edit->execute([$edit_id]);
    $res_edit = $stmt_edit->fetch();
    if ($res_edit) {
        $edit_mode = true;
        $edit_menu = $res_edit;
    }
}

// บันทึกข้อมูล (เพิ่มใหม่ หรือ อัปเดตรายการเดิม)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['add_menu']) || isset($_POST['update_menu']))) {
    $name = trim($_POST['name']);
    $url = trim($_POST['url']);
    $parent_id = (int)$_POST['parent_id'];
    $sort_order = (int)$_POST['sort_order'];
    $menu_id = isset($_POST['menu_id']) ? (int)$_POST['menu_id'] : 0;
    
    if (!empty($name) && !empty($url)) {
        if (isset($_POST['update_menu']) && $menu_id > 0) {
            // อัปเดตข้อมูลเมนูเดิม
            $stmt = $pdo->prepare("UPDATE menus SET name = ?, url = ?, parent_id = ?, sort_order = ? WHERE id = ?");
            $stmt->execute([$name, $url, $parent_id, $sort_order, $menu_id]);
            $message = "แก้ไขข้อมูลเมนูเรียบร้อยแล้ว!";
        } else {
            // เพิ่มเมนูใหม่
            $stmt = $pdo->prepare("INSERT INTO menus (name, url, parent_id, sort_order) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $url, $parent_id, $sort_order]);
            $message = "เพิ่มเมนูหรือเมนูย่อยสำเร็จ!";
        }
        // รีเซ็ตค่าหลังบันทึก
        $edit_mode = false;
        $edit_menu = ['id' => '', 'name' => '', 'url' => '', 'parent_id' => 0, 'sort_order' => 0];
    } else {
        $error = "กรุณากรอกชื่อเมนูและลิงก์ปลายทางให้ครบถ้วน";
    }
}

// อัปเดตลำดับเมนูด่วนจากตาราง
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_order'])) {
    if (isset($_POST['order']) && is_array($_POST['order'])) {
        foreach ($_POST['order'] as $id => $sort_order) {
            $stmt = $pdo->prepare("UPDATE menus SET sort_order = ? WHERE id = ?");
            $stmt->execute([(int)$sort_order, (int)$id]);
        }
        $message = "อัปเดตลำดับเมนูเรียบร้อยแล้ว!";
    }
}

// ลบเมนู
if (isset($_GET['delete'])) {
    $menu_id = (int)$_GET['delete'];
    $pdo->prepare("UPDATE menus SET parent_id = 0 WHERE parent_id = ?")->execute([$menu_id]);
    $stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
    $stmt->execute([$menu_id]);
    $message = "ลบเมนูเรียบร้อยแล้ว!";
}

// ดึงข้อมูลเมนูหลักทั้งหมด (parent_id = 0) เพื่อเอามาทำตัวเลือกเมนูแม่ในฟอร์ม (ยกเว้นตัวมันเองเวลากำลังแก้)
$current_edit_id = $edit_mode ? $edit_menu['id'] : 0;
$stmt_parent = $pdo->prepare("SELECT * FROM menus WHERE parent_id = 0 AND id != ? ORDER BY sort_order ASC, id ASC");
$stmt_parent->execute([$current_edit_id]);
$parent_menus = $stmt_parent->fetchAll();

// ดึงข้อมูลเมนูทั้งหมดมาแสดงในตาราง
$menus = $pdo->query("SELECT m.*, p.name as parent_name FROM menus m LEFT JOIN menus p ON m.parent_id = p.id ORDER BY m.parent_id ASC, m.sort_order ASC, m.id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการเมนูเว็บไซต์และเมนูย่อย - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        function setQuickLink(name, url) {
            document.getElementById('menuName').value = name;
            document.getElementById('menuUrl').value = url;
        }
    </script>
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <!-- Navbar -->
    <nav class="navbar navbar-dark bg-success shadow-sm mb-4">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none">
                <i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด
            </a>
            <span class="text-white fw-bold">จัดการเมนูเว็บไซต์และเมนูย่อย (Dropdown)</span>
        </div>
    </nav>

    <div class="container flex-grow-1" style="max-width: 950px;">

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

        <!-- ฟอร์มเพิ่ม / แก้ไขเมนู -->
        <div class="card shadow-sm border-0 p-4 mb-4 bg-white">
            <h5 class="fw-bold mb-3 <?= $edit_mode ? 'text-warning' : 'text-success' ?>">
                <i class="fas <?= $edit_mode ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i> 
                <?= $edit_mode ? 'แก้ไขข้อมูลเมนู: ' . htmlspecialchars($edit_menu['name']) : 'เพิ่มเมนูหลัก หรือ เมนูย่อยใหม่' ?>
            </h5>
            
            <?php if(!$edit_mode): ?>
            <div class="mb-3 p-3 bg-light rounded border">
                <span class="small fw-bold text-muted d-block mb-2"><i class="fas fa-magic me-1"></i> เลือกตั้งค่าด่วน (คลิกเพื่อเติมข้อมูลอัตโนมัติ):</span>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setQuickLink('ร้านค้าในเครือ', 'index.php?slug=partners')"><i class="fas fa-store me-1"></i> ร้านค้าในเครือ (เมนูหลัก)</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setQuickLink('แคตตาล็อกสินค้า', 'catalog.pdf')"><i class="fas fa-file-pdf me-1"></i> ไฟล์แคตตาล็อก (PDF)</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setQuickLink('ติดต่อเรา', 'index.php?slug=contact')"><i class="fas fa-envelope me-1"></i> ติดต่อเรา</button>
                </div>
            </div>
            <?php endif; ?>

            <form method="POST">
                <?php if($edit_mode): ?>
                    <input type="hidden" name="update_menu" value="1">
                    <input type="hidden" name="menu_id" value="<?= $edit_menu['id'] ?>">
                <?php else: ?>
                    <input type="hidden" name="add_menu" value="1">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">ชื่อเมนู</label>
                        <input type="text" id="menuName" name="name" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_menu['name']) ?>" placeholder="เช่น ร้านค้าสาขา 1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">ลิงก์ปลายทาง (URL)</label>
                        <input type="text" id="menuUrl" name="url" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_menu['url']) ?>" placeholder="index.php?slug=store-1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">อยู่ภายใต้เมนูหลัก (ถ้ามี)</label>
                        <select name="parent_id" class="form-select form-select-sm">
                            <option value="0">-- เป็นเมนูหลัก (Parent Menu) --</option>
                            <?php foreach($parent_menus as $pm): ?>
                                <option value="<?= $pm['id'] ?>" <?= $edit_menu['parent_id'] == $pm['id'] ? 'selected' : '' ?>><?= htmlspecialchars($pm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">ลำดับ</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= $edit_menu['sort_order'] ?>">
                    </div>
                    <div class="col-md-1 d-flex align-items-end gap-1">
                        <button type="submit" class="btn <?= $edit_mode ? 'btn-warning' : 'btn-success' ?> btn-sm w-100" title="บันทึก">
                            <i class="fas fa-save"></i>
                        </button>
                        <?php if($edit_mode): ?>
                            <a href="menus.php" class="btn btn-secondary btn-sm" title="ยกเลิกการแก้ไข"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- ตารางแสดงรายการเมนู -->
        <div class="card shadow-sm border-0 p-4 bg-white">
            <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-bars me-2"></i> รายการเมนูปัจจุบันบนหน้าเว็บไซต์</h5>
            
            <form method="POST">
                <input type="hidden" name="update_order" value="1">
                <div class="table-responsive">
                    <table class="table table-striped align-middle small">
                        <thead>
                            <tr>
                                <th style="width: 10%;">ลำดับ</th>
                                <th style="width: 30%;">ชื่อเมนู</th>
                                <th style="width: 20%;">ประเภท / เมนูแม่</th>
                                <th style="width: 25%;">ลิงก์ปลายทาง (URL)</th>
                                <th style="width: 15%;" class="text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($menus)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">ยังไม่มีข้อมูลเมนูเว็บไซต์</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($menus as $m): ?>
                                <tr>
                                    <td>
                                        <input type="number" name="order[<?= $m['id'] ?>]" value="<?= $m['sort_order'] ?>" class="form-control form-control-sm text-center fw-bold text-success">
                                    </td>
                                    <td>
                                        <?php if ($m['parent_id'] > 0): ?>
                                            <span class="text-muted ms-3">↳ </span>
                                        <?php endif; ?>
                                        <span class="fw-bold <?= $m['parent_id'] == 0 ? 'text-primary' : 'text-dark' ?>"><?= htmlspecialchars($m['name']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($m['parent_id'] == 0): ?>
                                            <span class="badge bg-primary">เมนูหลัก</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">เมนูลูกของ: <?= htmlspecialchars($m['parent_name'] ?? 'ไม่ระบุ') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><code><?= htmlspecialchars($m['url']) ?></code></td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="menus.php?edit=<?= $m['id'] ?>" class="btn btn-warning py-0 px-2" title="แก้ไข">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="menus.php?delete=<?= $m['id'] ?>" class="btn btn-danger py-0 px-2" onclick="return confirm('ยืนยันการลบเมนูนี้?')" title="ลบ">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if(!empty($menus)): ?>
                    <div class="text-end mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-sort me-1"></i> บันทึกการเปลี่ยนลำดับทั้งหมด
                        </button>
                    </div>
                <?php endif; ?>
            </form>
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