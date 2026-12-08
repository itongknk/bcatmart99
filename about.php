<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - เกี่ยวกับเรา & เครือข่ายธุรกิจ (about.php)
// =========================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// เชื่อมต่อฐานข้อมูล SQLite เพื่อดึงการตั้งค่าเว็บไซต์
$db_file = __DIR__ . '/config/database.sqlite';
$site_settings = [];

try {
    if (file_exists($db_file)) {
        $pdo = new PDO('sqlite:' . $db_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt_set = $pdo->query("SELECT * FROM settings LIMIT 1");
        $site_settings = $stmt_set->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Exception $e) {
    $site_settings = [];
}

$site_name       = !empty($site_settings['site_name']) ? $site_settings['site_name'] : 'บิ๊กแคทมาร์ท ยโสธร';
$site_slogan     = !empty($site_settings['site_slogan']) ? $site_settings['site_slogan'] : 'ศูนย์ค้าส่งและกระจายสินค้า ยกลังราคาส่ง บริการจัดส่งถึงหน้าร้าน';
$site_favicon    = !empty($site_settings['favicon']) ? $site_settings['favicon'] : 'image/cat-favicon.png?v=2';
$site_phone      = !empty($site_settings['phone']) ? $site_settings['phone'] : (!empty($site_settings['site_phone']) ? $site_settings['site_phone'] : '062-201-3861');
$site_address    = !empty($site_settings['address']) ? $site_settings['address'] : '402/6 ถนนวิทยะธำรงค์ ตำบลในเมือง อำเภอเมืองยโสธร จังหวัดยโสธร 35000';
$social_line_url = !empty($site_settings['social_line_url']) ? $site_settings['social_line_url'] : 'https://line.me';

// ข้อมูลเครือข่ายธุรกิจ โซนที่ 1 (แก้ไข 'url' และ 'active_link' ในอนาคตได้ที่นี่จุดเดียว)
$zone1_items = [
    [
        'title'       => 'BC Big Cat',
        'slogan'      => '"ศูนย์ค้าปลีก-ค้าส่งครบวงจร ราคาประหยัด เคียงข้างชุมชน"',
        'desc'        => 'ศูนย์รวมสินค้าอุปโภคบริโภคและเบ็ดเตล็ดรายใหญ่ ให้บริการทั้งผู้บริโภคทั่วไปและร้านค้า พร้อมจัดส่งรวดเร็ว',
        'logo'        => 'image/logo-bigcat.png',
        'icon'        => 'fas fa-store text-primary',
        'border'      => 'border-primary',
        'url'         => 'index.php',
        'active_link' => true,
        'link_text'   => 'เข้าสู่หน้าหลัก'
    ],
    [
        'title'       => 'Big Cat D.C.',
        'slogan'      => '"ศูนย์กระจายสินค้ามาตรฐาน เพื่อพันธมิตรธุรกิจ"',
        'desc'        => 'บริการคลังจัดเก็บสินค้าและศูนย์กระจายสินค้า รองรับการบริหารสต็อกและการรับฝากสินค้าจากเอเจนซี่',
        'logo'        => 'image/Big Cat D.C. Logo.jpg',
        'icon'        => 'fas fa-warehouse text-info',
        'border'      => 'border-info',
        'url'         => 'index.php#quoteSection',
        'active_link' => true,
        'link_text'   => 'ติดต่อขอใบเสนอราคา'
    ],
    [
        'title'       => 'PAM',
        'slogan'      => '"ยกระดับการค้าปลีกสมัยใหม่ กึ่งมินิมาร์ทแบรนด์สุดคุ้ม"',
        'desc'        => 'ขับเคลื่อนและพัฒนาธุรกิจร้านค้าปลีก–ค้าส่งกึ่งมินิมาร์ท ด้วยระบบจัดการร้านค้าที่ทันสมัย',
        'logo'        => 'image/PAM Smart Global Logo.png',
        'icon'        => 'fas fa-shop text-warning',
        'border'      => 'border-warning',
        'url'         => '#', // เผื่อใส่ลิงก์หน้าเพจในอนาคต
        'active_link' => false,
        'link_text'   => 'ดูรายละเอียด'
    ],
    [
        'title'       => 'คุ้มจริง',
        'slogan'      => '"พลิกโฉมโชห่วยท้องถิ่น เติบโตอย่างยั่งยืน"',
        'desc'        => 'โมเดลยกระดับร้านค้าโชห่วยในชุมชนให้มีมาตรฐานและศักยภาพการแข่งขัน เคียงข้างชุมชนกว่า 200 ร้านค้า',
        'logo'        => 'image/S__34897925_0.jpg',
        'icon'        => 'fas fa-tags text-danger',
        'border'      => 'border-danger',
        'url'         => '#', // เผื่อใส่ลิงก์หน้าเพจในอนาคต
        'active_link' => false,
        'link_text'   => 'ดูรายละเอียด'
    ],
];

// ข้อมูลเครือข่ายธุรกิจ โซนที่ 2
$zone2_items = [
    [
        'title'       => 'Yasothon Organic',
        'slogan'      => '"ขับเคลื่อนเกษตรอินทรีย์วิถียั่งยืน สร้างอาชีพให้เยาวชน"',
        'desc'        => 'ศูนย์รวมสินค้าเกษตรอินทรีย์ ข้าวอินทรีย์ และผักปลอดสารพิษ สนับสนุนเกษตรกรท้องถิ่นและส่งต่อสุขภาพดีสู่ชุมชน',
        'logo'        => 'image/19.โลโก้ยโสธรออเเกนิค.jpg',
        'icon'        => 'fas fa-leaf text-success',
        'border'      => 'border-success',
        'url'         => 'csr.php',
        'active_link' => true,
        'link_text'   => 'ดูกิจกรรมเพื่อสังคม'
    ],
    [
        'title'       => 'Smart Young Farmer',
        'slogan'      => '"บ่มเพาะทักษะเกษตรกรรม สู่ผู้ประกอบการรุ่นใหม่"',
        'desc'        => 'โครงการพัฒนาเยาวชนและผู้สร้างอาชีพด้านการเกษตร เรียนรู้ควบคู่กับการสร้างรายได้ที่ยั่งยืน',
        'logo'        => '',
        'icon'        => 'fas fa-users text-danger',
        'border'      => 'border-danger',
        'url'         => '#', // เผื่อใส่ลิงก์หน้าเพจในอนาคต
        'active_link' => false,
        'link_text'   => 'ดูรายละเอียด'
    ],
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เกี่ยวกับเรา & เครือข่ายธุรกิจ | <?= htmlspecialchars($site_name) ?></title>

    <?php if (!empty($site_favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($site_favicon) ?>">
        <link rel="shortcut icon" type="image/png" href="<?= htmlspecialchars($site_favicon) ?>">
    <?php endif; ?>

    <!-- Fonts & Bootstrap 5 -->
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

        .top-bar-nav {
            background-color: var(--primary-color);
            color: #ffffff;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 2px 10px rgba(13, 110, 253, 0.15);
        }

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
            background-color: var(--primary-color);
        }

        /* การ์ดลิงก์พร้อมเอฟเฟกต์ลอยตัว (Hover Float & Tap) */
        .network-card-link {
            display: block;
            height: 100%;
            text-decoration: none;
            color: inherit;
            border-radius: 14px;
            outline: none;
        }

        .network-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 14px;
            height: 100%;
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.25s cubic-bezier(0.22, 1, 0.36, 1),
                        border-color 0.25s ease;
        }

        .network-card-link:hover .network-card,
        .network-card-link:focus-visible .network-card {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px -6px rgba(13, 110, 253, 0.16);
            border-color: rgba(13, 110, 253, 0.35);
        }

        .network-card-link:active .network-card {
            transform: translateY(-2px) scale(0.99);
        }

        .logo-box {
            width: 58px;
            height: 58px;
            min-width: 58px;
            border-radius: 12px;
            background: #f8f9fa;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            overflow: hidden;
            transition: transform 0.25s ease;
        }

        .network-card-link:hover .logo-box {
            transform: scale(1.04);
        }

        [data-theme="dark"] .logo-box {
            background: #282a2c;
        }

        .logo-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .network-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 2px;
        }

        .network-slogan {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 6px;
            line-height: 1.4;
        }

        .network-desc {
            font-size: 0.8rem;
            color: var(--muted-color);
            margin-bottom: 0;
            line-height: 1.5;
        }

        .card-action-hint {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary-color);
            transition: transform 0.2s ease;
        }

        .network-card-link:hover .card-action-hint {
            transform: translateX(3px);
        }

        @media (min-width: 768px) {
            .network-card-inner {
                flex-direction: column !important;
                align-items: flex-start !important;
            }
            .logo-box {
                width: 100%;
                height: 76px;
                margin-bottom: 12px;
            }
            .network-title {
                font-size: 1.05rem;
            }
            .network-slogan {
                font-size: 0.84rem;
            }
            .network-desc {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- แถบด้านบนแบบกะทัดรัด (Sticky) -->
    <div class="top-bar-nav py-2">
        <div class="container d-flex align-items-center justify-content-between gap-2">
            <a href="index.php" class="btn btn-light btn-sm rounded-pill px-3 py-1 fw-bold text-primary text-nowrap" style="font-size: 0.78rem;">
                <i class="fas fa-arrow-left me-1"></i> หน้าแรก
            </a>

            <span class="fw-bold text-truncate small">
                <i class="fas fa-building me-1 text-warning"></i> เกี่ยวกับเรา & เครือข่ายธุรกิจ
            </span>

            <button id="themeToggleBtn" type="button" class="btn btn-sm btn-outline-light rounded-pill px-2 py-1 text-nowrap" style="font-size: 0.72rem;" title="สลับโหมด">
                <i class="fas fa-moon" id="themeIcon"></i>
            </button>
        </div>
    </div>

    <!-- เนื้อหาหลัก -->
    <div class="container flex-grow-1 my-3 px-2 px-md-3">

        <!-- กล่องแนะนำภาพรวม -->
        <div class="card-custom p-3 p-md-4 mb-3">
            <div class="section-title">
                <span><i class="fas fa-store me-1"></i> ภาพรวมองค์กร</span>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1" style="font-size: 0.7rem;">BIG CAT GROUP</span>
            </div>

            <h1 class="h5 fw-bold mb-1"><?= htmlspecialchars($site_name) ?></h1>
            <p class="small mb-2" style="color: var(--muted-color);"><?= htmlspecialchars($site_slogan) ?></p>
            <p class="small mb-3" style="color: var(--muted-color);">
                จากรากฐานคลังสินค้าและศูนย์กระจายสินค้า สู่เครือข่ายธุรกิจค้าปลีก–ค้าส่ง และการพัฒนาท้องถิ่นอย่างครบวงจรในจังหวัดยโสธร
            </p>

            <!-- ปุ่มลัดแนวนอนสำหรับมือถือ -->
            <div class="d-flex flex-row flex-nowrap gap-2">
                <a href="index.php#quoteSection" class="btn btn-primary btn-sm rounded-pill px-3 py-1.5 flex-fill text-nowrap fw-bold" style="font-size: 0.78rem;">
                    <i class="fas fa-file-invoice-dollar me-1"></i> ขอใบเสนอราคา
                </a>
                <a href="csr.php" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1.5 flex-fill text-nowrap fw-bold" style="font-size: 0.78rem;">
                    <i class="fas fa-hands-helping me-1"></i> กิจกรรม CSR
                </a>
            </div>
        </div>

        <!-- โซนที่ 1: ค้าปลีก-ส่ง และโลจิสติกส์ -->
        <div class="card-custom p-3 p-md-4 mb-3">
            <div class="section-title">
                <span><i class="fas fa-boxes-stacked me-1"></i> 01 / ค้าปลีก-ส่ง และโลจิสติกส์</span>
            </div>

            <div class="row g-2 g-md-3">
                <?php foreach ($zone1_items as $item): ?>
                    <?php
                        $hasUrl = !empty($item['url']) && $item['url'] !== '#';
                        $href   = $hasUrl ? htmlspecialchars($item['url']) : 'javascript:void(0);';
                    ?>
                    <div class="col-12 col-md-6 col-lg-3">
                        <a href="<?= $href ?>" class="network-card-link" <?= !$hasUrl ? 'aria-disabled="true"' : '' ?>>
                            <div class="network-card border-top border-3 <?= htmlspecialchars($item['border']) ?>">
                                <div class="d-flex align-items-start gap-3 network-card-inner">
                                    <div class="logo-box">
                                        <?php if (!empty($item['logo'])): ?>
                                            <img src="<?= htmlspecialchars($item['logo']) ?>"
                                                 alt="<?= htmlspecialchars($item['title']) ?> Logo"
                                                 onerror="this.parentElement.innerHTML='<i class=\'<?= htmlspecialchars($item['icon']) ?> fs-4\'></i>'">
                                        <?php else: ?>
                                            <i class="<?= htmlspecialchars($item['icon']) ?> fs-4"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h2 class="network-title"><?= htmlspecialchars($item['title']) ?></h2>
                                        <p class="network-slogan"><?= htmlspecialchars($item['slogan']) ?></p>
                                        <p class="network-desc"><?= htmlspecialchars($item['desc']) ?></p>
                                        <?php if ($hasUrl && !empty($item['active_link'])): ?>
                                            <span class="card-action-hint">
                                                <?= htmlspecialchars($item['link_text'] ?? 'ดูรายละเอียด') ?> <i class="fas fa-arrow-right"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- โซนที่ 2: เกษตรอินทรีย์และการพัฒนาสังคม -->
        <div class="card-custom p-3 p-md-4 mb-3">
            <div class="section-title">
                <span><i class="fas fa-seedling me-1 text-success"></i> 02 / เกษตรอินทรีย์และการพัฒนาสังคม</span>
            </div>

            <div class="row g-2 g-md-3">
                <?php foreach ($zone2_items as $item): ?>
                    <?php
                        $hasUrl = !empty($item['url']) && $item['url'] !== '#';
                        $href   = $hasUrl ? htmlspecialchars($item['url']) : 'javascript:void(0);';
                    ?>
                    <div class="col-12 col-md-6">
                        <a href="<?= $href ?>" class="network-card-link" <?= !$hasUrl ? 'aria-disabled="true"' : '' ?>>
                            <div class="network-card border-top border-3 <?= htmlspecialchars($item['border']) ?>">
                                <div class="d-flex align-items-start gap-3 network-card-inner">
                                    <div class="logo-box">
                                        <?php if (!empty($item['logo'])): ?>
                                            <img src="<?= htmlspecialchars($item['logo']) ?>"
                                                 alt="<?= htmlspecialchars($item['title']) ?> Logo"
                                                 onerror="this.parentElement.innerHTML='<i class=\'<?= htmlspecialchars($item['icon']) ?> fs-4\'></i>'">
                                        <?php else: ?>
                                            <i class="<?= htmlspecialchars($item['icon']) ?> fs-4"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h2 class="network-title"><?= htmlspecialchars($item['title']) ?></h2>
                                        <p class="network-slogan"><?= htmlspecialchars($item['slogan']) ?></p>
                                        <p class="network-desc"><?= htmlspecialchars($item['desc']) ?></p>
                                        <?php if ($hasUrl && !empty($item['active_link'])): ?>
                                            <span class="card-action-hint">
                                                <?= htmlspecialchars($item['link_text'] ?? 'ดูรายละเอียด') ?> <i class="fas fa-arrow-right"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>

    <?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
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
        });
    </script>
</body>
</html>