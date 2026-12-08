<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - กิจกรรม CSR และความยั่งยืน (csr.php)
// =========================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. เชื่อมต่อฐานข้อมูล SQLite
$db_file = __DIR__ . '/config/database.sqlite';
$active_db = null;
$site_settings = [];
$csr_list = [];
$slug_content = null;

try {
    if (file_exists($db_file)) {
        $active_db = new PDO('sqlite:' . $db_file);
        $active_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        try {
            $stmt_set = $active_db->query("SELECT * FROM settings LIMIT 1");
            $site_settings = $stmt_set->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            $site_settings = [];
        }

        // สร้างตาราง pages อัตโนมัติหากยังไม่มี (รองรับทั้งคอลัมน์ image และ status)
        $active_db->exec("CREATE TABLE IF NOT EXISTS pages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT,
            title TEXT,
            content TEXT,
            image TEXT,
            status TEXT DEFAULT 'published',
            type TEXT
        )");

        // ตรวจจับ Slug สำหรับเปิด Modal รายละเอียด
        $current_slug = trim($_GET['slug'] ?? '');
        if (!empty($current_slug)) {
            $stmt_slug = $active_db->prepare("SELECT * FROM pages WHERE slug = ? AND type = 'csr' LIMIT 1");
            $stmt_slug->execute([$current_slug]);
            $slug_content = $stmt_slug->fetch(PDO::FETCH_ASSOC);
        }

        // ดึงเฉพาะรายการประเภท csr
        $stmt_csr = $active_db->query("SELECT * FROM pages WHERE type = 'csr' ORDER BY id DESC");
        $csr_list = $stmt_csr->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Exception $e) {
    $csr_list = [];
}

// กำหนดค่า Default ให้สอดคล้องกับทุกหน้า
$site_name    = !empty($site_settings['site_name']) ? $site_settings['site_name'] : 'บิ๊กแคทมาร์ท ยโสธร';
$site_slogan  = !empty($site_settings['site_slogan']) ? $site_settings['site_slogan'] : 'ศูนย์ค้าส่งและกระจายสินค้า ยกลังราคาส่ง บริการจัดส่งถึงหน้าร้าน';
$site_favicon = !empty($site_settings['favicon']) ? $site_settings['favicon'] : 'image/cat-favicon.png?v=2';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>กิจกรรม CSR และความยั่งยืน | <?= htmlspecialchars($site_name) ?></title>

    <?php if (!empty($site_favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($site_favicon) ?>">
        <link rel="shortcut icon" type="image/png" href="<?= htmlspecialchars($site_favicon) ?>">
    <?php endif; ?>

    <!-- Fonts & Bootstrap 5 (เข้าชุดกับ index.php และ about.php) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-color: #f4f6f9;
            --card-bg: #ffffff;
            --text-color: #333333;
            --muted-color: #6c757d;
            --border-color: #e3e6f0;
            --primary-color: #0d6efd;
            --success-accent: #198754;
        }

        [data-theme="dark"] {
            --bg-color: #121212;
            --card-bg: #1e1e1e;
            --text-color: #e0e0e0;
            --muted-color: #adb5bd;
            --border-color: #2c2c2c;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Sarabun', sans-serif;
            color: var(--text-color);
            transition: background-color 0.3s, color 0.3s;
            line-height: 1.65;
        }

        /* แถบด้านบนสไตล์เดียวกับหน้าแรกและ about.php */
        .top-bar-nav {
            background-color: var(--primary-color);
            color: #ffffff;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 2px 10px rgba(13, 110, 253, 0.15);
        }

        /* การ์ดหลักสไตล์เดียวกับหน้าแรก */
        .card-custom {
            border: 1px solid var(--border-color);
            border-radius: 16px;
            background: var(--card-bg);
            box-shadow: 0 0.15rem 1.25rem rgba(58, 59, 69, 0.05);
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--primary-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 8px;
            margin-bottom: 14px;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 56px;
            height: 2px;
            background-color: var(--success-accent);
        }

        /* การ์ดกิจกรรม CSR พร้อมเอฟเฟกต์ลอยตัวนุ่มนวล */
        .csr-card-link {
            display: block;
            height: 100%;
            text-decoration: none;
            color: inherit;
            border-radius: 14px;
        }

        .csr-item-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.25s cubic-bezier(0.22, 1, 0.36, 1),
                        border-color 0.25s ease;
        }

        .csr-card-link:hover .csr-item-card {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px -6px rgba(25, 135, 84, 0.16);
            border-color: rgba(25, 135, 84, 0.4);
        }

        .csr-card-link:active .csr-item-card {
            transform: translateY(-2px) scale(0.99);
        }

        .csr-thumb-wrap {
            position: relative;
            height: 175px;
            overflow: hidden;
            background: #e9ecef;
        }

        .csr-thumb-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .csr-card-link:hover .csr-thumb-wrap img {
            transform: scale(1.04);
        }

        .csr-badge-tag {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(25, 135, 84, 0.92);
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            backdrop-filter: blur(4px);
        }

        .csr-card-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 6px;
            line-height: 1.4;
        }

        .csr-card-excerpt {
            font-size: 0.82rem;
            color: var(--muted-color);
            line-height: 1.55;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .csr-read-more {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--success-accent);
            transition: transform 0.2s ease;
        }

        .csr-card-link:hover .csr-read-more {
            transform: translateX(3px);
        }

        /* Modal Content Styling */
        .modal-content-themed {
            background: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
        }

        #csrModalBody {
            max-height: 68vh;
            overflow-y: auto;
            overflow-x: hidden;
            line-height: 1.75;
            font-size: 0.92rem;
        }

        #csrModalBody img {
            max-width: 100% !important;
            height: auto !important;
            border-radius: 10px;
            margin: 8px 0;
        }

        @media (max-width: 576px) {
            .csr-thumb-wrap {
                height: 160px;
            }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- แถบด้านบนแบบกะทัดรัด (Sticky) เข้าชุดกับหน้าแรกและ about.php -->
    <div class="top-bar-nav py-2">
        <div class="container d-flex align-items-center justify-content-between gap-2">
            <a href="index.php" class="btn btn-light btn-sm rounded-pill px-3 py-1 fw-bold text-primary text-nowrap" style="font-size: 0.78rem;">
                <i class="fas fa-arrow-left me-1"></i> หน้าแรก
            </a>

            <span class="fw-bold text-truncate small">
                <i class="fas fa-hands-helping me-1 text-warning"></i> กิจกรรม CSR & ความยั่งยืน
            </span>

            <button id="themeToggleBtn" type="button" class="btn btn-sm btn-outline-light rounded-pill px-2 py-1 text-nowrap" style="font-size: 0.72rem;" title="สลับโหมด">
                <i class="fas fa-moon" id="themeIcon"></i>
            </button>
        </div>
    </div>

    <!-- เนื้อหาหลัก -->
    <div class="container flex-grow-1 my-3 px-2 px-md-3">

        <!-- กล่องแนะนำหัวข้อ CSR -->
        <div class="card-custom p-3 p-md-4 mb-3">
            <div class="section-title">
                <span><i class="fas fa-seedling me-1 text-success"></i> ความรับผิดชอบต่อสังคม</span>
                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-1" style="font-size: 0.7rem;">CSR & SUSTAINABILITY</span>
            </div>

            <h1 class="h5 fw-bold mb-1">กิจกรรมเพื่อสังคมและความยั่งยืนองค์กร</h1>
            <p class="small mb-3" style="color: var(--muted-color);">
                <?= htmlspecialchars($site_name) ?> มุ่งมั่นดำเนินธุรกิจควบคู่กับการพัฒนาสังคม ชุมชน เกษตรอินทรีย์ และสิ่งแวดล้อมในจังหวัดยโสธรอย่างยั่งยืน
            </p>

            <!-- ปุ่มลัดแนวนอน -->
            <div class="d-flex flex-row flex-nowrap gap-2">
                <a href="about.php" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1.5 flex-fill text-nowrap fw-bold" style="font-size: 0.78rem;">
                    <i class="fas fa-building me-1"></i> เกี่ยวกับเรา & เครือข่าย
                </a>
                <a href="index.php#quoteSection" class="btn btn-success btn-sm rounded-pill px-3 py-1.5 flex-fill text-nowrap fw-bold" style="font-size: 0.78rem;">
                    <i class="fas fa-handshake me-1"></i> ร่วมเป็นพันธมิตร
                </a>
            </div>
        </div>

        <!-- รายการกิจกรรม CSR -->
        <div class="card-custom p-3 p-md-4 mb-3">
            <div class="section-title">
                <span><i class="fas fa-images me-1 text-success"></i> โครงการและกิจกรรมทั้งหมด</span>
                <span class="small fw-normal" style="color: var(--muted-color); font-size: 0.78rem;">
                    <?= count($csr_list) ?> รายการ
                </span>
            </div>

            <?php if (!empty($csr_list)): ?>
                <div class="row g-2 g-md-3">
                    <?php foreach ($csr_list as $item): ?>
                        <?php
                            $title_check = $item['title'] ?? '';
                            $db_image    = trim($item['image'] ?? '');

                            // ใช้รูปจากฐานข้อมูลก่อน ถ้าไม่มีจึงใช้รูปสำรองตามหัวข้อ
                            if (!empty($db_image) && file_exists(__DIR__ . '/' . ltrim($db_image, '/'))) {
                                $img_src = $db_image;
                            } elseif (strpos($title_check, 'โซล่าเซลล์') !== false) {
                                $img_src = 'https://images.unsplash.com/photo-1497435334941-8c899ee9e8e9?auto=format&fit=crop&w=600&q=80';
                            } else {
                                $img_src = 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=600&q=80';
                            }

                            $excerpt = trim(strip_tags($item['content'] ?? ''));
                        ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <a href="csr.php?slug=<?= urlencode($item['slug'] ?? '') ?>" class="csr-card-link">
                                <div class="csr-item-card border-top border-3 border-success">
                                    <div class="csr-thumb-wrap">
                                        <span class="csr-badge-tag"><i class="fas fa-leaf me-1"></i> กิจกรรม CSR</span>
                                        <img src="<?= htmlspecialchars($img_src) ?>" alt="<?= htmlspecialchars($title_check) ?>">
                                    </div>
                                    <div class="p-3 d-flex flex-column flex-grow-1">
                                        <h2 class="csr-card-title"><?= htmlspecialchars($title_check) ?></h2>
                                        <p class="csr-card-excerpt flex-grow-1">
                                            <?= htmlspecialchars(mb_substr($excerpt, 0, 130)) ?><?= mb_strlen($excerpt) > 130 ? '...' : '' ?>
                                        </p>
                                        <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="border-color: var(--border-color) !important;">
                                            <span class="csr-read-more">
                                                อ่านรายละเอียด <i class="fas fa-arrow-right"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <div class="mb-2 text-success opacity-75">
                        <i class="fas fa-seedling fa-2x"></i>
                    </div>
                    <h2 class="h6 fw-bold mb-1">ยังไม่มีข้อมูลกิจกรรม CSR ในระบบ</h2>
                    <p class="small mb-0" style="color: var(--muted-color);">สามารถเพิ่มข้อมูลกิจกรรมประเภท csr ผ่านระบบจัดการหลังบ้านได้ทันที</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Modal แสดงรายละเอียดกิจกรรม CSR -->
    <div class="modal fade" id="csrModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content modal-content-themed rounded-4 shadow-lg overflow-hidden">
                <div class="modal-header bg-success text-white py-2 px-3">
                    <h5 class="modal-title fs-6 fw-bold text-truncate pe-2" id="csrModalTitle">
                        <i class="fas fa-hands-helping me-1"></i> รายละเอียดกิจกรรม
                    </h5>
                    <a href="csr.php" class="btn-close btn-close-white" aria-label="Close"></a>
                </div>
                <div class="modal-body p-3 p-md-4" id="csrModalBody"></div>
                <div class="modal-footer py-2 px-3" style="border-color: var(--border-color);">
                    <a href="csr.php" class="btn btn-secondary btn-sm px-4 rounded-pill">ปิดหน้าต่าง</a>
                </div>
            </div>
        </div>
    </div>

    <?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // ซิงก์โหมดมืด/สว่างกับหน้าแรกและ about.php
            const themeToggleBtn = document.getElementById('themeToggleBtn');
            const themeIcon = document.getElementById('themeIcon');
            const savedTheme = localStorage.getItem('theme') || 'light';

            function applyTheme(theme) {
                if (theme === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    if (themeIcon) themeIcon.className = 'fas fa-sun';
                } else {
                    document.documentElement.setAttribute('data-theme', 'light');
                    if (themeIcon) themeIcon.className = 'fas fa-moon';
                }
            }

            applyTheme(savedTheme);

            if (themeToggleBtn) {
                themeToggleBtn.addEventListener('click', function () {
                    const nextTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('theme', nextTheme);
                    applyTheme(nextTheme);
                });
            }

            // เปิด Modal อัตโนมัติเมื่อเปิดผ่าน ?slug=...
            <?php if (!empty($slug_content)): ?>
            const modalTitle = document.getElementById('csrModalTitle');
            const modalBody = document.getElementById('csrModalBody');

            if (modalTitle) modalTitle.innerText = <?= json_encode($slug_content['title'] ?? '', JSON_UNESCAPED_UNICODE) ?>;
            if (modalBody) modalBody.innerHTML = <?= json_encode($slug_content['content'] ?? '', JSON_UNESCAPED_UNICODE) ?>;

            const csrModalEl = document.getElementById('csrModal');
            if (csrModalEl) {
                const myModal = new bootstrap.Modal(csrModalEl);
                myModal.show();

                csrModalEl.addEventListener('hidden.bs.modal', function () {
                    window.location.href = 'csr.php';
                });
            }
            <?php endif; ?>
        });
    </script>
</body>
</html>