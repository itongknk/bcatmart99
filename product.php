<?php
include 'config/db.php';

// ป้องกันกรณีเปิดหน้าร้านก่อนเข้าหน้าแอดมิน: ตรวจสอบคอลัมน์สินค้าตัวอย่างให้พร้อม
foreach (['is_sample' => 'INTEGER DEFAULT 0', 'sample_note' => 'TEXT'] as $col => $def) {
    try { $pdo->exec("ALTER TABLE products ADD COLUMN $col $def"); } catch (Exception $e) {}
}

// รับค่ารหัสหมวดหมู่ และตัวกรองสินค้าตัวอย่างจาก URL
$category_id = isset($_GET['cat']) ? intval($_GET['cat']) : 0;
$only_sample = (isset($_GET['sample']) && $_GET['sample'] == '1') ? 1 : 0;

// รับค่าหมายเลขหน้าปัจจุบัน (Pagination)
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;

$limit = 12;
$offset = ($page - 1) * $limit;

// ดึงชื่อหมวดหมู่ปัจจุบันมาแสดงหัวข้อ
$category_name = $only_sample ? "สินค้าตัวอย่างทั้งหมด" : "สินค้าทั้งหมด";
if ($category_id > 0) {
    $stmt_cat = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt_cat->execute([$category_id]);
    $cat_data = $stmt_cat->fetch();
    if ($cat_data) {
        $category_name = $cat_data['name'] . ($only_sample ? " (สินค้าตัวอย่าง)" : "");
    }
}

// 1. นับจำนวนสินค้าทั้งหมดตามเงื่อนไข
$sql_count = "SELECT COUNT(*) FROM products WHERE 1=1";
$params_count = [];
if ($category_id > 0) {
    $sql_count .= " AND category_id = ?";
    $params_count[] = $category_id;
}
if ($only_sample === 1) {
    $sql_count .= " AND is_sample = 1";
}
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params_count);
$total_products = $stmt_count->fetchColumn();
$total_pages = ceil($total_products / $limit);

// นับจำนวนสินค้าตัวอย่างทั้งหมดสำหรับแสดงบนปุ่มตัวกรอง
$sample_count = 0;
try {
    $sample_count = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_sample = 1")->fetchColumn();
} catch (Exception $e) {}

// 2. ดึงรายการสินค้าเฉพาะหน้าปัจจุบัน
$sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($category_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
}
if ($only_sample === 1) {
    $sql .= " AND p.is_sample = 1";
}

$sql .= " ORDER BY p.id DESC LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);

