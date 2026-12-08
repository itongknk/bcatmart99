<?php
session_start();
if (!isset($_SESSION['admin_logged'])) { 
    header('Location: login.php'); 
    exit; 
}
include '../config/db.php';

// ตรวจสอบสิทธิ์เบื้องต้น (อนุญาตให้ super_admin, inventory, pricing และ marketing เข้าถึงได้)
$admin_role = $_SESSION['admin_role'] ?? 'inventory';
if ($admin_role !== 'super_admin' && $admin_role !== 'inventory' && $admin_role !== 'pricing' && $admin_role !== 'marketing') {
    echo "<div class='container mt-5'><div class='alert alert-danger'>คุณไม่มีสิทธิ์เข้าถึงหน้าจัดการสินค้านี้ <a href='dashboard.php' class='btn btn-secondary btn-sm mt-2'>กลับสู่แดชบอร์ด</a></div></div>";
    exit;
}

$message = '';
$error = '';

// ตรวจสอบและสร้างตาราง products รองรับ SQLite และฟิลด์สินค้าตัวอย่าง/นำเข้า CSV
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        barcode TEXT,
        title TEXT NOT NULL,
        description TEXT,
        price REAL DEFAULT 0,
        cost_price REAL DEFAULT 0,
        unit TEXT DEFAULT 'ชิ้น',
        stock INTEGER DEFAULT 0,
        category_id INTEGER,
        badge_text TEXT,
        image TEXT,
        promo_price REAL DEFAULT 0,
        discount_price REAL DEFAULT 0,
        is_promo INTEGER DEFAULT 0,
        is_sample INTEGER DEFAULT 0,
        sample_note TEXT
    )");
} catch (Exception $e) {}

// ตรวจสอบเพิ่มคอลัมน์เผื่อตารางเดิมมีอยู่แล้วแต่ขาดบางฟิลด์
$columns_to_check = [
    'barcode'        => 'TEXT',
    'description'    => 'TEXT',
    'cost_price'     => 'REAL DEFAULT 0',
    'unit'           => "TEXT DEFAULT 'ชิ้น'",
    'stock'          => 'INTEGER DEFAULT 0',
    'category_id'    => 'INTEGER',
    'badge_text'     => 'TEXT',
    'image'          => 'TEXT',
    'promo_price'    => 'REAL DEFAULT 0',
    'discount_price' => 'REAL DEFAULT 0',
    'is_promo'       => 'INTEGER DEFAULT 0',
    'is_sample'      => 'INTEGER DEFAULT 0',
    'sample_note'    => 'TEXT'
];
foreach ($columns_to_check as $col => $col_def) {
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN $col $col_def");
    } catch (Exception $e) {}
}

// ฟังก์ชันดาวน์โหลดไฟล์ตัวอย่าง CSV ในหน้าเดียว
if (isset($_GET['action']) && $_GET['action'] === 'download_template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=product_import_template.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ['barcode', 'title', 'category_id', 'price', 'discount_price', 'description', 'image', 'badge_text', 'is_sample', 'sample_note']);
    fputcsv($output, ['8850012345678', 'ตัวอย่างสินค้า 1', '1', '590.00', '490.00', 'รายละเอียดสินค้าตัวอย่าง', 'uploads/sample.jpg', 'ขายดี', '1', 'ขอรับตัวอย่างสำหรับร้านค้า']);
    
    fclose($output);
    exit;
}

// จัดการการลบสินค้า (เฉพาะ Super Admin, Inventory หรือ Marketing)
if (isset($_GET['delete'])) {
    if ($admin_role === 'pricing') {
        $error = "ฝ่ายกำหนดราคาไม่มีสิทธิ์ลบสินค้า";
    } else {
        $id = intval($_GET['delete']);
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: products.php');
        exit;
    }
}

