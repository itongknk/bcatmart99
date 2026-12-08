<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - อัลบั้มภาพกิจกรรม & ร้านค้าในเครือ (galleries.php)
// =========================================================================
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// บังคับตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user_id'])) {
    header("Location: admin/login.php");
    exit();
}

$db_file = '';
$db_candidates = [
    __DIR__ . '/config/database.sqlite',
    __DIR__ . '/database.sqlite'
];
foreach ($db_candidates as $candidate) {
    if (is_file($candidate)) {
        $db_file = $candidate;
        break;
    }
}

$albums = [];
$site_settings = [];

try {
    if ($db_file !== '') {
        $pdo = new PDO('sqlite:' . $db_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        try {
            $site_settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {}
        
        try {
            $albums = $pdo->query("SELECT * FROM hr_albums ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $albums = [];
        }
    }
} catch (Exception $e) {
    $albums = [];
}

$site_name = !empty($site_settings['site_name']) ? $site_settings['site_name'] : 'บริษัท บิ๊กแคท มาร์ท จำกัด';
$site_logo = !empty($site_settings['site_logo']) ? $site_settings['site_logo'] : '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ร้านค้าในเครือ & อัลบั้มภาพกิจกรรม | <?= htmlspecialchars($site_name) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #F8FAFC; font-family: 'Prompt', sans-serif; color: #1E293B; }
        .album-card { transition: transform 0.3s ease, box-shadow 0.3s ease; border: 1px solid #E2E8F0; border-radius: 16px; overflow: hidden; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .album-card:hover { transform: translateY(-4px); box-shadow: 0 12px 25px rgba(3,105,161,0.12); border-color: #0284c7; }
        .album-img-wrapper { height: 220px; background: #F1F5F9; position: relative; overflow: hidden; }
        .album-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .album-card:hover .album-img { transform: scale(1.05); }
        
        .gallery-thumb-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            background: #0f172a;
            height: 140px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s ease-in-out;
        }
        .gallery-thumb-item:hover {
            border-color: #ff8a1f;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }
        .gallery-thumb-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.9;
            transition: opacity 0.2s;
        }
        .gallery-thumb-item:hover img {
            opacity: 1;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <nav class="navbar navbar-expand-lg bg-white shadow-sm sticky-top py-3">
        <div class="container">
            <a class="navbar-brand fw-bold text-dark d-flex align-items-center gap-2 text-decoration-none" href="index.php">
                <?php if (!empty($site_logo)): ?>
                    <img src="<?= htmlspecialchars($site_logo) ?>" alt="Logo" style="width: 40px; height: 40px; object-fit: contain;">
                <?php else: ?>
                    <div style="width: 38px; height: 38px; background: #FF6600; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #FFF;">🐱</div>
                <?php endif; ?>
                <span><?= htmlspecialchars($site_name) ?></span>
            </a>
            <div class="ms-auto">
                <a href="jobs.php" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-bold">
                    <i class="fas fa-arrow-left me-1"></i> กลับหน้าแรก
                </a>
            </div>
        </div>
    </nav>

    <div class="container flex-grow-1 py-5">
        <div class="mb-4">
            <h3 class="fw-bold text-dark"><i class="fas fa-store text-warning me-2"></i> ร้านค้าในเครือ & อัลบั้มภาพกิจกรรมองค์กร</h3>
            <p class="text-muted small">รวมภาพบรรยากาศเครือข่ายร้านค้าพันธมิตร พื้นที่ให้บริการ และกิจกรรมต่างๆ ของกลุ่มบริษัท บิ๊กแคท มาร์ท</p>
        </div>

        <div class="row g-4">
            <?php if (empty($albums)): ?>
                <div class="col-12 text-center text-muted py-5">
                    <i class="fas fa-folder-open fa-3x mb-3 text-secondary"></i>
                    <p class="fw-bold">ยังไม่มีอัลบั้มภาพร้านค้าในระบบ</p>
                    <p class="small text-muted">สามารถเพิ่มอัลบั้มและอัปโหลดภาพร้านค้าในเครือได้จากระบบหลังบ้าน</p>
                </div>
            <?php else: ?>
                <?php foreach ($albums as $alb): 
                    $stmt_cov = $pdo->prepare("SELECT image_path FROM hr_gallery WHERE album_id = ? ORDER BY id ASC LIMIT 1");
                    $stmt_cov->execute([$alb['id']]);
                    $cov = $stmt_cov->fetch(PDO::FETCH_ASSOC);
                    $cover_img = $cov['image_path'] ?? '';
                    
                    $stmt_cnt = $pdo->prepare("SELECT COUNT(*) FROM hr_gallery WHERE album_id = ?");
                    $stmt_cnt->execute([$alb['id']]);
                    $total_img = $stmt_cnt->fetchColumn();
                ?>
                    <div class="col-md-4">
                        <div class="card album-card shadow-sm h-100" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#albumModal<?= $alb['id'] ?>">
                            <div class="album-img-wrapper">
                                <?php if (!empty($cover_img)): ?>
                                    <img src="<?= htmlspecialchars($cover_img) ?>" class="album-img" alt="Cover">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center h-100 text-muted small"><i class="fas fa-image me-1"></i> ไม่มีรูปภาพปก</div>
                                <?php endif; ?>
                                <span class="position-absolute bottom-0 end-0 bg-dark bg-opacity-75 text-white px-3 py-1 small m-2 rounded-pill" style="font-size: 0.75rem;">
                                    <i class="fas fa-images me-1"></i> <?= $total_img ?> รูป
                                </span>
                            </div>
                            <div class="card-body p-3">
                                <h6 class="fw-bold text-dark mb-1 text-truncate"><?= htmlspecialchars($alb['album_title']) ?></h6>
                                <span class="text-muted small" style="font-size: 0.78rem;"><i class="fas fa-map-marker-alt text-danger me-1"></i> บิ๊กแคท มาร์ท & เครือข่ายพันธมิตร</span>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="albumModal<?= $alb['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                            <div class="modal-content bg-white text-dark rounded-4 shadow-lg border-0">
                                <div class="modal-header border-bottom py-3 px-4 bg-light rounded-top-4">
                                    <h5 class="modal-title fs-6 fw-bold text-dark"><i class="fas fa-images text-warning me-2"></i> อัลบั้ม: <?= htmlspecialchars($alb['album_title']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <?php 
                                    $stmt_imgs = $pdo->prepare("SELECT * FROM hr_gallery WHERE album_id = ? ORDER BY id ASC");
                                    $stmt_imgs->execute([$alb['id']]);
                                    $album_images = $stmt_imgs->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    if (empty($album_images)) {
                                        echo '<div class="text-center text-muted py-5"><i class="fas fa-box-open fa-2x mb-2"></i><p>อัลบั้มนี้ยังไม่มีรูปภาพเพิ่มเติม</p></div>';
                                    } else {
                                    ?>
                                        <p class="text-muted small mb-3">คลิกที่รูปภาพเพื่อเปิดดูภาพขนาดเต็ม</p>
                                        <div class="row g-3">
                                            <?php foreach($album_images as $aimg): ?>
                                                <div class="col-6 col-md-4">
                                                    <div class="gallery-thumb-item" data-bs-toggle="modal" data-bs-target="#lightboxModal<?= $aimg['id'] ?>">
                                                        <img src="<?= htmlspecialchars($aimg['image_path']) ?>" alt="Gallery Photo" loading="lazy">
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php } ?>
                                </div>
                                <div class="modal-footer border-top py-3 px-4 bg-light rounded-bottom-4">
                                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($album_images)): ?>
                        <?php foreach($album_images as $aimg): ?>
                            <div class="modal fade" id="lightboxModal<?= $aimg['id'] ?>" tabindex="-1" aria-hidden="true" style="z-index: 1070;">
                                <div class="modal-dialog modal-dialog-centered modal-xl">
                                    <div class="modal-content bg-dark text-white rounded-4 border-0 shadow-lg">
                                        <div class="modal-header border-0 py-2 px-3">
                                            <span class="small text-white-50"><?= htmlspecialchars($alb['album_title']) ?></span>
                                            <button type="button" class="btn-close btn-close-white" data-bs-toggle="modal" data-bs-target="#albumModal<?= $alb['id'] ?>"></button>
                                        </div>
                                        <div class="modal-body text-center p-2">
                                            <img src="<?= htmlspecialchars($aimg['image_path']) ?>" class="img-fluid rounded" style="max-height: 80vh; object-fit: contain;" alt="Full Preview">
                                        </div>
                                        <div class="modal-footer border-0 py-2 justify-content-center">
                                            <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#albumModal<?= $alb['id'] ?>">กลับสู่หน้ารวมอัลบั้ม</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

   <?php include 'footer.php'; ?>
   
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>