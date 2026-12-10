<?php
// Big Cat Mart Footer — dynamic sitemap, social links, quick map links, cookie notice
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Reuse the connection created by index.php; otherwise try the site's SQLite file.
$footerDb = $footerDb ?? [];
$footerDb = $active_db ?? ($pdo ?? null);
if (!$footerDb instanceof PDO) {
    $dbPath = __DIR__ . '/config/database.sqlite';
    if (is_file($dbPath)) {
        try {
            $footerDb = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (Throwable $e) { $footerDb = null; }
    }
}

$footerSettings = [];
$footerParents = [];
$footerChildren = [];
$footerPages = [];
$footerMenuUrls = [];
if ($footerDb instanceof PDO) {
    try {
        $columns = $footerDb->query('PRAGMA table_info(settings)')->fetchAll(PDO::FETCH_ASSOC);
        $columnNames = array_column($columns, 'name');
        if (in_array('setting_key', $columnNames, true) && in_array('setting_value', $columnNames, true)) {
            foreach ($footerDb->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $footerSettings[$row['setting_key']] = $row['setting_value'];
            }
        } else {
            $footerSettings = $footerDb->query('SELECT * FROM settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) { $footerSettings = []; }

    try {
        $rows = $footerDb->query('SELECT id, name, url, parent_id, sort_order FROM menus ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $footerMenuUrls[] = trim((string)($row['url'] ?? ''));
            $pid = (int)($row['parent_id'] ?? 0);
            if ($pid === 0) $footerParents[(int)$row['id']] = $row;
            else $footerChildren[$pid][] = $row;
        }
    } catch (Throwable $e) { $footerParents = []; $footerChildren = []; }

    try {
        $pageInfo = $footerDb->query('PRAGMA table_info(pages)')->fetchAll(PDO::FETCH_ASSOC);
        $pageColumns = array_column($pageInfo, 'name');
        if (in_array('slug', $pageColumns, true) && in_array('title', $pageColumns, true)) {
            $publishedChecks = [];
            if (in_array('status', $pageColumns, true)) {
                $publishedChecks[] = "(LOWER(COALESCE(status, '')) = 'published' OR status = 'เผยแพร่')";
            }
            if (in_array('is_published', $pageColumns, true)) {
                $publishedChecks[] = '(is_published = 1)';
            }
            $where = $publishedChecks ? ' WHERE (' . implode(' OR ', $publishedChecks) . ')' : '';
            $order = in_array('id', $pageColumns, true) ? ' ORDER BY id DESC' : ' ORDER BY title COLLATE NOCASE ASC';
            $footerPages = $footerDb->query('SELECT title, slug FROM pages' . $where . $order)->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) { $footerPages = []; }
}

$footerEsc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$footerUrl = static function ($url) {
    $url = trim((string)$url);
    if ($url === '') return '#';
    if (preg_match('/^(https?:|mailto:|tel:|\/|#)/i', $url)) return $url;
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) return '#';
    return $url;
};

$siteName = $footerSettings['site_name'] ?? 'บริษัท บิ๊กแคท มาร์ท จำกัด';
$sitePhone = $footerSettings['site_phone'] ?? ($footerSettings['phone'] ?? '062-201-3861');
$siteAddress = $footerSettings['site_address'] ?? ($footerSettings['address'] ?? 'จังหวัดยโสธร');
$lineUrl = $footerSettings['social_line_url'] ?? ($footerSettings['line_url'] ?? '');
$facebookUrl = $footerSettings['social_facebook_url'] ?? ($footerSettings['facebook_url'] ?? '');
$tiktokUrl = $footerSettings['social_tiktok_url'] ?? ($footerSettings['tiktok_url'] ?? '');
$youtubeUrl = $footerSettings['social_youtube_url'] ?? ($footerSettings['youtube_url'] ?? '');

// รองรับลิงก์นำทางและภาพแผนที่ตั้งองค์กรจาก settings
$mapNavRaw = trim((string)($footerSettings['map_nav_url'] ?? ($footerSettings['google_map_url'] ?? ($footerSettings['map_url'] ?? ''))));
$mapQueryText = trim($siteName . ' ' . $siteAddress);
$mapNavUrl = $mapNavRaw !== '' ? $mapNavRaw : ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQueryText));
$locationMapImage = trim((string)($footerSettings['location_map_image'] ?? ($footerSettings['map_image'] ?? '')));
$locationSectionUrl = 'history.php#network-map';
?>
<footer class="footer-main" role="contentinfo">
  <div class="footer-accent-bar" aria-hidden="true"></div>
  <div class="footer-container">
    <div class="footer-top-grid">
      <!-- ส่วนที่ 1 & 3: Company Identity & Business Contact Information -->
      <div class="footer-brand">
        <span class="footer-corp-badge">WHOLESALE &amp; RETAIL NETWORK</span>
        <div class="footer-brand-title"><?= $footerEsc($siteName) ?></div>
        <p class="footer-tagline">ค้าส่ง • ค้าปลีก • ส่งต่อความคุ้มค่าให้ร้านค้าของคุณ</p>

        <div class="footer-contact-card">
          <div class="footer-contact-item">
            <span class="footer-contact-label">โทรศัพท์ติดต่อ</span>
            <a class="footer-phone" href="tel:<?= $footerEsc(preg_replace('/[^0-9+]/', '', $sitePhone)) ?>">โทร <?= $footerEsc($sitePhone) ?></a>
          </div>
          <div class="footer-contact-item">
            <span class="footer-contact-label">ที่ตั้งสำนักงาน</span>
            <p class="footer-address"><?= $footerEsc($siteAddress) ?></p>
          </div>

          <!-- ปุ่มลิงก์ด่วนแผนที่ตั้งองค์กร -->
          <div class="footer-quick-map" aria-label="ลิงก์ด่วนแผนที่ตั้งองค์กร">
            <a class="footer-map-btn footer-map-btn-primary" href="<?= $footerEsc($footerUrl($mapNavUrl)) ?>" target="_blank" rel="noopener noreferrer">
              <i class="fas fa-location-dot" aria-hidden="true"></i>
              <span>นำทาง Google Maps</span>
            </a>
              <?php if ($locationMapImage !== ''): ?>
              <button type="button" class="footer-map-btn" onclick="openFooterMapModal()">
                <i class="fas fa-image" aria-hidden="true"></i>
                <span>ภาพผังเส้นทาง</span>
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- ส่วนที่ 2: Website Navigation & Dynamic Sitemap -->
      <nav class="footer-sitemap" aria-label="ผังเว็บไซต์">
        <?php if ($footerParents): ?>
          <?php foreach ($footerParents as $id => $parent): ?>
            <section class="footer-column">
              <h2><a href="<?= $footerEsc($footerUrl($parent['url'] ?? '#')) ?>"><?= $footerEsc($parent['name'] ?? '') ?></a></h2>
              <?php $isHrColumn = stripos((string)($parent['name'] ?? ''), 'HR') !== false; ?>
              <?php if (!empty($footerChildren[$id]) || $isHrColumn): ?>
                <ul>
                  <?php foreach ($footerChildren[$id] ?? [] as $child): ?>
                    <li><a href="<?= $footerEsc($footerUrl($child['url'] ?? '#')) ?>"<?= preg_match('/^https?:\/\//i', (string)($child['url'] ?? '')) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $footerEsc($child['name'] ?? '') ?></a></li>
                  <?php endforeach; ?>
                  <?php if ($isHrColumn): ?>
                    <li><a href="<?= $footerEsc($footerUrl('admin/login.php')) ?>">HR Portal / เข้าสู่ระบบ</a></li>
                  <?php endif; ?>
                </ul>
              <?php endif; ?>
            </section>
          <?php endforeach; ?>
        <?php else: ?>
          <section class="footer-column"><h2><a href="index.php">หน้าแรก</a></h2><ul><li><a href="product.php">สินค้าและบริการ</a></li><li><a href="index.php?slug=contact">ติดต่อเรา</a></li><li><a href="index.php#locationSection">แผนที่ตั้งองค์กร</a></li></ul></section>
          <section class="footer-column"><h2>เกี่ยวกับเรา</h2><ul><li><a href="index.php?slug=about">ประวัติบริษัท</a></li><li><a href="index.php?slug=governance">ธรรมาภิบาล</a></li></ul></section>
          <section class="footer-column"><h2>ร่วมงานกับเรา</h2><ul><li><a href="jobs.php">ตำแหน่งงาน</a></li><li><a href="galleries.php">กิจกรรมและแกลเลอรี</a></li></ul></section>
          <section class="footer-column"><h2>บริการลูกค้า</h2><ul><li><a href="submit_quotation.php">ขอใบเสนอราคา</a></li></ul></section>
        <?php endif; ?>
        <?php if ($footerPages): ?>
          <section class="footer-column">
            <h2>หน้าเว็บและบทความ</h2>
            <ul>
              <?php foreach ($footerPages as $page): ?>
                <?php
                  $pageSlug = trim((string)($page['slug'] ?? ''));
                  $pageTitle = trim((string)($page['title'] ?? ''));
                  $pageUrl = 'index.php?slug=' . rawurlencode($pageSlug);
                  $menuHasPage = in_array($pageUrl, $footerMenuUrls, true);
                ?>
                <?php if ($pageSlug !== '' && !$menuHasPage): ?>
                  <li><a href="<?= $footerEsc($pageUrl) ?>"><?= $footerEsc($pageTitle !== '' ? $pageTitle : $pageSlug) ?></a></li>
                <?php endif; ?>
              <?php endforeach; ?>
            </ul>
          </section>
        <?php endif; ?>
      </nav>
    </div>

    <!-- ส่วนที่ 4: Social Media & Bottom Footer -->
    <div class="footer-bottom-bar">
      <?php
        $socialItems = array_filter([
          ['LINE', $lineUrl, 'line'],
          ['Facebook', $facebookUrl, 'facebook'],
          ['TikTok', $tiktokUrl, 'tiktok'],
          ['YouTube', $youtubeUrl, 'youtube']
        ], static fn($item) => $item[1] !== '');
      ?>
      <?php if (!empty($socialItems)): ?>
        <div class="footer-social" aria-label="ช่องทางโซเชียล">
          <span class="footer-social-label">ติดตามช่องทางทางการ:</span>
          <div class="footer-social-links">
            <?php foreach ($socialItems as [$label, $url, $icon]): ?>
              <a href="<?= $footerEsc($footerUrl($url)) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $footerEsc($label) ?>" class="footer-social-pill footer-social-<?= $footerEsc($icon) ?>">
                <span class="footer-social-dot" aria-hidden="true"></span>
                <span><?= $footerEsc($label) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="footer-bottom">
        <span>© <?= date('Y') ?> <?= $footerEsc($siteName) ?> · สงวนลิขสิทธิ์ทุกประการ</span>
      </div>
    </div>
  </div>
</footer>

<?php if ($locationMapImage !== ''): ?>
<div id="footerMapModal" class="footer-map-modal" role="dialog" aria-modal="true" aria-labelledby="footerMapModalTitle" hidden>
  <div class="footer-map-modal-backdrop" onclick="closeFooterMapModal()"></div>
  <div class="footer-map-modal-dialog">
    <div class="footer-map-modal-header">
      <div id="footerMapModalTitle" class="footer-map-modal-title">แผนที่ตั้ง <?= $footerEsc($siteName) ?></div>
      <button type="button" class="footer-map-modal-close" onclick="closeFooterMapModal()" aria-label="ปิดหน้าต่างแผนที่">&times;</button>
    </div>
    <div class="footer-map-modal-body">
      <img src="<?= $footerEsc($footerUrl($locationMapImage)) ?>" alt="แผนที่ตั้ง <?= $footerEsc($siteName) ?>">
    </div>
    <div class="footer-map-modal-footer">
      <span class="footer-map-modal-addr"><?= $footerEsc($siteAddress) ?></span>
      <a class="footer-map-btn footer-map-btn-primary" href="<?= $footerEsc($footerUrl($mapNavUrl)) ?>" target="_blank" rel="noopener noreferrer">
        <i class="fas fa-location-dot" aria-hidden="true"></i>
        <span>เปิดใน Google Maps</span>
      </a>
    </div>
  </div>
</div>
<script>
function openFooterMapModal() {
  var modal = document.getElementById('footerMapModal');
  if (!modal) return;
  modal.hidden = false;
  document.addEventListener('keydown', handleFooterMapEsc);
}
function closeFooterMapModal() {
  var modal = document.getElementById('footerMapModal');
  if (!modal) return;
  modal.hidden = true;
  document.removeEventListener('keydown', handleFooterMapEsc);
}
function handleFooterMapEsc(e) {
  if (e.key === 'Escape') closeFooterMapModal();
}
</script>
<?php endif; ?>

<style>
/* ==========================================================================
   Big Cat Mart — Modern Corporate Footer (Scoped strictly to .footer-main)
   ========================================================================== */
.footer-main {
  --ft-navy-deep: #071933;
  --ft-navy: #0b254a;
  --ft-royal: #1d4ed8;
  --ft-royal-light: #60a5fa;
  --ft-white: #ffffff;
  --ft-gray: #cbd5e1;
  --ft-muted: #94a3b8;
  --ft-border: rgba(255, 255, 255, 0.12);
  --ft-surface: rgba(255, 255, 255, 0.045);

  position: relative;
  background: linear-gradient(160deg, var(--ft-navy-deep) 0%, var(--ft-navy) 58%, #0e3263 100%);
  color: var(--ft-gray);
  padding: 0 24px 24px;
  border-top: 1px solid rgba(96, 165, 250, 0.25);
  overflow-x: clip;
}

.footer-main .footer-accent-bar {
  height: 4px;
  margin: 0 -24px 42px;
  background: linear-gradient(90deg, #1d4ed8 0%, #3b82f6 50%, #38bdf8 100%);
}

.footer-main .footer-container {
  max-width: 1240px;
  margin: 0 auto;
}

.footer-main .footer-top-grid {
  display: grid;
  grid-template-columns: minmax(270px, 340px) minmax(0, 1fr);
  gap: 36px 44px;
  align-items: start;
}

/* Company Identity & Business Contact */
.footer-main .footer-brand {
  background: var(--ft-surface);
  border: 1px solid var(--ft-border);
  border-radius: 16px;
  padding: 22px 20px;
}

.footer-main .footer-corp-badge {
  display: inline-block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: #93c5fd;
  background: rgba(29, 78, 216, 0.28);
  border: 1px solid rgba(96, 165, 250, 0.35);
  border-radius: 999px;
  padding: 3px 10px;
  margin-bottom: 10px;
}

.footer-main .footer-brand-title {
  font-size: 20px;
  font-weight: 800;
  color: var(--ft-white);
  line-height: 1.3;
  margin-bottom: 6px;
}

.footer-main .footer-tagline {
  margin: 0 0 16px;
  font-size: 13.5px;
  color: var(--ft-gray);
  line-height: 1.55;
}

.footer-main .footer-contact-card {
  display: grid;
  gap: 12px;
  padding-top: 14px;
  border-top: 1px solid var(--ft-border);
}

.footer-main .footer-contact-item {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.footer-main .footer-contact-label {
  font-size: 11px;
  font-weight: 600;
  color: var(--ft-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.footer-main .footer-phone {
  color: var(--ft-white);
  font-size: 16px;
  font-weight: 700;
  text-decoration: none;
  transition: color 0.2s ease;
}

.footer-main .footer-phone:hover {
  color: var(--ft-royal-light);
}

.footer-main .footer-address {
  margin: 0;
  font-size: 13.5px;
  color: var(--ft-gray);
  line-height: 1.55;
}

/* Quick Map Buttons inside Contact Card */
.footer-main .footer-quick-map {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding-top: 4px;
}

.footer-map-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 12px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  background: rgba(255, 255, 255, 0.07);
  color: #ffffff;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
}

.footer-map-btn:hover {
  background: rgba(59, 130, 246, 0.28);
  border-color: #60a5fa;
  color: #ffffff;
  transform: translateY(-1px);
}

.footer-map-btn-primary {
  background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
  border-color: #60a5fa;
}

.footer-map-btn-primary:hover {
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
}

/* Website Navigation & Dynamic Sitemap */
.footer-main .footer-sitemap {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
  gap: 24px 26px;
}

.footer-main .footer-column h2 {
  font-size: 14.5px;
  font-weight: 700;
  color: var(--ft-white);
  margin: 0 0 12px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--ft-border);
  position: relative;
}

.footer-main .footer-column h2::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: -1px;
  width: 28px;
  height: 2px;
  background: var(--ft-royal-light);
  border-radius: 2px;
}

.footer-main .footer-column h2 a {
  color: var(--ft-white);
  text-decoration: none;
  transition: color 0.2s ease;
}

.footer-main .footer-column h2 a:hover {
  color: var(--ft-royal-light);
}

.footer-main .footer-column ul {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  gap: 8px;
}

.footer-main .footer-column li a {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--ft-gray);
  font-size: 13.5px;
  line-height: 1.45;
  text-decoration: none;
  transition: color 0.2s ease, transform 0.2s ease;
}

.footer-main .footer-column li a::before {
  content: '›';
  color: var(--ft-royal-light);
  font-weight: 700;
  opacity: 0.7;
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.footer-main .footer-column li a:hover {
  color: var(--ft-white);
  transform: translateX(3px);
}

.footer-main .footer-column li a:hover::before {
  opacity: 1;
  transform: translateX(2px);
}

/* Social Media & Bottom Footer */
.footer-main .footer-bottom-bar {
  margin-top: 34px;
  padding-top: 20px;
  border-top: 1px solid var(--ft-border);
}

.footer-main .footer-social {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px 16px;
  margin-bottom: 18px;
}

.footer-main .footer-social-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--ft-muted);
}

.footer-main .footer-social-links {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.footer-main .footer-social-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 7px 15px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.18);
  background: var(--ft-surface);
  color: var(--ft-white);
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}

.footer-main .footer-social-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--ft-royal-light);
  transition: transform 0.2s ease, background-color 0.2s ease;
}