$param_index = 1;
foreach ($params as $val) {
    $stmt->bindValue($param_index++, $val, PDO::PARAM_INT);
}
$stmt->bindValue($param_index++, $limit, PDO::PARAM_INT);
$stmt->bindValue($param_index++, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll() ?: [];

// ดึงรายการหมวดหมู่ทั้งหมด
$categories_list = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll() ?: [];

// ดึงการตั้งค่าเว็บไซต์
$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
if (!$settings) {
    $settings = ['site_name' => 'Bigcat Mart', 'phone' => '0986012439', 'line_id' => '@apirakpk'];
}

// Helper สร้าง URL คงค่าตัวกรอง
function buildProductUrl($catId, $sampleFlag, $pageNum = 1) {
    $q = [];
    if ($catId > 0) $q['cat'] = $catId;
    if ($sampleFlag === 1) $q['sample'] = 1;
    if ($pageNum > 1) $q['page'] = $pageNum;
    return 'product.php' . (!empty($q) ? '?' . http_build_query($q) : '');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($category_name) ?> - <?= htmlspecialchars($settings['site_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Sarabun', sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .product-card {
            overflow: hidden;
            position: relative;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .product-card:hover {
            transform: none !important;
            box-shadow: 0 10px 24px rgba(13, 110, 253, 0.14) !important;
            border-color: #0d6efd !important;
            z-index: 10;
        }
        .product-img-wrapper {
            overflow: hidden;
            position: relative;
            background-color: #fff;
            height: 160px;
            border-bottom: 1px solid #f1f5f9;
        }
        .product-img-wrapper img {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
            object-position: center !important;
            transition: transform 0.3s ease-in-out;
        }
        .product-card:hover .product-img-wrapper img {
            transform: scale(1.08);
        }
        .badge-stack-left {
            position: absolute;
            top: 8px;
            left: 8px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            z-index: 2;
        }
        .sample-chip {
            font-size: 11px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 2px 6px;
        }
    </style>
</head>
<body>
    <header class="bg-white shadow-sm py-3 mb-3 border-bottom">
        <div class="container d-flex justify-content-between align-items-center">
            <h1 class="h5 fw-bold text-primary m-0">
                <a href="index.php" class="text-primary text-decoration-none">
                    <i class="fas fa-store me-1"></i> <?= htmlspecialchars($settings['site_name']) ?>
                </a>
            </h1>
            <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3"><i class="fas fa-home me-1"></i> หน้าแรก</a>
        </div>
    </header>

    <div class="container my-2 flex-grow-1">
        <!-- หัวข้อหมวดหมู่ + สวิตช์สลับโหมดสินค้าตัวอย่าง -->
        <div class="bg-white p-3 rounded-4 shadow-sm border mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h3 class="fw-bold text-dark m-0" style="font-size: 1.08rem;">
                    <i class="fas fa-folder-open me-2 text-warning"></i> <?= htmlspecialchars($category_name) ?>
                </h3>
                <span class="text-muted small">พบทั้งหมด <?= number_format($total_products) ?> รายการ</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="<?= buildProductUrl($category_id, 0, 1) ?>"
                   class="btn btn-sm rounded-pill px-3 fw-semibold <?= ($only_sample === 0) ? 'btn-dark' : 'btn-outline-secondary' ?>">
                    สินค้าทั้งหมด
                </a>
                <a href="<?= buildProductUrl($category_id, 1, 1) ?>"
                   class="btn btn-sm rounded-pill px-3 fw-semibold <?= ($only_sample === 1) ? 'btn-primary' : 'btn-outline-primary' ?>">
                    <i class="fas fa-box-open me-1"></i> สินค้าตัวอย่าง
                    <?php if ($sample_count > 0): ?>
                        <span class="badge <?= ($only_sample === 1) ? 'bg-white text-primary' : 'bg-primary text-white' ?> ms-1"><?= $sample_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>

        <!-- แถบเลือกหมวดหมู่ย่อย (เลื่อนแนวนอน) -->
        <div class="d-flex overflow-auto gap-2 py-1 mb-3" style="white-space: nowrap; scrollbar-width: none;">
            <a href="<?= buildProductUrl(0, $only_sample, 1) ?>" class="btn <?= ($category_id == 0) ? 'btn-success' : 'btn-white bg-white border text-secondary' ?> btn-sm rounded-pill px-3">ทุกหมวดหมู่</a>
            <?php foreach ($categories_list as $cat): ?>
                <a href="<?= buildProductUrl($cat['id'], $only_sample, 1) ?>" class="btn <?= ($category_id == $cat['id']) ? 'btn-success' : 'btn-white bg-white border text-secondary' ?> btn-sm rounded-pill px-3">
                    <?= htmlspecialchars($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- แสดงรายการสินค้า -->
        <div class="row g-2 g-md-3">
            <?php if (empty($products)): ?>
                <div class="col-12 text-center py-5 bg-white rounded-4 shadow-sm border text-muted">
                    <i class="fas fa-box-open fa-3x mb-3 text-secondary"></i>
                    <p class="mb-2">ไม่พบรายการสินค้าในเงื่อนไขที่เลือก</p>
                    <?php if ($only_sample === 1): ?>
                        <a href="<?= buildProductUrl($category_id, 0, 1) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">ดูสินค้าทั้งหมดในหมวดนี้</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($products as $item): 
                    $isSample = !empty($item['is_sample']) && intval($item['is_sample']) === 1;
                    $hasPromo = (!empty($item['is_promo']) && intval($item['is_promo']) === 1) || (!empty($item['promo_price']) && floatval($item['promo_price']) > 0);
                ?>
                    <div class="col-6 col-md-3">
                        <div class="card h-100 shadow-sm bg-white product-card">
                            <div class="product-img-wrapper">
                                <img src="<?= htmlspecialchars($item['image'] ?? 'uploads/default.jpg') ?>" alt="<?= htmlspecialchars($item['title']) ?>">
                                <div class="badge-stack-left">
                                    <?php if ($isSample): ?>
                                        <span class="badge bg-primary shadow-sm" style="font-size: 10px;">
                                            <i class="fas fa-box-open me-1"></i> สินค้าตัวอย่าง
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($hasPromo): ?>
                                        <span class="badge bg-danger shadow-sm" style="font-size: 10px;">ลดราคา</span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['badge_text'])): ?>
                                        <span class="badge bg-warning text-dark shadow-sm" style="font-size: 10px;"><?= htmlspecialchars($item['badge_text']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column justify-content-between p-2 p-md-3">
                                <div>
                                    <?php if (!empty($item['category_name'])): ?>
                                        <div class="text-muted mb-1 text-truncate" style="font-size: 11px;"><?= htmlspecialchars($item['category_name']) ?></div>
                                    <?php endif; ?>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 13.5px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.4em;">
                                        <?= htmlspecialchars($item['title']) ?>
                                    </h6>
                                    <?php if ($isSample && !empty($item['sample_note'])): ?>
                                        <div class="sample-chip text-truncate mb-2" title="<?= htmlspecialchars($item['sample_note']) ?>">
                                            <i class="fas fa-check-circle me-1"></i><?= htmlspecialchars($item['sample_note']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="pt-1">
                                    <div class="mb-2">
                                        <?php if (!empty($item['promo_price']) && floatval($item['promo_price']) > 0): ?>
                                            <span class="text-danger fw-bold" style="font-size: 14px;">฿<?= number_format($item['promo_price'], 2) ?></span>
                                            <span class="text-muted text-decoration-line-through ms-1" style="font-size: 11px;">฿<?= number_format($item['price'], 2) ?></span>
                                        <?php else: ?>
                                            <span class="text-dark fw-bold" style="font-size: 14px;">฿<?= number_format($item['price'], 2) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($item['unit'])): ?>
                                            <span class="text-muted" style="font-size: 11px;">/ <?= htmlspecialchars($item['unit']) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($isSample): ?>
                                        <div class="d-grid gap-1">
                                            <a href="product-detail.php?id=<?= $item['id'] ?>" class="btn btn-primary btn-sm py-1 fw-semibold" style="font-size: 11.5px;">
                                                <i class="fas fa-eye me-1"></i> ดูรายละเอียด / ขอตัวอย่าง
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <a href="product-detail.php?id=<?= $item['id'] ?>" class="btn btn-outline-success btn-sm w-100 py-1 fw-semibold" style="font-size: 11.5px;">ดูรายละเอียด</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- ระบบเปลี่ยนหน้า (Pagination) -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-4 mb-5">
                <ul class="pagination justify-content-center align-items-center">
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link rounded-start-pill px-3" href="<?= buildProductUrl($category_id, $only_sample, $page - 1) ?>">
                            <i class="fas fa-chevron-left me-1"></i> ก่อนหน้า
                        </a>
                    </li>
                    <li class="page-item disabled px-3">
                        <span class="page-link border-0 bg-transparent text-dark fw-bold" style="font-size: 13px;">
                            หน้า <?= $page ?> / <?= $total_pages ?>
                        </span>
                    </li>
                    <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                        <a class="page-link rounded-end-pill px-3" href="<?= buildProductUrl($category_id, $only_sample, $page + 1) ?>">
                            ถัดไป <i class="fas fa-chevron-right ms-1"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
