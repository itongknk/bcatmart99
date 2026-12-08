<?php
session_start();
include 'config/db.php';

// 1. ดึงข้อมูลการตั้งค่าเว็บไซต์ (Centralized Settings)
try {
    $settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch() ?: [];
} catch (Exception $e) {
    $settings = [];
}

// กำหนดค่า Default ป้องกันตัวแปรหายหรือไม่มีค่า (ชุดเดียวกับหน้าแรกและ Footer)
$siteName       = $settings['site_name'] ?? 'บิ๊กแคทมาร์ท ยโสธร';
$siteLogo       = $settings['logo'] ?? '';
$siteFavicon    = $settings['favicon'] ?? '';
$phoneNo        = $settings['phone'] ?? ($settings['site_phone'] ?? '');
$lineId         = $settings['line_id'] ?? '';
$addressText    = $settings['address'] ?? ($settings['site_address'] ?? '');
$mapEmbedCode   = $settings['map_embed'] ?? '';
$footerText     = $settings['footer_text'] ?? '';

// 2. ดึงข้อมูลประวัติองค์กร (Timeline) จาก tb_history
$histories = [];
try {
    $stmtHistory = $pdo->query("SELECT id, year_label, title, content FROM tb_history ORDER BY id ASC");
    $histories = $stmtHistory->fetchAll();
} catch (Exception $e) {
    $histories = [];
}

// 3. ดึงข้อมูลบทนำ (ถ้ามีตาราง tb_about_intro)
$aboutIntro = [];
try {
    $aboutIntro = $pdo->query("SELECT * FROM tb_about_intro LIMIT 1")->fetch() ?: [];
} catch (Exception $e) {
    $aboutIntro = [];
}

// 4. ดึงข้อมูลพิกัดร้านค้า / เครือข่าย จาก store_locations
$locations = [];
$locError = null;
try {
    $stmtLoc = $pdo->query("SELECT * FROM store_locations ORDER BY id ASC");
    $rows = $stmtLoc->fetchAll();

    foreach ($rows as $row) {
        if (isset($row['is_active']) && (int)$row['is_active'] === 0) {
            continue;
        }
        if (isset($row['active']) && (int)$row['active'] === 0) {
            continue;
        }

        $name = $row['name'] ?? $row['store_name'] ?? $row['title'] ?? ('จุดที่ตั้ง #' . ($row['id'] ?? ''));
        $type = $row['category'] ?? $row['type'] ?? 'ร้านค้าเครือข่าย';
        $address = $row['address'] ?? '';
        $phone = $row['phone'] ?? '';
        $hours = $row['hours'] ?? '';

        $lat = $row['latitude'] ?? $row['lat'] ?? null;
        $lng = $row['longitude'] ?? $row['lng'] ?? null;

        if ($lat === null || $lng === null || $lat === '' || $lng === '') {
            continue;
        }

        $latStr = trim((string)$lat);
        $lngStr = trim((string)$lng);
        $encLat = urlencode($latStr);
        $encLng = urlencode($lngStr);

        $directionsUrl = $row['map_directions_url']
            ?? $row['maps_url']
            ?? $row['google_map_url']
            ?? $row['url']
            ?? "https://www.google.com/maps/search/?api=1&query={$encLat}%2C{$encLng}";

        $embedUrl = $row['map_embed_url']
            ?? "https://www.google.com/maps?q={$encLat},{$encLng}&hl=th&z=15&output=embed";

        $locations[] = [
            'id'             => $row['id'] ?? '',
            'name'           => (string)$name,
            'type'           => (string)$type,
            'address'        => (string)$address,
            'phone'          => (string)$phone,
            'hours'          => (string)$hours,
            'lat'            => $latStr,
            'lng'            => $lngStr,
            'embed_url'      => (string)$embedUrl,
            'directions_url' => (string)$directionsUrl,
        ];
    }
} catch (Exception $e) {
    $locError = 'ไม่สามารถโหลดข้อมูลพิกัดที่ตั้งได้: ' . $e->getMessage();
}