// จัดการการเพิ่ม / แก้ไขสินค้า
$edit_data = [
    'id' => '', 'barcode' => '', 'title' => '', 'description' => '', 'price' => '', 'cost_price' => '', 
    'unit' => 'ชิ้น', 'stock' => 0, 'category_id' => '', 'badge_text' => '', 
    'image' => '', 'promo_price' => '', 'is_promo' => 0, 'is_sample' => 0, 'sample_note' => ''
];

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $res = $stmt->fetch();
    if ($res) { $edit_data = array_merge($edit_data, $res); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['form_action'] ?? 'save_product';

    // กรณีนำเข้า CSV จากหน้าเดียวกัน
    if ($post_action === 'import_csv') {
        $file = $_FILES['csv_file'] ?? null;
        $duplicate_action = $_POST['duplicate_action'] ?? 'update';
        $imported_count = 0;
        $updated_count = 0;
        $skipped_count = 0;

        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($ext === 'csv') {
                $handle = fopen($file['tmp_name'], 'r');
                if ($handle !== FALSE) {
                    $header = fgetcsv($handle);
                    if ($header !== FALSE) {
                        $pdo->beginTransaction();
                        try {
                            $check_barcode_stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ? LIMIT 1");
                            $check_title_stmt   = $pdo->prepare("SELECT id FROM products WHERE LOWER(TRIM(title)) = LOWER(TRIM(?)) LIMIT 1");
                            $insert_stmt        = $pdo->prepare("INSERT INTO products (barcode, title, category_id, price, discount_price, promo_price, is_promo, description, image, badge_text, is_sample, sample_note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            $update_by_id_stmt  = $pdo->prepare("UPDATE products SET barcode = COALESCE(NULLIF(?, ''), barcode), title = ?, category_id = ?, price = ?, discount_price = ?, promo_price = ?, is_promo = ?, description = ?, image = ?, badge_text = ?, is_sample = ?, sample_note = ? WHERE id = ?");

                            $seen_barcodes = [];
                            $seen_titles   = [];

                            while (($row = fgetcsv($handle)) !== FALSE) {
                                if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) === 0) {
                                    continue;
                                }

                                $barcode        = trim((string)($row[0] ?? ''));
                                $title          = trim((string)($row[1] ?? ''));
                                $category_id    = (!empty($row[2]) && is_numeric($row[2])) ? (int)$row[2] : 1;
                                $price          = (!empty($row[3]) && is_numeric($row[3])) ? (float)$row[3] : 0;
                                $discount_price = (!empty($row[4]) && is_numeric($row[4])) ? (float)$row[4] : 0;
                                $promo_price    = $discount_price;
                                $is_promo       = ($discount_price > 0) ? 1 : 0;
                                $description    = trim((string)($row[5] ?? ''));
                                $image          = trim((string)($row[6] ?? '')) ?: 'uploads/default.jpg';
                                $badge_text     = trim((string)($row[7] ?? ''));
                                $raw_sample     = strtolower(trim((string)($row[8] ?? '0')));
                                $is_sample      = in_array($raw_sample, ['1', 'true', 'yes', 'y', 'ใช่'], true) ? 1 : 0;
                                $sample_note    = trim((string)($row[9] ?? ''));

                                if (!empty($title)) {
                                    $norm_title = mb_strtolower($title, 'UTF-8');
                                    $existing_id = null;

                                    if (!empty($barcode)) {
                                        $check_barcode_stmt->execute([$barcode]);
                                        $found_by_code = $check_barcode_stmt->fetch();
                                        if ($found_by_code) {
                                            $existing_id = (int)$found_by_code['id'];
                                        }
                                    }

                                    if ($existing_id === null) {
                                        $check_title_stmt->execute([$title]);
                                        $found_by_title = $check_title_stmt->fetch();
                                        if ($found_by_title) {
                                            $existing_id = (int)$found_by_title['id'];
                                        }
                                    }

                                    $dup_in_file = (!empty($barcode) && isset($seen_barcodes[$barcode])) || isset($seen_titles[$norm_title]);

                                    if ($existing_id !== null) {
                                        if ($duplicate_action === 'update') {
                                            $update_by_id_stmt->execute([$barcode, $title, $category_id, $price, $discount_price, $promo_price, $is_promo, $description, $image, $badge_text, $is_sample, $sample_note, $existing_id]);
                                            $updated_count++;
                                        } else {
                                            $skipped_count++;
                                            continue;
                                        }
                                    } elseif ($dup_in_file) {
                                        if ($duplicate_action === 'update') {
                                            if (!empty($barcode) && isset($seen_barcodes[$barcode])) {
                                                $update_by_id_stmt->execute([$barcode, $title, $category_id, $price, $discount_price, $promo_price, $is_promo, $description, $image, $badge_text, $is_sample, $sample_note, $seen_barcodes[$barcode]]);
                                                $updated_count++;
                                            } elseif (isset($seen_titles[$norm_title])) {
                                                $update_by_id_stmt->execute([$barcode, $title, $category_id, $price, $discount_price, $promo_price, $is_promo, $description, $image, $badge_text, $is_sample, $sample_note, $seen_titles[$norm_title]]);
                                                $updated_count++;
                                            }
                                        } else {
                                            $skipped_count++;
                                            continue;
                                        }
                                    } else {
                                        $insert_barcode = ($barcode !== '') ? $barcode : null;
                                        $insert_stmt->execute([$insert_barcode, $title, $category_id, $price, $discount_price, $promo_price, $is_promo, $description, $image, $badge_text, $is_sample, $sample_note]);
                                        $new_id = (int)$pdo->lastInsertId();
                                        if (!empty($barcode)) {
                                            $seen_barcodes[$barcode] = $new_id;
                                        }
                                        $seen_titles[$norm_title] = $new_id;
                                        $imported_count++;
                                    }
                                }
                            }

                            $pdo->commit();
                            $message = "นำเข้า CSV สำเร็จ: เพิ่มใหม่ <strong>" . number_format($imported_count) . "</strong> รายการ | อัปเดตทับ <strong>" . number_format($updated_count) . "</strong> รายการ | ข้ามซ้ำ <strong>" . number_format($skipped_count) . "</strong> รายการ";
                        } catch (Exception $e) {
                            $pdo->rollBack();
                            $error = "เกิดข้อผิดพลาดในการนำเข้า CSV: " . htmlspecialchars($e->getMessage());
                        }
                    } else {
                        $error = "ไฟล์ CSV ว่างเปล่าหรือไม่ถูกต้อง";
                    }
                    fclose($handle);
                } else {
                    $error = "ไม่สามารถเปิดไฟล์ CSV ได้";
                }
            } else {
                $error = "กรุณาอัปโหลดไฟล์นามสกุล .csv เท่านั้น";
            }
        } else {
            $error = "กรุณาเลือกไฟล์ CSV ที่ต้องการนำเข้า";
        }
    } else {
        // กรณีเพิ่ม / แก้ไขสินค้าเดี่ยว
        $id          = $_POST['id'] ?? '';
        $barcode     = trim($_POST['barcode'] ?? '');
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = floatval($_POST['price'] ?? 0);
        $cost_price  = floatval($_POST['cost_price'] ?? 0);
        $unit        = trim($_POST['unit'] ?? '') ?: 'ชิ้น';
        $stock       = intval($_POST['stock'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $badge_text  = trim($_POST['badge_text'] ?? '');
        $promo_price = floatval($_POST['promo_price'] ?? 0);
        $is_promo    = isset($_POST['is_promo']) ? 1 : 0;
        $is_sample   = isset($_POST['is_sample']) ? 1 : 0;
        $sample_note = trim($_POST['sample_note'] ?? '');
        
        $image = trim($_POST['old_image'] ?? 'uploads/default.jpg');

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == UPLOAD_ERR_OK) {
            $file_tmp  = $_FILES['image_file']['tmp_name'];
            $file_name = time() . '_' . basename($_FILES['image_file']['name']);
            $upload_dir = '../uploads/';
            
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $destination = $upload_dir . $file_name;
            if (move_uploaded_file($file_tmp, $destination)) {
                $image = 'uploads/' . $file_name;
            }
        }

        if (empty($title)) {
            $error = "กรุณากรอกชื่อสินค้า";
        } else {
            if (!empty($id)) {
                $stmt = $pdo->prepare("UPDATE products SET barcode=?, title=?, description=?, price=?, cost_price=?, unit=?, stock=?, category_id=?, badge_text=?, image=?, promo_price=?, discount_price=?, is_promo=?, is_sample=?, sample_note=? WHERE id=?");
                $stmt->execute([$barcode, $title, $description, $price, $cost_price, $unit, $stock, $category_id, $badge_text, $image, $promo_price, $promo_price, $is_promo, $is_sample, $sample_note, $id]);
                $message = "อัปเดตสินค้าเรียบร้อยแล้ว";
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (barcode, title, description, price, cost_price, unit, stock, category_id, badge_text, image, promo_price, discount_price, is_promo, is_sample, sample_note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$barcode, $title, $description, $price, $cost_price, $unit, $stock, $category_id, $badge_text, $image ?: 'uploads/default.jpg', $promo_price, $promo_price, $is_promo, $is_sample, $sample_note]);
                $message = "เพิ่มสินค้าเรียบร้อยแล้ว";
            }
            $edit_data = [
                'id' => '', 'barcode' => '', 'title' => '', 'description' => '', 'price' => '', 'cost_price' => '', 
                'unit' => 'ชิ้น', 'stock' => 0, 'category_id' => '', 'badge_text' => '', 
                'image' => '', 'promo_price' => '', 'is_promo' => 0, 'is_sample' => 0, 'sample_note' => ''
            ];
        }
    }
}

