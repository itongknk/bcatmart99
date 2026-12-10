<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - HR & Careers Portal (jobs.php)
// =========================================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged']);
$current_tab  = (isset($_GET['tab']) && $_GET['tab'] === 'events') ? 'events' : 'main';

// ค้นหาพาธไฟล์ฐานข้อมูล SQLite
$db_file = '';
$db_candidates = [
    __DIR__ . '/config/database.sqlite',
    __DIR__ . '/database.sqlite',
    __DIR__ . '/../config/database.sqlite',
];
foreach ($db_candidates as $candidate) {
    if (is_file($candidate)) {
        $db_file = $candidate;
        break;
    }
}

$site_settings  = [];
$jobs           = [];
$albums         = [];
$events         = [];
$site_calendars = [];

try {
    if ($db_file !== '') {
        $pdo = new PDO('sqlite:' . $db_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // 1. ดึงตั้งค่าเว็บไซต์
        try {
            $site_settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $site_settings = [];
        }

        // 2. ดึงตำแหน่งงาน
        try {
            $jobs = $pdo->query("SELECT * FROM job_positions ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $jobs = [];
        }

        // 3. ดึงอัลบั้มแกลเลอรี่ (แบ่งตามสิทธิ์ Login)
        try {
            if ($is_logged_in) {
                $albums = $pdo->query("SELECT * FROM hr_albums ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $stmt_alb = $pdo->prepare("SELECT * FROM hr_albums WHERE type = ? ORDER BY id DESC LIMIT 3");
                $stmt_alb->execute(['trade']);
                $albums = $stmt_alb->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Throwable $e) {
            $albums = [];
        }

        // 4. ดึงข้อมูลกิจกรรมจากตาราง hr_events
        try {
            $stmt_ev = $pdo->query("SELECT * FROM hr_events ORDER BY id DESC");
            $events = $stmt_ev->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $events = [];
        }

        // 5. ดึงข้อมูลปฏิทิน Google จากตาราง site_calendars ตามเงื่อนไขการ Login
        try {
            if ($is_logged_in) {
                $stmt_cal = $pdo->query("SELECT * FROM site_calendars WHERE enabled = 1 ORDER BY sort_order ASC, id DESC");
            } else {
                $stmt_cal = $pdo->query("SELECT * FROM site_calendars WHERE enabled = 1 AND (audience = 'public' OR audience IS NULL OR TRIM(audience) = '') ORDER BY sort_order ASC, id DESC");
            }
            $site_calendars = $stmt_cal->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $site_calendars = [];
        }
    }
} catch (Throwable $e) {
    $jobs = [];
    $albums = [];
    $events = [];
    $site_calendars = [];
}

function e_hr($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function resolve_hr_asset(?string $path, array $prefixes = ['', 'image/', 'assets/images/', 'uploads/', 'images/']): string {
    $clean = trim((string)$path);
    if ($clean === '') {
        return '';
    }
    if (preg_match('#^(https?://|/|data:image/)#i', $clean)) {
        if (preg_match('#^https?://#i', $clean) || strpos($clean, '/') === 0) {
            return $clean;
        }
    }
    foreach ($prefixes as $prefix) {
        $candidate = $prefix . ltrim($clean, '/');
        if (is_file(__DIR__ . '/' . $candidate)) {
            return $candidate;
        }
    }
    return '';
}

function safe_hr_doc_url(?string $path): string {
    $clean = trim((string)$path);
    if ($clean === '') {
        return '';
    }
    if (preg_match('#^(https?://|/)#i', $clean)) {
        if (preg_match('#^https?://#i', $clean)) {
            $scheme = strtolower((string)parse_url($clean, PHP_URL_SCHEME));
            return in_array($scheme, ['http', 'https'], true) ? $clean : '';
        }
        return $clean;
    }
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $clean)) {
        return '';
    }
    $candidate = ltrim($clean, '/');
    if (strpos($candidate, '..') !== false) {
        return '';
    }
    return is_file(__DIR__ . '/' . $candidate) ? $candidate : '';
}

function sanitize_google_calendar_embed(?string $raw): string {
    $raw = trim((string)$raw);
    if ($raw === '') {
        return '';
    }
    if (!preg_match('/<iframe\b[^>]*>.*?<\/iframe>/is', $raw, $match)) {
        return '';
    }
    $iframeHtml = $match[0];
    if (!preg_match('/\bsrc\s*=\s*(["\x27])(.*?)\1/is', $iframeHtml, $srcMatch)) {
        return '';
    }
    $src = html_entity_decode(trim($srcMatch[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $parsed = parse_url($src);
    $scheme = strtolower((string)($parsed['scheme'] ?? ''));
    $host   = strtolower((string)($parsed['host'] ?? ''));
    $allowedHosts = ['calendar.google.com', 'www.google.com'];
    if ($scheme !== 'https' || !in_array($host, $allowedHosts, true)) {
        return '';
    }
    $safeSrc = htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<iframe src="' . $safeSrc . '" style="border:0" frameborder="0" scrolling="no" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Google Calendar"></iframe>';
}

$site_name    = !empty($site_settings['site_name']) ? (string)$site_settings['site_name'] : 'บริษัท บิ๊กแคท มาร์ท จำกัด';
$raw_logo     = !empty($site_settings['site_logo']) ? (string)$site_settings['site_logo'] : (!empty($site_settings['logo']) ? (string)$site_settings['logo'] : 'image/logo-bigcat.png');
$site_logo    = resolve_hr_asset($raw_logo);
$raw_favicon  = !empty($site_settings['site_favicon']) ? (string)$site_settings['site_favicon'] : (string)($site_settings['favicon'] ?? '');
$site_favicon = resolve_hr_asset($raw_favicon);

// ตัวกรองตำแหน่งงาน
$selected_dept = trim((string)($_GET['dept'] ?? ''));
$selected_type = trim((string)($_GET['type'] ?? ''));
$search_q      = trim((string)($_GET['q'] ?? ''));
$open_only     = isset($_GET['open_only']) && $_GET['open_only'] === '1';

$departments = [];
$emp_types   = [];
$open_jobs_count = 0;

foreach ($jobs as $j) {
    $d = trim((string)($j['department'] ?? ''));
    if ($d !== '' && !in_array($d, $departments, true)) {
        $departments[] = $d;
    }
    $t = trim((string)($j['employment_type'] ?? ($j['job_type'] ?? '')));
    if ($t !== '' && !in_array($t, $emp_types, true)) {
        $emp_types[] = $t;
    }
    $st = strtolower(trim((string)($j['status'] ?? 'open')));
    if ($st === '' || $st === 'open' || $st === 'เปิดรับ') {
        $open_jobs_count++;
    }
}
sort($departments, SORT_NATURAL | SORT_FLAG_CASE);
sort($emp_types, SORT_NATURAL | SORT_FLAG_CASE);

$filtered_jobs = array_values(array_filter($jobs, static function (array $j) use ($selected_dept, $selected_type, $search_q, $open_only): bool {
    $dept = trim((string)($j['department'] ?? ''));
    $type = trim((string)($j['employment_type'] ?? ($j['job_type'] ?? '')));
    $st   = strtolower(trim((string)($j['status'] ?? 'open')));
    $isOpen = ($st === '' || $st === 'open' || $st === 'เปิดรับ');

    if ($open_only && !$isOpen) {
        return false;
    }
    if ($selected_dept !== '' && mb_strtolower($dept, 'UTF-8') !== mb_strtolower($selected_dept, 'UTF-8')) {
        return false;
    }
    if ($selected_type !== '' && mb_strtolower($type, 'UTF-8') !== mb_strtolower($selected_type, 'UTF-8')) {
        return false;
    }
    if ($search_q !== '') {
        $hay = mb_strtolower(
            implode(' ', [
                (string)($j['title'] ?? ''),
                $dept,
                (string)($j['location'] ?? ''),
                (string)($j['description'] ?? ''),
            ]),
            'UTF-8'
        );
        if (mb_strpos($hay, mb_strtolower($search_q, 'UTF-8'), 0, 'UTF-8') === false) {
            return false;
        }
    }
    return true;
}));

$month = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('n');
$year  = isset($_GET['year']) ? max(1970, min(2100, (int)$_GET['year'])) : (int)date('Y');

$first_day_of_month = mktime(0, 0, 0, $month, 1, $year);
$days_in_month      = (int)date('t', $first_day_of_month);
$day_of_week        = (int)date('w', $first_day_of_month);

$month_names = [
    1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
    5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
    9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
];

$prev_month = $month - 1;
$prev_year  = $year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $month + 1;
$next_year  = $year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR &amp; Careers Portal | <?= e_hr($site_name) ?></title>
    <?php if ($site_favicon !== ''): ?>
        <link rel="icon" href="<?= e_hr($site_favicon) ?>">
        <link rel="shortcut icon" href="<?= e_hr($site_favicon) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bcm-navy-deep: #071933;
            --bcm-navy: #0b254a;
            --bcm-royal: #1d4ed8;
            --bcm-royal-soft: #eff6ff;
            --bcm-surface: #f8fafc;
            --bcm-card: #ffffff;
            --bcm-border: #e2e8f0;
            --bcm-text: #0f172a;
            --bcm-muted: #64748b;
        }

        body {
            background-color: var(--bcm-surface);
            font-family: 'Noto Sans Thai', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--bcm-text);
            line-height: 1.65;
        }

        .hr-hero {
            background:
                radial-gradient(circle at 88% 20%, rgba(56, 189, 248, 0.18), transparent 42%),
                linear-gradient(145deg, var(--bcm-navy-deep) 0%, var(--bcm-navy) 58%, #0e3263 100%);
            color: #ffffff;
            padding: 36px 0 32px;
            border-bottom: 4px solid #2563eb;
        }

        .hr-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #bfdbfe;
            background: rgba(29, 78, 216, 0.28);
            border: 1px solid rgba(147, 197, 253, 0.35);
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        .hr-brand-logo {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            background: #ffffff;
            border: 2px solid rgba(147, 197, 253, 0.5);
        }

        .hr-filter-card {
            background: var(--bcm-card);
            border: 1px solid var(--bcm-border);
            border-radius: 16px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .job-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            border: 1px solid var(--bcm-border);
            border-left: 4px solid var(--bcm-royal);
            border-radius: 16px;
            background: var(--bcm-card);
            overflow: hidden;
        }

        .job-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
            border-color: #93c5fd;
            border-left-color: var(--bcm-royal);
        }

        @media (min-width: 992px) {
            #hrMobileMenu:not(.show) {
                display: none !important;
            }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<header class="bg-white border-bottom sticky-top shadow-sm">
    <div class="container py-2 d-flex align-items-center justify-content-between">
        <a class="d-flex align-items-center gap-2 text-decoration-none text-dark overflow-hidden" href="index.php" title="กลับสู่หน้าแรก">
            <?php if ($site_logo !== ''): ?>
                <img src="<?= e_hr($site_logo) ?>" alt="<?= e_hr($site_name) ?>" class="hr-brand-logo flex-shrink-0">
            <?php else: ?>
                <span class="hr-brand-logo d-inline-flex align-items-center justify-content-center bg-primary text-white flex-shrink-0">
                    <i class="fa-solid fa-briefcase"></i>
                </span>
            <?php endif; ?>
            <div class="text-start overflow-hidden">
                <div class="fw-bold mb-0 text-truncate" style="font-size: 0.92rem;"><?= e_hr($site_name) ?></div>
                <small class="text-secondary d-block text-truncate" style="font-size: 0.72rem;">HR &amp; Careers Portal</small>
            </div>
        </a>

        <nav class="d-none d-lg-flex align-items-center gap-2" aria-label="เมนูหลัก HR">
            <a href="index.php" class="btn btn-sm btn-link text-decoration-none text-dark fw-semibold">หน้าแรก</a>
            <a href="history.php" class="btn btn-sm btn-link text-decoration-none text-dark fw-semibold">เกี่ยวกับเรา</a>
            <a href="jobs.php" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">ตำแหน่งงาน</a>
            <a href="jobs.php?tab=events" class="btn btn-sm btn-link text-decoration-none text-dark fw-semibold">ปฏิทินกิจกรรม</a>
            <a href="galleries.php" class="btn btn-sm btn-link text-decoration-none text-dark fw-semibold">แกลเลอรี่</a>
            <a href="admin/login.php" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">HR Portal</a>
        </nav>

        <button class="btn btn-light rounded-circle d-flex align-items-center justify-content-center shadow-none border text-dark d-lg-none" type="button" id="hrMenuBtn" data-bs-toggle="offcanvas" data-bs-target="#hrMobileMenu" aria-controls="hrMobileMenu" aria-label="เปิดเมนู" style="width: 40px; height: 40px;">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>
</header>

<div class="offcanvas offcanvas-end" tabindex="-1" id="hrMobileMenu" aria-labelledby="hrMobileMenuLabel">
    <div class="offcanvas-header text-white" style="background: linear-gradient(135deg, var(--bcm-navy-deep), var(--bcm-navy));">
        <h5 class="offcanvas-title fw-bold" id="hrMobileMenuLabel" style="font-size: 1rem;">เมนูด่วน HR &amp; ระบบ</h5>
        <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="offcanvas" aria-label="ปิด"></button>
    </div>
    <div class="offcanvas-body">
        <div class="list-group list-group-flush">
            <a href="index.php" class="list-group-item list-group-item-action py-3 fw-semibold">หน้าแรกเว็บไซต์</a>
            <a href="history.php" class="list-group-item list-group-item-action py-3 fw-semibold">เกี่ยวกับเรา &amp; แผนที่สาขา</a>
            <a href="jobs.php" class="list-group-item list-group-item-action py-3 fw-semibold text-primary">ตำแหน่งงานที่เปิดรับ</a>
            <a href="jobs.php?tab=events" class="list-group-item list-group-item-action py-3 fw-semibold">ปฏิทินกิจกรรม</a>
            <a href="galleries.php" class="list-group-item list-group-item-action py-3 fw-semibold">แกลเลอรี่บรรยากาศการทำงาน</a>
            <a href="admin/login.php" class="list-group-item list-group-item-action py-3 fw-semibold text-primary bg-light mt-3 rounded">เข้าสู่ระบบ HR Portal</a>
        </div>
    </div>
</div>

<section class="hr-hero">
    <div class="container">
        <div class="row g-3 align-items-center justify-content-between">
            <div class="col-lg-8">
                <div class="hr-hero-pill">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>CAREERS &amp; PEOPLE</span>
                </div>
                <h1 class="h3 fw-bold mb-2">ร่วมงานกับ <?= e_hr($site_name) ?></h1>
                <p class="text-light opacity-75 small mb-0">
                    ค้นหาตำแหน่งงานที่เหมาะกับคุณ ติดตามกำหนดการกิจกรรม และดูบรรยากาศการทำงานในเครือข่ายค้าส่ง-ค้าปลีก
                </p>
            </div>
            <div class="col-lg-auto d-flex flex-wrap gap-2">
                <a href="jobs.php" class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-briefcase me-1"></i> ตำแหน่งงาน (<?= number_format($open_jobs_count) ?> เปิดรับ)
                </a>
                <a href="jobs.php?tab=events" class="btn btn-outline-light btn-sm rounded-pill px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-calendar-days me-1"></i> ปฏิทินกิจกรรม
                </a>
            </div>
        </div>
    </div>
</section>

<main class="container flex-grow-1 py-4 py-md-5">
    <?php if ($current_tab === 'events'): ?>
        <div class="card border-0 rounded-4 shadow-sm p-4 bg-white mb-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-calendar-alt text-primary fs-4 flex-shrink-0"></i>
                    <h2 class="h5 fw-bold text-dark mb-0">ปฏิทินกิจกรรม &amp; กำหนดการสำคัญ</h2>
                </div>
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-semibold text-nowrap" style="font-size: 0.75rem;">
                    <?= $is_logged_in ? 'โหมดสมาชิก/พนักงาน' : 'ปฏิทินสาธารณะ' ?>
                </span>
            </div>
            <p class="text-muted small mb-0">ตารางกิจกรรม การฝึกอบรม และงานสัมมนาของกลุ่มบริษัท บิ๊กแคท มาร์ท</p>
        </div>

        <?php if (!empty($site_calendars)): ?>
            <div class="row g-3 mb-4">
                <?php foreach ($site_calendars as $cal): ?>
                    <?php $safe_embed = sanitize_google_calendar_embed($cal['embed_code'] ?? ''); ?>
                    <?php if ($safe_embed !== ''): ?>
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                                <h3 class="h6 fw-bold text-primary mb-2">
                                    <i class="fas fa-calendar-check me-2"></i><?= e_hr($cal['title'] ?? 'Google Calendar') ?>
                                </h3>
                                <div class="ratio ratio-16x9 rounded-3 overflow-hidden border">
                                    <?= $safe_embed ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
            <div class="card-header bg-white py-3 px-4 border-0 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <h3 class="h6 fw-bold text-dark mb-0">
                    <i class="fas fa-calendar text-primary me-2"></i>
                    <?= e_hr($month_names[$month] . ' ' . ($year + 543)) ?>
                </h3>
                <div class="btn-group btn-group-sm">
                    <a href="jobs.php?tab=events&amp;month=<?= $prev_month ?>&amp;year=<?= $prev_year ?>" class="btn btn-outline-secondary rounded-start-pill">
                        <i class="fas fa-chevron-left"></i> ก่อนหน้า
                    </a>
                    <a href="jobs.php?tab=events" class="btn btn-outline-secondary">เดือนนี้</a>
                    <a href="jobs.php?tab=events&amp;month=<?= $next_month ?>&amp;year=<?= $next_year ?>" class="btn btn-outline-secondary rounded-end-pill">
                        ถัดไป <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
            </div>
            <div class="card-body p-2 p-md-4">
                <?php $modals_html = ''; ?>
                <table class="table table-bordered text-center align-middle mb-0 w-100" style="table-layout: fixed;">
                    <thead class="table-light">
                        <tr>
                            <th class="text-danger p-1" style="width: 14.28%; font-size: 0.78rem;">อา</th>
                            <th class="p-1" style="width: 14.28%; font-size: 0.78rem;">จ</th>
                            <th class="p-1" style="width: 14.28%; font-size: 0.78rem;">อ</th>
                            <th class="p-1" style="width: 14.28%; font-size: 0.78rem;">พ</th>
                            <th class="p-1" style="width: 14.28%; font-size: 0.78rem;">พฤ</th>
                            <th class="p-1" style="width: 14.28%; font-size: 0.78rem;">ศ</th>
                            <th class="text-primary p-1" style="width: 14.28%; font-size: 0.78rem;">ส</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                        <?php
                        for ($i = 0; $i < $day_of_week; $i++) {
                            echo '<td class="bg-light text-muted p-1" style="height: 65px;"></td>';
                        }

                        $current_day = 1;
                        while ($current_day <= $days_in_month) {
                            if ($day_of_week > 0 && $day_of_week % 7 === 0) {
                                echo '</tr><tr>';
                            }

                            $date_str = sprintf('%04d-%02d-%02d', $year, $month, $current_day);
                            $dayClass = ($day_of_week % 7 === 0) ? 'text-danger' : (($day_of_week % 7 === 6) ? 'text-primary' : '');

                            echo '<td class="p-1" style="height: 70px; vertical-align: top; overflow: hidden;">';
                            echo '<div class="fw-bold ' . $dayClass . '" style="font-size: 0.78rem;">' . $current_day . '</div>';

                            foreach ($events as $ev) {
                                $raw_date = trim((string)($ev['start_at'] ?? ($ev['event_date'] ?? '')));
                                $ev_title = (string)($ev['event_title'] ?? ($ev['title'] ?? 'กิจกรรม'));

                                $ev_date_only = '';
                                if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw_date, $m)) {
                                    $ev_date_only = $m[0];
                                } elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $raw_date, $m)) {
                                    $ev_date_only = $m[3] . '-' . $m[2] . '-' . $m[1];
                                }

                                if ($ev_date_only === $date_str) {
                                    $event_id = (int)($ev['id'] ?? 0);
                                    $ev_desc  = (string)($ev['description'] ?? 'ไม่มีรายละเอียด');
                                    $ev_start = (string)($ev['start_at'] ?? ($ev['event_date'] ?? '-'));
                                    $ev_end   = (string)($ev['end_at'] ?? '-');
                                    $modalId  = 'eventModal' . $event_id . '_' . $current_day;

                                    echo '<button type="button" class="badge bg-primary text-truncate w-100 p-1 mt-1 border-0 text-start shadow-sm" style="font-size: 10px; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#' . e_hr($modalId) . '">';
                                    echo '<i class="fas fa-calendar-day me-1"></i>' . e_hr($ev_title);
                                    echo '</button>';

                                    $modals_html .= '
                                    <div class="modal fade" id="' . e_hr($modalId) . '" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow rounded-4">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title fs-6 fw-bold"><i class="fas fa-info-circle me-2"></i> รายละเอียดกิจกรรม</h5>
                                                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="ปิด"></button>
                                                </div>
                                                <div class="modal-body text-start">
                                                    <h5 class="fw-bold text-dark mb-3">' . e_hr($ev_title) . '</h5>
                                                    <p class="mb-2 small text-muted"><i class="fas fa-clock text-primary me-2"></i> <strong>เวลาเริ่ม:</strong> ' . e_hr($ev_start) . '</p>
                                                    <p class="mb-2 small text-muted"><i class="fas fa-clock text-danger me-2"></i> <strong>เวลาสิ้นสุด:</strong> ' . e_hr($ev_end) . '</p>
                                                    <hr>
                                                    <p class="mb-0 small text-secondary"><strong>รายละเอียด:</strong><br>' . nl2br(e_hr($ev_desc)) . '</p>
                                                </div>
                                                <div class="modal-footer border-0">
                                                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4" data-bs-dismiss="modal">ปิด</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>';
                                }
                            }

                            echo '</td>';
                            $current_day++;
                            $day_of_week++;
                        }

                        while ($day_of_week % 7 !== 0) {
                            echo '<td class="bg-light text-muted p-1" style="height: 65px;"></td>';
                            $day_of_week++;
                        }
                        ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?= $modals_html ?>

    <?php else: ?>
        <!-- ส่วนค้นหาและกรองตำแหน่งงาน -->
        <div class="hr-filter-card p-3 p-md-4 mb-4">
            <form method="get" action="jobs.php" class="row g-2 g-md-3 align-items-end">
                <div class="col-md-4">
                    <label for="jobSearchQ" class="form-label small fw-semibold text-secondary mb-1">ค้นหาตำแหน่งหรือพื้นที่</label>
                    <input type="search" id="jobSearchQ" name="q" value="<?= e_hr($search_q) ?>" class="form-control form-control-sm rounded-pill px-3" placeholder="เช่น พนักงานขาย, คลังสินค้า, ยโสธร...">
                </div>

                <div class="col-sm-6 col-md-3">
                    <label for="jobDeptFilter" class="form-label small fw-semibold text-secondary mb-1">แผนก / สายงาน</label>
                    <select id="jobDeptFilter" name="dept" class="form-select form-select-sm rounded-pill px-3">
                        <option value="">ทุกแผนก / สายงาน</option>
                        <?php foreach ($departments as $deptOption): ?>
                            <option value="<?= e_hr($deptOption) ?>" <?= strcasecmp($selected_dept, $deptOption) === 0 ? 'selected' : '' ?>>
                                <?= e_hr($deptOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!empty($emp_types)): ?>
                    <div class="col-sm-6 col-md-2">
                        <label for="jobTypeFilter" class="form-label small fw-semibold text-secondary mb-1">ประเภทงาน</label>
                        <select id="jobTypeFilter" name="type" class="form-select form-select-sm rounded-pill px-3">
                            <option value="">ทุกประเภท</option>
                            <?php foreach ($emp_types as $typeOption): ?>
                                <option value="<?= e_hr($typeOption) ?>" <?= strcasecmp($selected_type, $typeOption) === 0 ? 'selected' : '' ?>>
                                    <?= e_hr($typeOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-sm-6 col-md-auto">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" value="1" id="openOnlyCheck" name="open_only" <?= $open_only ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold text-secondary" for="openOnlyCheck">
                            เฉพาะที่เปิดรับ
                        </label>
                    </div>
                </div>

                <div class="col-sm-6 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> ค้นหา
                    </button>
                    <?php if ($search_q !== '' || $selected_dept !== '' || $selected_type !== '' || $open_only): ?>
                        <a href="jobs.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">ล้างตัวกรอง</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-bold text-dark mb-0">
                    <i class="fas fa-briefcase text-primary me-2"></i> ตำแหน่งงานที่เปิดรับสมัคร
                </h2>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                    แสดง <?= number_format(count($filtered_jobs)) ?> จาก <?= number_format(count($jobs)) ?> ตำแหน่ง
                </span>
            </div>

            <?php if (empty($filtered_jobs)): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted bg-white">
                    ไม่พบตำแหน่งงานตามเงื่อนไขที่เลือกในขณะนี้
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($filtered_jobs as $job): ?>
                        <?php
                            $jobId     = (int)($job['id'] ?? 0);
                            $jobStatus = strtolower(trim((string)($job['status'] ?? 'open')));
                            $isOpenJob = ($jobStatus === '' || $jobStatus === 'open' || $jobStatus === 'เปิดรับ');
                            $jdUrl     = safe_hr_doc_url($job['file_path'] ?? '');
                            $jobType   = trim((string)($job['employment_type'] ?? ($job['job_type'] ?? '')));
                        ?>
                        <div class="col-md-6">
                            <div class="card job-card shadow-sm p-4 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <h3 class="h6 fw-bold text-dark mb-0"><?= e_hr($job['title'] ?? '-') ?></h3>
                                        <span class="badge rounded-pill <?= $isOpenJob ? 'bg-success' : 'bg-secondary' ?> flex-shrink-0">
                                            <?= $isOpenJob ? 'เปิดรับ' : 'ปิดรับ' ?>
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-2">
                                        <?= e_hr($job['department'] ?? 'ทั่วไป') ?>
                                        <?php if (!empty($job['location'])): ?>
                                            • <?= e_hr($job['location']) ?>
                                        <?php endif; ?>
                                        <?php if ($jobType !== ''): ?>
                                            • <?= e_hr($jobType) ?>
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-muted small mb-3 text-truncate"><?= e_hr($job['description'] ?? '') ?></p>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 pt-2 border-top gap-2">
                                    <span class="text-primary fw-bold small">
                                        รายได้: <?= e_hr(!empty($job['salary']) ? $job['salary'] : 'ตามโครงสร้างบริษัท') ?>
                                    </span>
                                    <div class="d-flex gap-2">
                                        <?php if ($jdUrl !== ''): ?>
                                            <a href="<?= e_hr($jdUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="ดาวน์โหลดไฟล์ JD">
                                                <i class="fas fa-file-pdf"></i> ไฟล์ JD
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($jobId > 0): ?>
                                            <a href="job_detail.php?id=<?= $jobId ?>" class="btn btn-sm btn-primary rounded-pill px-3">ดูรายละเอียด</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold text-dark mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i> ปฏิทินกิจกรรม &amp; กำหนดการสำคัญ</h2>
                <a href="jobs.php?tab=events" class="btn btn-sm btn-outline-primary rounded-pill px-3">ดูปฏิทินทั้งหมด</a>
            </div>
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-center">
                <p class="text-muted small mb-0">
                    <i class="fas fa-calendar-day text-primary me-1"></i>
                    ระบบปฏิทินกิจกรรมของบริษัทเปิดให้บริการแล้ว สามารถกดปุ่ม <strong>ดูปฏิทินทั้งหมด</strong> เพื่อตรวจสอบตารางนัดหมายและกิจกรรมประจำเดือนได้ทันที
                </p>
            </div>
        </div>

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold text-dark mb-0"><i class="fas fa-images text-primary me-2"></i> แกลเลอรี่บรรยากาศการทำงาน &amp; กิจกรรม</h2>
                <a href="galleries.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">ดูอัลบั้มทั้งหมด</a>
            </div>
            <div class="row g-3">
                <?php if (empty($albums)): ?>
                    <div class="col-12 text-center text-muted py-3">ยังไม่มีอัลบั้มภาพในระบบ</div>
                <?php else: ?>
                    <?php foreach ($albums as $alb): ?>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 p-3">
                                <h3 class="h6 fw-bold text-dark mb-1 text-truncate"><?= e_hr($alb['album_title'] ?? '') ?></h3>
                                <span class="text-muted small"><i class="fas fa-images me-1"></i> อัลบั้มภาพกิจกรรมบริษัท</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<button type="button" id="backToTopBtn" class="btn btn-primary text-white rounded-circle shadow-lg position-fixed d-none align-items-center justify-content-center" style="bottom: 25px; left: 25px; z-index: 1050; width: 45px; height: 45px; font-size: 1rem;" title="กลับสู่ด้านบน" aria-label="กลับสู่ด้านบน">
    <i class="fa-solid fa-arrow-up"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.addEventListener('scroll', function () {
        var btn = document.getElementById('backToTopBtn');
        if (!btn) return;
        if (window.pageYOffset > 300) {
            btn.classList.remove('d-none');
            btn.classList.add('d-flex');
        } else {
            btn.classList.remove('d-flex');
            btn.classList.add('d-none');
        }
    });

    document.getElementById('backToTopBtn').addEventListener('click', function () {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
</script>

<?php
if (is_file(__DIR__ . '/includes/footer.php')) {
    include __DIR__ . '/includes/footer.php';
} elseif (is_file(__DIR__ . '/footer.php')) {
    include __DIR__ . '/footer.php';
}
?>
</body>
</html>