$defaultLoc = $locations[0] ?? null;

$introTitle = $aboutIntro['title'] ?? $aboutIntro['heading'] ?? 'จุดเริ่มต้นและพัฒนาการของเรา';
$introDesc  = $aboutIntro['description'] ?? $aboutIntro['content'] ?? $aboutIntro['intro'] ?? $aboutIntro['about_text'] ?? '';

// ฟังก์ชันช่วยตรวจสอบพาธไฟล์รูปภาพ/ไอคอนให้แสดงผลได้เสมอ
function resolveAssetUrl(?string $path, array $prefixes = ['', 'assets/images/', 'uploads/', 'images/', 'image/']): string {
    $clean = trim((string)$path);
    if ($clean === '') {
        return '';
    }
    if (preg_match('#^(https?://|/|data:image/)#i', $clean)) {
        return $clean;
    }
    foreach ($prefixes as $prefix) {
        $candidate = $prefix . ltrim($clean, '/');
        if (file_exists(__DIR__ . '/' . $candidate)) {
            return $candidate;
        }
    }
    return $clean;
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$resolvedFavicon = resolveAssetUrl($siteFavicon);
$resolvedLogo    = resolveAssetUrl($siteLogo);
$khumjingLogo    = resolveAssetUrl($settings['khumjing_logo'] ?? 'assets/images/logo-khumjing.png');
$pamLogo         = resolveAssetUrl($settings['pam_logo'] ?? 'assets/images/logo-pam.png');
$organicLogo     = resolveAssetUrl($settings['organic_logo'] ?? 'assets/images/logo-organic.png');
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>เกี่ยวกับเรา &amp; เครือข่ายธุรกิจ - <?= e($siteName) ?></title>

  <?php if ($resolvedFavicon !== ''): ?>
    <link rel="icon" href="<?= e($resolvedFavicon) ?>">
    <link rel="apple-touch-icon" href="<?= e($resolvedFavicon) ?>">
  <?php endif; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --bcm-navy-deep: #071933;
      --bcm-navy: #0b254a;
      --bcm-royal: #1d4ed8;
      --bcm-royal-soft: #eff6ff;
      --bcm-sky: #38bdf8;
      --bcm-surface: #f8fafc;
      --bcm-card: #ffffff;
      --bcm-border: #e2e8f0;
      --bcm-text: #0f172a;
      --bcm-muted: #64748b;
    }

    body {
      font-family: 'Noto Sans Thai', -apple-system, BlinkMacSystemFont, sans-serif;
      background-color: var(--bcm-surface);
      color: var(--bcm-text);
      line-height: 1.65;
    }

    /* Hero โทนเดียวกับ Footer กรมท่า-น้ำเงิน */
    .hero-section {
      position: relative;
      background:
        radial-gradient(circle at 88% 20%, rgba(56, 189, 248, 0.18), transparent 42%),
        linear-gradient(145deg, var(--bcm-navy-deep) 0%, var(--bcm-navy) 58%, #0e3263 100%);
      color: #ffffff;
      padding: 46px 0 42px;
      border-bottom: 4px solid #2563eb;
      overflow: hidden;
    }

    .hero-pill {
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
      margin-bottom: 12px;
    }

    .hero-site-logo {
      height: 46px;
      width: auto;
      max-width: 190px;
      object-fit: contain;
      background: #ffffff;
      padding: 5px 12px;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
    }

    .hero-title {
      font-size: clamp(1.45rem, 2.6vw, 2rem);
      font-weight: 800;
      letter-spacing: -0.02em;
      line-height: 1.25;
      margin-bottom: 8px;
    }

    .hero-quick-nav .btn {
      backdrop-filter: blur(6px);
    }

    /* Section Header */
    .section-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 0.78rem;
      font-weight: 700;
      color: var(--bcm-royal);
      background: var(--bcm-royal-soft);
      border: 1px solid #bfdbfe;
      padding: 4px 12px;
      border-radius: 999px;
      margin-bottom: 8px;
    }

    /* การ์ด 4 โลโก้ธุรกิจหลัก */
    .brand-logo-card {
      background: var(--bcm-card);
      border: 1px solid var(--bcm-border);
      border-radius: 16px;
      padding: 1.25rem 1rem;
      height: 100%;
      text-align: center;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
      transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }

    .brand-logo-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 14px 26px rgba(15, 23, 42, 0.08);
      border-color: #93c5fd;
    }

    .brand-logo-box {
      height: 68px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 0.85rem;
      padding: 6px;
      border-radius: 12px;
      background: #f8fafc;
    }

    .brand-logo-box img {
      max-height: 100%;
      max-width: 100%;
      object-fit: contain;
    }

    /* ไทม์ไลน์ประวัติองค์กร */
    .timeline-grid {
      position: relative;
    }

    .history-card {
      position: relative;
      background: var(--bcm-card);
      border: 1px solid var(--bcm-border);
      border-left: 4px solid var(--bcm-royal);
      border-radius: 16px;
      padding: 1.1rem 1.25rem;
      height: 100%;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
      transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }

    .history-year-badge {
      display: inline-block;
      font-size: 0.75rem;
      font-weight: 700;
      color: var(--bcm-royal);
      background: var(--bcm-royal-soft);
      padding: 2px 10px;
      border-radius: 999px;
      margin-bottom: 4px;
    }

    .history-toggle-btn {
      width: 100%;
      background: transparent;
      border: 0;
      padding: 0;
      text-align: left;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }

    .history-icon-box {
      width: 38px;
      height: 38px;
      border-radius: 11px;
      background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
      color: var(--bcm-royal);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 0.92rem;
      flex-shrink: 0;
    }

    .history-chevron {
      color: var(--bcm-muted);
      font-size: 0.85rem;
      transition: transform 0.2s ease;
      flex-shrink: 0;
    }

    .history-toggle-btn[aria-expanded="true"] .history-chevron {
      transform: rotate(180deg);
    }

    @media (min-width: 768px) {
      .history-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        border-left-color: var(--bcm-royal);
      }
      .history-collapse.collapse {
        display: block !important;
        height: auto !important;
      }
      .history-chevron {
        display: none;
      }
      .history-toggle-btn {
        cursor: default;
      }
    }

    /* การ์ดสรุปเครือข่าย */
    .network-stat-card {
      background: linear-gradient(135deg, #ffffff 0%, #eff6ff 100%);
      border: 1px solid #bfdbfe;
      border-radius: 16px;
      padding: 1.2rem 1.35rem;
      box-shadow: 0 6px 18px rgba(29, 78, 216, 0.06);
    }

    /* รายการสาขาและแผนที่ */
    .khumjing-header-logo {
      height: 40px;
      width: auto;
      max-width: 120px;
      object-fit: contain;
      background: #ffffff;
      border: 1px solid var(--bcm-border);
      border-radius: 10px;
      padding: 4px 8px;
    }

    .branch-logo-thumb {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      object-fit: contain;
      background: #ffffff;
      border: 1px solid var(--bcm-border);
      padding: 2px;
      flex-shrink: 0;
    }

    .branch-list-scroll {
      max-height: 530px;
      overflow-y: auto;
      padding-right: 4px;
    }

    .branch-card {
      background: var(--bcm-card);
      border: 1px solid var(--bcm-border);
      border-radius: 14px !important;
      transition: all 0.18s ease;
    }

    .branch-card:hover {
      border-color: #93c5fd;
      transform: translateX(2px);
    }

    .branch-card.active-branch {
      border-color: var(--bcm-royal);
      background: linear-gradient(90deg, #eff6ff 0%, #ffffff 100%);
      box-shadow: 0 6px 16px rgba(29, 78, 216, 0.12);
    }

    .branch-pin-icon {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      background-color: #f1f5f9;
      color: var(--bcm-royal);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 0.85rem;
      flex-shrink: 0;
    }

    .active-branch .branch-pin-icon {
      background-color: var(--bcm-royal);
      color: #ffffff;
    }

    .map-panel-card {
      background: var(--bcm-card);
      border: 1px solid var(--bcm-border);
      border-radius: 18px;
      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
    }

    .map-frame-wrapper {
      position: relative;
      width: 100%;
      min-height: 430px;
      border-radius: 14px;
      overflow: hidden;
      background: #e2e8f0;
      border: 1px solid var(--bcm-border);
    }

    .map-frame-wrapper iframe {
      width: 100%;
      height: 430px;
      border: 0;
      display: block;
    }

    @media (max-width: 767.98px) {
      .hero-section {
        padding: 30px 0;
      }
      .branch-list-scroll {
        max-height: 260px;
      }
      .map-frame-wrapper,
      .map-frame-wrapper iframe {
        min-height: 300px;
        height: 300px;
      }
    }

    #org-history-section,
    #network-map {
      scroll-margin-top: 84px;
    }
  </style>
</head>
<body>

  <?php
  if (file_exists(__DIR__ . '/includes/navbar.php')) {
      include __DIR__ . '/includes/navbar.php';
  } elseif (file_exists(__DIR__ . '/navbar.php')) {
      include __DIR__ . '/navbar.php';
  }
  ?>

  <!-- ส่วนหัว (Hero) -->
  <header class="hero-section">
    <div class="container">
      <div class="row g-3 align-items-center justify-content-between">
        <div class="col-lg-8">
          <div class="hero-pill">
            <i class="fa-solid fa-building-flag"></i>
            <span>WHOLESALE &amp; RETAIL NETWORK</span>
          </div>

          <?php if ($resolvedLogo !== ''): ?>
            <div class="mb-2">
              <a href="index.php" class="text-decoration-none d-inline-flex align-items-center gap-2">
                <img src="<?= e($resolvedLogo) ?>" alt="<?= e($siteName) ?>" class="hero-site-logo">
              </a>
            </div>
          <?php endif; ?>

          <h1 class="hero-title">เกี่ยวกับเรา &amp; เครือข่ายธุรกิจ</h1>
          <p class="text-light opacity-75 small mb-0" style="max-width: 680px;">
            <?= e($siteName) ?> — ประวัติความเป็นมา พัฒนาการขององค์กร และเครือข่ายร้านค้าพันธมิตรที่พร้อมให้บริการอย่างต่อเนื่อง
          </p>
        </div>

        <div class="col-lg-auto hero-quick-nav d-flex flex-wrap gap-2">
          <a href="#org-history-section" class="btn btn-primary btn-sm rounded-pill px-3 py-2">
            <i class="fa-solid fa-clock-rotate-left me-1"></i> ประวัติองค์กร
          </a>
          <a href="#network-map" class="btn btn-outline-light btn-sm rounded-pill px-3 py-2">
            <i class="fa-solid fa-map-location-dot me-1"></i> แผนที่สาขา
          </a>
          <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill px-3 py-2">
            <i class="fa-solid fa-house me-1"></i> หน้าแรก
          </a>
        </div>
      </div>
    </div>
  </header>

  <main class="py-4 py-md-5">
    <div class="container">

      <!-- ส่วนแสดง 4 โลโก้ธุรกิจหลักในเครือ -->
      <section class="mb-4 mb-md-5">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
          <div>
            <div class="section-eyebrow">
              <i class="fa-solid fa-sitemap"></i> กลุ่มธุรกิจในเครือ
            </div>
            <h2 class="h5 fw-bold mb-0">4 ธุรกิจหลักของเรา</h2>
          </div>
          <span class="small text-secondary">ครบวงจรทั้งค้าปลีก ค้าส่ง และเครือข่ายชุมชน</span>
        </div>

        <div class="row g-3">
          <div class="col-6 col-lg-3">
            <div class="brand-logo-card">
              <div class="brand-logo-box">
                <?php if ($resolvedLogo !== ''): ?>
                  <img src="<?= e($resolvedLogo) ?>" alt="<?= e($siteName) ?>">
                <?php else: ?>
                  <i class="fa-solid fa-store fa-2x text-primary"></i>
                <?php endif; ?>
              </div>
              <h3 class="h6 fw-bold text-dark mb-1" style="font-size: 0.92rem;"><?= e($siteName) ?></h3>
              <p class="text-secondary mb-0" style="font-size: 0.78rem;">ศูนย์ค้าปลีก-ค้าส่งครบวงจร</p>
            </div>
          </div>

          <div class="col-6 col-lg-3">
            <div class="brand-logo-card">
              <div class="brand-logo-box">
                <?php if ($khumjingLogo !== '' && file_exists(__DIR__ . '/' . ltrim($khumjingLogo, '/'))): ?>
                  <img src="<?= e($khumjingLogo) ?>" alt="ร้านค้าเครือข่าย คุ้มจริง">
                <?php else: ?>
                  <i class="fa-solid fa-shop fa-2x text-warning"></i>
                <?php endif; ?>
              </div>
              <h3 class="h6 fw-bold text-dark mb-1" style="font-size: 0.92rem;">ร้านค้าเครือข่าย “คุ้มจริง”</h3>
              <p class="text-secondary mb-0" style="font-size: 0.78rem;">เครือข่ายร้านค้าชุมชนทันสมัย</p>
            </div>
          </div>

          <div class="col-6 col-lg-3">
            <div class="brand-logo-card">
              <div class="brand-logo-box">
                <?php if ($pamLogo !== '' && file_exists(__DIR__ . '/' . ltrim($pamLogo, '/'))): ?>
                  <img src="<?= e($pamLogo) ?>" alt="พีเอเอ็ม สมาร์ท โกลบอล">
                <?php else: ?>
                  <i class="fa-solid fa-truck-fast fa-2x text-info"></i>
                <?php endif; ?>
              </div>
              <h3 class="h6 fw-bold text-dark mb-1" style="font-size: 0.92rem;">พีเอเอ็ม สมาร์ท โกลบอล</h3>
              <p class="text-secondary mb-0" style="font-size: 0.78rem;">จัดจำหน่ายสินค้าอุปโภคบริโภค</p>
            </div>
          </div>

          <div class="col-6 col-lg-3">
            <div class="brand-logo-card">
              <div class="brand-logo-box">
                <?php if ($organicLogo !== '' && file_exists(__DIR__ . '/' . ltrim($organicLogo, '/'))): ?>
                  <img src="<?= e($organicLogo) ?>" alt="ยโสธร ออร์แกนิค">
                <?php else: ?>
                  <i class="fa-solid fa-seedling fa-2x text-success"></i>
                <?php endif; ?>
              </div>
              <h3 class="h6 fw-bold text-dark mb-1" style="font-size: 0.92rem;">ยโสธร ออร์แกนิค</h3>
              <p class="text-secondary mb-0" style="font-size: 0.78rem;">ธุรกิจสินค้าเกษตรอินทรีย์</p>
            </div>
          </div>
        </div>
      </section>

      <!-- ส่วนที่ 1: ประวัติองค์กรแบบบล็อกการ์ด -->
      <section id="org-history-section" class="mb-5">
        <div class="row g-3 g-md-4 align-items-center mb-4">
          <div class="col-lg-8">
            <div class="section-eyebrow">
              <i class="fa-solid fa-building-columns"></i> ประวัติองค์กร
            </div>
            <h2 id="org-history-title" class="h4 fw-bold mb-1"><?= e($introTitle) ?></h2>
            <?php if ($introDesc !== ''): ?>
              <p class="text-secondary small mb-0"><?= nl2br(e($introDesc)) ?></p>
            <?php else: ?>
              <p class="text-secondary small mb-0">
                เส้นทางการเติบโตและการพัฒนาระบบค้าปลีก-ค้าส่ง <span class="d-md-none text-primary">(แตะที่การ์ดเพื่ออ่านรายละเอียด)</span>
              </p>
            <?php endif; ?>
          </div>

          <div class="col-lg-4">
            <div class="network-stat-card d-flex align-items-center justify-content-between gap-3">
              <div>
                <div class="small text-secondary fw-semibold">เครือข่ายที่ครอบคลุม</div>
                <div class="h3 fw-bold text-primary mb-0">
                  <?= number_format(count($locations)) ?> <span class="fs-6 fw-normal text-secondary">สาขา / จุดบริการ</span>
                </div>
              </div>
              <a href="#network-map" class="btn btn-primary btn-sm rounded-pill px-3 py-2 flex-shrink-0">
                <i class="fa-solid fa-map-location-dot me-1"></i> ดูแผนที่
              </a>
            </div>
          </div>
        </div>

        <?php if (!empty($histories)): ?>
          <div class="row g-3 g-md-4 timeline-grid">
            <?php foreach ($histories as $index => $item): ?>
              <?php
                $collapseId = 'historyBody_' . ($item['id'] ?? $index);
                $isFirst = ($index === 0);
              ?>
              <div class="col-12 col-md-6">
                <article class="history-card">
                  <button
                    type="button"
                    class="history-toggle-btn"
                    data-bs-toggle="collapse"
                    data-bs-target="#<?= e($collapseId) ?>"
                    aria-expanded="<?= $isFirst ? 'true' : 'false' ?>"
                    aria-controls="<?= e($collapseId) ?>"
                  >
                    <div class="d-flex align-items-center gap-3 min-w-0">
                      <span class="history-icon-box">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                      </span>
                      <div class="min-w-0">
                        <?php if (!empty($item['year_label'])): ?>
                          <span class="history-year-badge"><?= e($item['year_label']) ?></span>
                        <?php endif; ?>
                        <h3 class="h6 fw-bold text-dark mb-0 text-truncate"><?= e($item['title'] ?? '') ?></h3>
                      </div>
                    </div>
                    <i class="fa-solid fa-chevron-down history-chevron"></i>
                  </button>

                  <?php if (!empty($item['content'])): ?>
                    <div id="<?= e($collapseId) ?>" class="collapse history-collapse <?= $isFirst ? 'show' : '' ?>">
                      <p class="text-secondary small mb-0 mt-3 pt-2 border-top lh-base">
                        <?= nl2br(e($item['content'])) ?>
                      </p>
                    </div>
                  <?php endif; ?>
                </article>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="alert alert-light border rounded-4">ยังไม่มีข้อมูลประวัติในตาราง tb_history</div>
        <?php endif; ?>
      </section>

      <hr class="my-4 my-md-5">

      <!-- ส่วนที่ 2: เครือข่ายสาขา / ร้านค้าจาก store_locations -->
      <section id="network-map">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3 mb-md-4">
          <div class="d-flex align-items-start gap-2">
            <?php if ($khumjingLogo !== '' && file_exists(__DIR__ . '/' . ltrim($khumjingLogo, '/'))): ?>
              <img src="<?= e($khumjingLogo) ?>" alt="โลโก้คุ้มจริง" class="khumjing-header-logo mt-1">
            <?php endif; ?>
            <div>
              <div class="section-eyebrow">
                <i class="fa-solid fa-store"></i> เครือข่าย &amp; พิกัดที่ตั้ง
              </div>
              <h2 class="h4 fw-bold mb-1">เครือข่ายร้านค้าและแผนที่ที่ตั้ง</h2>
              <p class="text-secondary small mb-0">เลือกร้านค้าหรือสาขาเพื่อดูพิกัดบนแผนที่หรือเปิดเส้นทางนำทาง</p>
            </div>
          </div>

          <div style="min-width: 260px; flex-grow: 1; max-width: 340px;">
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
              <input
                type="search"
                id="branchSearch"
                class="form-control border-start-0 rounded-end-pill pe-3"
                placeholder="ค้นหาชื่อร้านค้า / สาขา..."
                aria-label="ค้นหาชื่อร้านค้าหรือสาขา"
              >
            </div>
          </div>
        </div>

        <?php if (!empty($locError)): ?>
          <div class="alert alert-warning rounded-4"><?= e($locError) ?></div>
        <?php elseif (empty($locations)): ?>
          <div class="alert alert-info rounded-4">ไม่พบข้อมูลพิกัดที่ตั้งในตาราง store_locations</div>
        <?php else: ?>
          <div class="row g-3 g-md-4">
            <!-- รายการร้านค้า / สาขา -->
            <div class="col-lg-5">
              <div class="d-flex flex-column gap-2 branch-list-scroll" id="branchList">
                <?php foreach ($locations as $index => $loc): ?>
                  <?php
                    $isFirst = ($index === 0);
                    $isKhumjing = (mb_strpos($loc['name'], 'คุ้มจริง', 0, 'UTF-8') !== false);
                    $hasKhumjingFile = ($khumjingLogo !== '' && file_exists(__DIR__ . '/' . ltrim($khumjingLogo, '/')));
                  ?>
                  <div
                    class="card branch-card p-2 p-md-3 <?= $isFirst ? 'active-branch' : '' ?>"
                    role="button"
                    tabindex="0"
                    data-search="<?= e(mb_strtolower($loc['name'] . ' ' . $loc['address'] . ' ' . $loc['type'], 'UTF-8')) ?>"
                    data-name="<?= e($loc['name']) ?>"
                    data-type="<?= e($loc['type']) ?>"
                    data-address="<?= e($loc['address']) ?>"
                    data-phone="<?= e($loc['phone']) ?>"
                    data-hours="<?= e($loc['hours']) ?>"
                    data-coords="<?= e($loc['lat'] . ', ' . $loc['lng']) ?>"
                    data-embed="<?= e($loc['embed_url']) ?>"
                    data-directions="<?= e($loc['directions_url']) ?>"
                  >
                    <div class="d-flex align-items-center justify-content-between gap-2">
                      <div class="d-flex align-items-center gap-2 min-w-0">
                        <?php if ($isKhumjing && $hasKhumjingFile): ?>
                          <img src="<?= e($khumjingLogo) ?>" alt="คุ้มจริง" class="branch-logo-thumb">
                        <?php else: ?>
                          <span class="branch-pin-icon">
                            <i class="fa-solid fa-location-dot"></i>
                          </span>
                        <?php endif; ?>
                        <div class="min-w-0">
                          <h3 class="h6 fw-bold mb-0 text-truncate" style="font-size: 0.92rem;"><?= e($loc['name']) ?></h3>
                          <div class="text-muted text-truncate" style="font-size: 0.76rem;">
                            <?= $loc['address'] !== '' ? e($loc['address']) : e($loc['lat'] . ', ' . $loc['lng']) ?>
                          </div>
                        </div>
                      </div>
                      <span class="badge bg-light border text-secondary rounded-pill flex-shrink-0" style="font-size: 0.7rem;">
                        <?= e($loc['type']) ?>
                      </span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div id="noSearchResult" class="alert alert-light border mt-2 d-none small rounded-3">
                ไม่พบร้านค้าที่ตรงกับคำค้นหา
              </div>
            </div>

            <!-- แผนที่และปุ่มนำทาง -->
            <div class="col-lg-7">
              <div class="map-panel-card p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                  <div class="min-w-0">
                    <h3 class="h5 fw-bold mb-1" id="selectedBranchName"><?= e($defaultLoc['name']) ?></h3>
                    <p class="small text-secondary mb-0" id="selectedBranchMeta">
                      <?= e($defaultLoc['type']) ?> • พิกัด <?= e($defaultLoc['lat']) ?>, <?= e($defaultLoc['lng']) ?>
                    </p>
                  </div>
                  <a
                    id="directionsBtn"
                    href="<?= e($defaultLoc['directions_url']) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold"
                  >
                    <i class="fa-solid fa-diamond-turn-right me-1"></i> เปิดนำทางใน Google Maps
                  </a>
                </div>

                <div class="map-frame-wrapper">
                  <iframe
                    id="branchMapFrame"
                    src="<?= e($defaultLoc['embed_url']) ?>"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    title="แผนที่ที่ตั้งร้านค้า"
                  ></iframe>
                </div>

                <div class="small text-muted mt-3" id="selectedBranchExtra">
                  <?php
                    $initExtra = [];
                    if ($defaultLoc['address'] !== '') $initExtra[] = 'ที่อยู่: ' . $defaultLoc['address'];
                    if ($defaultLoc['phone'] !== '') $initExtra[] = 'โทร: ' . $defaultLoc['phone'];
                    if ($defaultLoc['hours'] !== '') $initExtra[] = 'เวลาทำการ: ' . $defaultLoc['hours'];
                    echo e(implode(' | ', $initExtra));
                  ?>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </section>

    </div>
  </main>

  <?php
  if (file_exists(__DIR__ . '/includes/footer.php')) {
      include __DIR__ . '/includes/footer.php';
  } elseif (file_exists(__DIR__ . '/footer.php')) {
      include __DIR__ . '/footer.php';
  }
  ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      const cards = document.querySelectorAll('.branch-card');
      const iframe = document.getElementById('branchMapFrame');
      const nameEl = document.getElementById('selectedBranchName');
      const metaEl = document.getElementById('selectedBranchMeta');
      const extraEl = document.getElementById('selectedBranchExtra');
      const dirBtn = document.getElementById('directionsBtn');
      const searchInput = document.getElementById('branchSearch');
      const noResultEl = document.getElementById('noSearchResult');

      if (!cards.length || !iframe) return;

      function selectBranch(card) {
        cards.forEach(c => c.classList.remove('active-branch'));
        card.classList.add('active-branch');

        const { name, type, address, phone, hours, coords, embed, directions } = card.dataset;
        if (nameEl && name) nameEl.textContent = name;
        if (metaEl) {
          const parts = [type, coords ? `พิกัด ${coords}` : ''].filter(Boolean);
          metaEl.textContent = parts.join(' • ');
        }
        if (extraEl) {
          const infoParts = [];
          if (address) infoParts.push(`ที่อยู่: ${address}`);
          if (phone) infoParts.push(`โทร: ${phone}`);
          if (hours) infoParts.push(`เวลาทำการ: ${hours}`);
          extraEl.textContent = infoParts.join(' | ');
        }
        if (embed) iframe.src = embed;
        if (dirBtn && directions) dirBtn.href = directions;

        if (window.innerWidth < 992) {
          iframe.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      }

      cards.forEach(card => {
        card.addEventListener('click', () => selectBranch(card));
        card.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            selectBranch(card);
          }
        });
      });

      if (searchInput) {
        searchInput.addEventListener('input', () => {
          const q = searchInput.value.trim().toLowerCase();
          let visibleCount = 0;

          cards.forEach(card => {
            const hay = (card.dataset.search || '').toLowerCase();
            const matched = !q || hay.includes(q);
            card.classList.toggle('d-none', !matched);
            if (matched) visibleCount++;
          });

          if (noResultEl) {
            noResultEl.classList.toggle('d-none', visibleCount > 0);
          }
        });
      }
    })();
  </script>
</body>
</html>