.footer-main .footer-social-pill:hover {
  background: rgba(29, 78, 216, 0.35);
  border-color: var(--ft-royal-light);
  color: var(--ft-white);
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(7, 25, 51, 0.35);
}

.footer-main .footer-social-pill:hover .footer-social-dot {
  background: #ffffff;
  transform: scale(1.25);
}

.footer-main .footer-bottom {
  border-top: 1px solid var(--ft-border);
  padding-top: 16px;
  text-align: center;
  color: var(--ft-muted);
  font-size: 12.5px;
}

/* Standalone Map Modal (works even if Bootstrap JS isn't loaded) */
.footer-map-modal[hidden] {
  display: none;
}

.footer-map-modal {
  position: fixed;
  inset: 0;
  z-index: 1090;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}

.footer-map-modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(7, 25, 51, 0.72);
}

.footer-map-modal-dialog {
  position: relative;
  z-index: 2;
  width: 100%;
  max-width: 760px;
  background: #ffffff;
  color: #0f172a;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
}

.footer-map-modal-header,
.footer-map-modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 16px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.footer-map-modal-footer {
  border-top: 1px solid #e2e8f0;
  border-bottom: 0;
  flex-wrap: wrap;
}

.footer-map-modal-title {
  font-weight: 700;
  font-size: 15px;
}

