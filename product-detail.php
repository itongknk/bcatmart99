<?php
include 'config/db.php';

// ตรวจสอบคอลัมน์สินค้าตัวอย่างเผื่อยังไม่ได้เปิดหน้าแอดมิน
foreach (['is_sample' => 'INTEGER DEFAULT 0', 'sample_note' => 'TEXT'] as $col => $def) {
    try { $pdo->exec("ALTER TABLE products ADD COLUMN $col $def"); } catch (Exception $e) {}
}

// รับค่ารหัสสินค้าเดี่ยวจาก URL (เช่น product-detail.php?id=80)
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ดึงข้อมูลสินค้าหลักพร้อมชื่อหมวดหมู่
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

// ถ้าไม่พบสินค้า
if (!$product) {
    echo "<div class='container my-5 text-center'><h3>ไม่พบสินค้าที่คุณต้องการ</h3><a href='product.php' class='btn btn-success mt-3'>กลับหน้าหมวดหมู่สินค้า</a></div>";
    exit;
}

// ดึงรายการสินค้าอื่นๆ ในหมวดหมู่เดียวกันมาแสดงรวมด้านล่าง
$stmt_group = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? ORDER BY id DESC LIMIT 4");
$stmt_group->execute([$product['category_id'], $product['id']]);
$group_products = $stmt_group->fetchAll() ?: [];

// ดึงข้อมูลการตั้งค่าเว็บไซต์
$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
if (!$settings) {
    $settings = ['site_name' => 'Bigcat Mart', 'phone' => '0986012439', 'line_id' => '@apirakpk'];
}