// ระบบค้นหาและแบ่งหน้า
$search        = trim($_GET['search'] ?? '');
$filter_cat    = $_GET['cat'] ?? '';
$filter_sample = $_GET['sample'] ?? '';
$page          = max(1, intval($_GET['page'] ?? 1));
$limit         = 20; 
$offset        = ($page - 1) * $limit;

$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (p.title LIKE ? OR p.barcode LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if (!empty($filter_cat)) {
    $where .= " AND p.category_id = ?";
    $params[] = $filter_cat;
}

if ($filter_sample === '1') {
    $where .= " AND p.is_sample = 1";
}

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

$sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id $where ORDER BY p.id DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการรายการสินค้า - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container-fluid px-4">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none"><i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด</a>
            <span class="text-white fw-bold">จัดการรายการสินค้า (สิทธิ์: <?= htmlspecialchars($admin_role) ?>)</span>
        </div>
    </nav>

    <div class="container-fluid px-4 mb-5">
        <?php if (!empty($message)): ?><div class="alert alert-success alert-dismissible fade show"><?= $message ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

        <div class="row g-4">
            <!-- ฟอร์มเพิ่ม/แก้ไขสินค้า -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 p-3 bg-white rounded sticky-top" style="top: 20px;">
                    <h5 class="fw-bold mb-3 text-primary">
                        <i class="fas fa-edit me-2"></i> <?= !empty($edit_data['id']) ? 'แก้ไขสินค้า (ID: ' . $edit_data['id'] . ')' : 'เพิ่มสินค้าใหม่' ?>
                    </h5>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="form_action" value="save_product">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($edit_data['id']) ?>">
                        <input type="hidden" name="old_image" value="<?= htmlspecialchars($edit_data['image'] ?? 'uploads/default.jpg') ?>">
                        
                        <div class="mb-2">
                            <label class="form-label small fw-bold">รหัสบาร์โค้ด / SKU</label>
                            <input type="text" name="barcode" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_data['barcode'] ?? '') ?>">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">ชื่อสินค้า *</label>
                            <input type="text" name="title" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_data['title'] ?? '') ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">รายละเอียดสินค้า</label>
                            <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="ระบุขนาด ปริมาณ หรือรายละเอียดสินค้า..."><?= htmlspecialchars($edit_data['description'] ?? '') ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small fw-bold">ราคาขายปกติ</label>
                                <input type="number" step="0.01" name="price" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_data['price'] ?? 0) ?>">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small fw-bold">ต้นทุน</label>
                                <input type="number" step="0.01" name="cost_price" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_data['cost_price'] ?? 0) ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small fw-bold">ราคาโปรโมชั่น</label>
                                <input type="number" step="0.01" name="promo_price" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_data['promo_price'] ?? 0) ?>">
                            </div>
                            <div class="col-6 mb-2 d-flex align-items-center pt-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_promo" value="1" id="isPromoCheck" <?= !empty($edit_data['is_promo']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-bold text-danger" for="isPromoCheck">
                                        เปิดโปรโมชั่น
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label small fw-bold">หน่วยนับ</label>
                                <input type="text" name="unit" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_data['unit'] ?? 'ชิ้น') ?>">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label small fw-bold">คงเหลือ (สต็อก)</label>
                                <input type="number" name="stock" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_data['stock'] ?? 0) ?>">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">หมวดหมู่</label>
                            <select name="category_id" class="form-select form-select-sm">
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($edit_data['category_id'] == $cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">ป้ายข้อความพิเศษ (Badge)</label>
                            <input type="text" name="badge_text" class="form-control form-control-sm" placeholder="เช่น ขายดี, Hot, ใหม่" value="<?= htmlspecialchars($edit_data['badge_text'] ?? '') ?>">
                        </div>

                        <!-- ตั้งค่าสินค้าตัวอย่าง -->
                        <div class="p-2.5 rounded border bg-light mb-3">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="is_sample" value="1" id="isSampleCheck" <?= !empty($edit_data['is_sample']) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-bold text-primary" for="isSampleCheck">
                                    <i class="fas fa-box-open me-1"></i> เปิดให้ดู/ขอรับสินค้าตัวอย่าง
                                </label>
                            </div>
                            <input type="text" name="sample_note" class="form-control form-control-sm mt-1" placeholder="เงื่อนไข เช่น ฟรีสำหรับร้านค้า / ดูตัวอย่างหน้าร้าน" value="<?= htmlspecialchars($edit_data['sample_note'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">รูปภาพสินค้า</label>
                            <input type="file" name="image_file" class="form-control form-control-sm" accept="image/*">
                            <?php if(!empty($edit_data['image'])): ?>
                                <div class="mt-2">
                                    <span class="small text-muted">รูปภาพปัจจุบัน:</span><br>
                                    <img src="../<?= htmlspecialchars($edit_data['image']) ?>" width="50" height="50" class="object-fit-cover rounded border mt-1">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-save me-1"></i> บันทึกข้อมูล</button>
                            <?php if(!empty($edit_data['id'])): ?>
                                <a href="products.php" class="btn btn-outline-secondary btn-sm">ยกเลิก</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ตารางแสดงรายการสินค้า + ปุ่มนำเข้า CSV ในหน้าเดียว -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 p-3 bg-white rounded">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h5 class="fw-bold m-0 text-dark"><i class="fas fa-boxes me-2"></i> รายการสินค้าทั้งหมด (<?= number_format($total_records) ?>)</h5>
                        
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="collapse" data-bs-target="#csvImportBox" aria-expanded="false" aria-controls="csvImportBox">
                                <i class="fas fa-file-csv me-1"></i> นำเข้าสินค้า (CSV)
                            </button>
                            <a href="products.php?action=download_template" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-download me-1"></i> เทมเพลต CSV
                            </a>
                        </div>
                    </div>

                    <!-- กล่องนำเข้า CSV แบบพับเก็บได้ -->
                    <div class="collapse mb-3" id="csvImportBox">
                        <div class="p-3 rounded border bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-success small"><i class="fas fa-file-import me-1"></i> นำเข้าสินค้าจากไฟล์ CSV (ตรวจซ้ำทั้งบาร์โค้ดและชื่อสินค้า)</span>
                                <span class="text-muted" style="font-size: 11px;">รองรับคอลัมน์ is_sample และ sample_note</span>
                            </div>
                            <form method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
                                <input type="hidden" name="form_action" value="import_csv">
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">เลือกไฟล์ .csv</label>
                                    <input type="file" name="csv_file" class="form-control form-control-sm" accept=".csv" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">เมื่อพบบาร์โค้ดหรือชื่อซ้ำ</label>
                                    <select name="duplicate_action" class="form-select form-select-sm">
                                        <option value="update" selected>อัปเดตข้อมูลทับ</option>
                                        <option value="skip">ข้ามรายการซ้ำ</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-success btn-sm w-100">
                                        <i class="fas fa-upload me-1"></i> เริ่มนำเข้า
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- แถบค้นหาและกรอง -->
                    <form method="GET" class="d-flex flex-wrap flex-sm-nowrap gap-2 mb-3">
                        <select name="sample" class="form-select form-select-sm" style="max-width: 150px;" onchange="this.form.submit()">
                            <option value="">ทุกประเภท</option>
                            <option value="1" <?= ($filter_sample === '1') ? 'selected' : '' ?>>สินค้าตัวอย่าง</option>
                        </select>
                        <select name="cat" class="form-select form-select-sm" style="max-width: 190px;" onchange="this.form.submit()">
                            <option value="">ทุกหมวดหมู่</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= ($filter_cat == $cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="ค้นหาชื่อ หรือ บาร์โค้ด..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-search"></i></button>
                        <?php if(!empty($search) || !empty($filter_cat) || !empty($filter_sample)): ?>
                            <a href="products.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle small">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">รูป</th>
                                    <th>ชื่อสินค้า / SKU</th>
                                    <th>หมวดหมู่</th>
                                    <th class="text-end">ราคาขาย</th>
                                    <th class="text-center">สถานะ</th>
                                    <th class="text-center">คงเหลือ</th>
                                    <th class="text-end" style="width: 80px;">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($products)): ?>
                                    <tr><td colspan="7" class="text-center py-4 text-muted">ไม่พบข้อมูลสินค้า</td></tr>
                                <?php else: ?>
                                    <?php foreach($products as $p): ?>
                                    <tr>
                                        <td>
                                            <?php if(!empty($p['image'])): ?>
                                                <img src="../<?= htmlspecialchars($p['image']) ?>" width="40" height="40" class="object-fit-cover rounded border">
                                            <?php else: ?>
                                                <div class="bg-light text-center rounded border" style="width: 40px; height: 40px; line-height: 40px;"><i class="fas fa-image text-muted"></i></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($p['title']) ?></div>
                                            <div class="text-muted" style="font-size: 11px;">SKU: <?= htmlspecialchars($p['barcode'] ?: '-') ?></div>
                                        </td>
                                        <td><span class="badge bg-secondary fw-light"><?= htmlspecialchars($p['category_name'] ?? 'ทั่วไป') ?></span></td>
                                        <td class="text-end">
                                            <?php if(!empty($p['promo_price']) && $p['promo_price'] > 0): ?>
                                                <span class="text-danger fw-bold">฿<?= number_format($p['promo_price'], 2) ?></span><br>
                                                <small class="text-muted text-decoration-line-through">฿<?= number_format($p['price'], 2) ?></small>
                                            <?php else: ?>
                                                <span class="fw-bold text-dark">฿<?= number_format($p['price'], 2) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if(!empty($p['is_promo']) && $p['is_promo'] == 1): ?>
                                                <span class="badge bg-danger d-inline-block mb-1">โปรโมชั่น</span>
                                            <?php endif; ?>
                                            <?php if(!empty($p['is_sample']) && $p['is_sample'] == 1): ?>
                                                <span class="badge bg-primary d-inline-block">สินค้าตัวอย่าง</span>
                                            <?php endif; ?>
                                            <?php if(empty($p['is_promo']) && empty($p['is_sample'])): ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= number_format($p['stock']) ?> <?= htmlspecialchars($p['unit'] ?? '') ?></td>
                                        <td class="text-end">
                                            <a href="products.php?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-1" title="แก้ไข"><i class="fas fa-edit"></i></a>
                                            <?php if($admin_role !== 'pricing'): ?>
                                                <a href="products.php?delete=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="return confirm('ยืนยันลบสินค้านี้?')" title="ลบ"><i class="fas fa-trash"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if($total_pages > 1): ?>
                    <nav class="mt-3">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                    <a class="page-link" href="products.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&cat=<?= urlencode($filter_cat) ?>&sample=<?= urlencode($filter_sample) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