.footer-map-modal-close {
  border: 0;
  background: transparent;
  font-size: 24px;
  line-height: 1;
  color: #475569;
  cursor: pointer;
}

.footer-map-modal-body {
  padding: 16px;
  text-align: center;
  background: #ffffff;
}

.footer-map-modal-body img {
  max-width: 100%;
  max-height: 70vh;
  object-fit: contain;
  border-radius: 10px;
}

.footer-map-modal-addr {
  font-size: 13px;
  color: #475569;
}

/* Tablet Layout */
@media (max-width: 991.98px) {
  .footer-main .footer-top-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }

  .footer-main .footer-sitemap {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px 24px;
  }
}

/* Mobile Layout */
@media (max-width: 600px) {
  .footer-main {
    padding: 0 16px 18px;
  }

  .footer-main .footer-accent-bar {
    margin: 0 -16px 24px;
  }

  .footer-main .footer-brand {
    padding: 16px;
    border-radius: 14px;
  }

  .footer-main .footer-brand-title {
    font-size: 17px;
  }

  .footer-main .footer-tagline,
  .footer-main .footer-address {
    font-size: 12.5px;
  }

  .footer-main .footer-phone {
    font-size: 15px;
  }

  .footer-main .footer-sitemap {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 14px;
  }

  .footer-main .footer-column h2 {
    font-size: 13.5px;
    margin-bottom: 9px;
    padding-bottom: 6px;
  }

  .footer-main .footer-column ul {
    gap: 6px;
  }

  .footer-main .footer-column li a {
    font-size: 12.5px;
  }

  .footer-main .footer-bottom-bar {
    margin-top: 24px;
    padding-top: 16px;
  }

  .footer-main .footer-social {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }

  .footer-main .footer-social-pill {
    padding: 6px 13px;
    font-size: 12px;
  }

  .footer-main .footer-bottom {
    padding-top: 12px;
    font-size: 11.5px;
  }
}

/* Accessibility: Reduced Motion */
@media (prefers-reduced-motion: reduce) {
  .footer-main *,
  .footer-main *::before,
  .footer-main *::after {
    transition: none !important;
    animation: none !important;
  }
}
</style>