$isSample = !empty($product['is_sample']) && intval($product['is_sample']) === 1;
$hasPromo = !empty($product['promo_price']) && floatval($product['promo_price']) > 0;
$displayPrice = $hasPromo ? $product['promo_price'] : $product['price'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['title']) ?> - <?= htmlspecialchars($settings['site_name']) ?></title>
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
        .detail-img-box {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            height: 360px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            cursor: zoom-in;
        }
        .detail-img-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: transform 0.25s ease;
        }
        .detail-img-box:hover img {
            transform: scale(1.04);
        }
        .sample-highlight-box {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 1px solid #93c5fd;
            border-radius: 14px;
        }
        .product-card {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .product-card img {
            height: 140px;
            object-fit: contain;
            background: #fff;
            padding: 8px;
        }
    </style>
</head>
<body>
    <header class="bg-white shadow-sm py-3 mb-4 border-bottom">
        <div class="container d-flex justify-content-between align-items-center">
            <h1 class="h5 fw-bold text-primary m-0">
                <a href="index.php" class="text-primary text-decoration-none">
                    <i class="fas fa-store me-1"></i> <?= htmlspecialchars($settings['site_name']) ?>
                </a>
            </h1>
            <a href="product.php?cat=<?= intval($product['category_id']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fas fa-arrow-left me-1"></i> กลับหน้าหมวดหมู่
            </a>
        </div>
    </header>

    <div class="container my-2 flex-grow-1">
        <!-- รายละเอียดสินค้าหลัก -->
        <div class="row bg-white p-3 p-md-4 rounded-4 shadow-sm border mb-4 g-4">
            <div class="col-md-5">
                <?php if (!empty($product['image'])): ?>
                    <div class="detail-img-box" data-bs-toggle="modal" data-bs-target="#productZoomModal" title="คลิกเพื่อขยายภาพสินค้า">
                        <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['title']) ?>">
                    </div>
                    <div class="text-center text-muted small mt-2">
                        <i class="fas fa-search-plus me-1"></i> คลิกที่ภาพเพื่อขยายดูรายละเอียดสินค้า
                    </div>
                <?php else: ?>
                    <div class="bg-light text-center rounded-4 border d-flex align-items-center justify-content-center text-muted" style="height: 360px;">
                        <div>
                            <i class="fas fa-image fa-3x mb-2 d-block"></i>
                            ไม่มีรูปภาพ
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-7 d-flex flex-column justify-content-between">
                <div>
                    <!-- แถบป้ายสถานะ -->
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-secondary"><?= htmlspecialchars($product['category_name'] ?? 'ทั่วไป') ?></span>
                        <?php if ($isSample): ?>
                            <span class="badge bg-primary"><i class="fas fa-box-open me-1"></i> เปิดให้ดู/ขอสินค้าตัวอย่าง</span>
                        <?php endif; ?>
                        <?php if ($hasPromo || !empty($product['is_promo'])): ?>
                            <span class="badge bg-danger">โปรโมชั่นพิเศษ</span>
                        <?php endif; ?>
                        <?php if (!empty($product['badge_text'])): ?>
                            <span class="badge bg-warning text-dark"><?= htmlspecialchars($product['badge_text']) ?></span>
                        <?php endif; ?>
                    </div>

                    <h2 class="fw-bold text-dark mb-1" style="font-size: 1.45rem;"><?= htmlspecialchars($product['title']) ?></h2>
                    <?php if (!empty($product['barcode'])): ?>
                        <div class="text-muted small mb-3">รหัสสินค้า / SKU: <span class="fw-semibold text-dark"><?= htmlspecialchars($product['barcode']) ?></span></div>
                    <?php endif; ?>

                    <!-- ราคาและหน่วยนับ -->
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="d-flex flex-wrap align-items-baseline gap-2">
                            <span class="text-danger fw-bold fs-3">฿<?= number_format($displayPrice, 2) ?></span>
                            <?php if ($hasPromo): ?>
                                <span class="text-muted text-decoration-line-through fs-5">฿<?= number_format($product['price'], 2) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($product['unit'])): ?>
                                <span class="text-muted small">/ <?= htmlspecialchars($product['unit']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-secondary mt-1">
                            <i class="fas fa-cubes me-1 text-primary"></i> สถานะสต็อก:
                            <?php if (intval($product['stock'] ?? 0) > 0): ?>
                                <span class="text-success fw-semibold">พร้อมจำหน่าย (<?= number_format($product['stock']) ?> <?= htmlspecialchars($product['unit'] ?? 'ชิ้น') ?>)</span>
                            <?php else: ?>
                                <span class="text-warning fw-semibold">สอบถามสต็อก / สั่งจองล่วงหน้า</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- กล่องแสดงเงื่อนไขสินค้าตัวอย่าง -->
                    <?php if ($isSample): ?>
                        <div class="sample-highlight-box p-3 mb-3">
                            <div class="fw-bold text-primary mb-1">
                                <i class="fas fa-box-open me-1"></i> สินค้านี้รองรับการดู / ขอรับสินค้าตัวอย่าง
                            </div>
                            <p class="small text-dark mb-0">
                                <?= !empty($product['sample_note'])
                                    ? htmlspecialchars($product['sample_note'])
                                    : 'ลูกค้าธุรกิจ ร้านค้า และผู้ประกอบการ สามารถติดต่อขอรับตัวอย่างหรือนัดดูสินค้าจริงก่อนสั่งซื้อยกลังได้' ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <!-- รายละเอียดสินค้า -->
                    <div class="mb-3">
                        <h6 class="fw-bold text-dark small text-uppercase mb-1">รายละเอียดสินค้า</h6>
                        <p class="text-muted mb-0 lh-base"><?= nl2br(htmlspecialchars($product['description'] ?? 'ไม่มีรายละเอียดเพิ่มเติม')) ?></p>
                    </div>
                </div>

                <!-- ปุ่มดำเนินการ -->
                <div class="mt-3 pt-3 border-top">
                    <div class="row g-2">
                        <div class="<?= $isSample ? 'col-12 col-sm-6' : 'col-12' ?>">
                            <a href="https://line.me/ti/p/~<?= urlencode($settings['line_id'] ?? '') ?>" target="_blank" class="btn btn-success w-100 py-2 fw-bold rounded-pill shadow-sm">
                                <i class="fab fa-line me-1"></i> สั่งซื้อ / สอบถามผ่าน Line
                            </a>
                        </div>
                        <?php if ($isSample): ?>
                            <div class="col-12 col-sm-6">
                                <a href="index.php#quoteSection" class="btn btn-primary w-100 py-2 fw-bold rounded-pill shadow-sm">
                                    <i class="fas fa-file-invoice-dollar me-1"></i> ขอรับตัวอย่าง / ขอใบเสนอราคา
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- สินค้าอื่นๆ ในหมวดหมู่เดียวกัน -->
        <?php if (!empty($group_products)): ?>
            <div class="bg-white p-3 p-md-4 rounded-4 shadow-sm border mb-4">
                <h5 class="fw-bold mb-3"><i class="fas fa-th-large me-2 text-warning"></i> สินค้าอื่นๆ ในหมวด: <?= htmlspecialchars($product['category_name'] ?? 'ทั่วไป') ?></h5>
                <div class="row g-2 g-md-3">
                    <?php foreach ($group_products as $item): 
                        $grpSample = !empty($item['is_sample']) && intval($item['is_sample']) === 1;
                    ?>
                        <div class="col-6 col-md-3">
                            <div class="card h-100 shadow-sm product-card position-relative">
                                <?php if ($grpSample): ?>
                                    <span class="position-absolute top-0 start-0 m-2 badge bg-primary" style="font-size: 10px;">สินค้าตัวอย่าง</span>
                                <?php endif; ?>
                                <img src="<?= htmlspecialchars($item['image'] ?? 'uploads/default.jpg') ?>" class="card-img-top" alt="<?= htmlspecialchars($item['title']) ?>">
                                <div class="card-body p-2 d-flex flex-column justify-content-between">
                                    <h6 class="fw-bold text-dark text-truncate mb-1" style="font-size: 13.5px;"><?= htmlspecialchars($item['title']) ?></h6>
                                    <div>
                                        <?php if (!empty($item['promo_price']) && floatval($item['promo_price']) > 0): ?>
                                            <span class="text-danger fw-bold" style="font-size: 13px;">฿<?= number_format($item['promo_price'], 2) ?></span>
                                        <?php else: ?>
                                            <span class="text-dark fw-bold" style="font-size: 13px;">฿<?= number_format($item['price'], 2) ?></span>
                                        <?php endif; ?>
                                        <a href="product-detail.php?id=<?= $item['id'] ?>" class="btn btn-outline-success btn-sm w-100 mt-2 py-1" style="font-size: 12px;">ดูรายละเอียด</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal ขยายภาพสินค้า -->
    <?php if (!empty($product['image'])): ?>
    <div class="modal fade" id="productZoomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-transparent border-0 text-center position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 p-2 bg-dark rounded-circle" data-bs-dismiss="modal" aria-label="Close" style="z-index: 1080;"></button>
                <div class="modal-body p-0">
                    <img src="<?= htmlspecialchars($product['image']) ?>" class="img-fluid rounded-4 shadow-lg bg-white p-2" style="max-height: 85vh; object-fit: contain;" alt="<?= htmlspecialchars($product['title']) ?>">
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
