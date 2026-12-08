<?php
// Universal public-site search for Big Cat Mart.
// Uses the same PDO connection as admin/config/db.php.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/config/db.php';

$pdo = $pdo ?? null;
if (!$pdo instanceof PDO) {
    http_response_code(500);
    exit('ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Load the same site logo and name used by the other public pages.
$searchSiteSettings = [];
try {
    $settingsInfo = $pdo->query('PRAGMA table_info(settings)')->fetchAll(PDO::FETCH_ASSOC);
    $settingsColumns = array_column($settingsInfo, 'name');
    if (in_array('setting_key', $settingsColumns, true) && in_array('setting_value', $settingsColumns, true)) {
        foreach ($pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_ASSOC) as $setting) {
            $searchSiteSettings[$setting['setting_key']] = $setting['setting_value'];
        }
    } else {
        $searchSiteSettings = $pdo->query('SELECT * FROM settings LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) { $searchSiteSettings = []; }
$searchSiteLogo = $searchSiteSettings['site_logo'] ?? $searchSiteSettings['logo'] ?? '';
$searchSiteName = $searchSiteSettings['site_name'] ?? 'บริษัท บิ๊กแคท มาร์ท จำกัด';

$q = trim((string)($_GET['q'] ?? ''));
$q = mb_substr($q, 0, 120, 'UTF-8');
$like = '%' . $q . '%';
$groups = ['ร้านค้าและหน้าเว็บ' => [], 'สินค้า' => [], 'ข่าวและบทความ' => [], 'ตำแหน่งงาน' => []];

function searchExcerpt(string $html, string $term, int $length = 190): string {
    $text = preg_replace('~data:image/[^;]+;base64,[A-Za-z0-9+/=]+~', ' ', $html);
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text ?? '');
    $pos = mb_stripos($text, $term, 0, 'UTF-8');
    $start = ($pos === false) ? 0 : max(0, $pos - 55);
    $out = mb_substr($text, $start, $length, 'UTF-8');
    return ($start > 0 ? '…' : '') . trim($out) . (mb_strlen($text, 'UTF-8') > $start + $length ? '…' : '');
}
function tableColumns(PDO $pdo, string $table): array {
    $allowed = ['pages', 'products', 'job_positions', 'store_locations'];
    if (!in_array($table, $allowed, true)) return [];
    try { return $pdo->query('PRAGMA table_info("' . $table . '")')->fetchAll(PDO::FETCH_ASSOC); }
    catch (Throwable $e) { return []; }
}
function hasTable(PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type='table' AND name=?");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

if ($q !== '' && mb_strlen($q, 'UTF-8') >= 2) {
    // 1. ค้นหาหน้าเว็บและบทความทั่วไป
    if (hasTable($pdo, 'pages')) {
        $cols = array_column(tableColumns($pdo, 'pages'), 'name');
        if (in_array('title', $cols, true) && in_array('slug', $cols, true)) {
            $contentCol = in_array('content', $cols, true) ? 'content' : null;
            $where = ['(title LIKE :q1 OR slug LIKE :q2' . ($contentCol ? ' OR content LIKE :q3' : '') . ')'];
            $publishedChecks = [];
            if (in_array('status', $cols, true)) $publishedChecks[] = "(status = 'published' OR status = 'เผยแพร่')";
            if (in_array('is_published', $cols, true)) $publishedChecks[] = '(is_published = 1)';
            if ($publishedChecks) $where[] = '(' . implode(' OR ', $publishedChecks) . ')';
            $orderBy = (in_array('is_featured', $cols, true) ? 'is_featured DESC, ' : '') . (in_array('id', $cols, true) ? 'id DESC' : 'title ASC');
            $sql = 'SELECT * FROM pages WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy . ' LIMIT 30';
            $st = $pdo->prepare($sql);
            $st->bindValue(':q1', $like); $st->bindValue(':q2', $like);
            if ($contentCol) $st->bindValue(':q3', $like);
            $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $type = (string)($row['type'] ?? 'update');
                $isPartnerDirectory = (($row['slug'] ?? '') === 'partners' || $type === 'partners');
                $group = $isPartnerDirectory ? 'ร้านค้าและหน้าเว็บ' : 'ข่าวและบทความ';
                $groups[$group][] = ['title' => (string)($row['title'] ?? 'หน้าเว็บ'), 'detail' => searchExcerpt((string)($row['content'] ?? ''), $q), 'url' => 'index.php?slug=' . rawurlencode((string)$row['slug']), 'tag' => $isPartnerDirectory ? 'เครือข่ายร้านค้า' : $type];
            }
        }
    }

    // 2. ค้นหาร้านค้าและสาขาจากตาราง store_locations (138 สาขา)
    if (hasTable($pdo, 'store_locations')) {
        $storeCols = array_column(tableColumns($pdo, 'store_locations'), 'name');
        $storeSearchCols = array_values(array_intersect(['name', 'address', 'subdistrict', 'district', 'province', 'search_keywords', 'description'], $storeCols));
        if ($storeSearchCols) {
            $where = [];
            foreach ($storeSearchCols as $i => $col) {
                $where[] = '"' . str_replace('"', '""', $col) . '" LIKE :s' . $i;
            }
            $sql = 'SELECT * FROM store_locations WHERE (' . implode(' OR ', $where) . ')';
            if (in_array('is_active', $storeCols, true)) {
                $sql .= ' AND is_active = 1';
            }
            $sql .= ' ORDER BY sort_order ASC, id DESC LIMIT 30';
            
            $st = $pdo->prepare($sql);
            foreach ($storeSearchCols as $i => $col) {
                $st->bindValue(':s' . $i, $like);
            }
            $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $storeName = (string)($row['name'] ?? 'ร้านค้า');
                $province = (string)($row['province'] ?? '');
                $district = (string)($row['district'] ?? '');
                $subdistrict = (string)($row['subdistrict'] ?? '');
                
                $detailParts = array_filter([$subdistrict, $district, $province]);
                $detailStr = implode(', ', $detailParts);
                if ($detailStr === '') {
                    $detailStr = (string)($row['description'] ?? 'พิกัดร้านค้าและเครือข่าย');
                }
                
                $mapUrl = (string)($row['map_url'] ?? '');
                if ($mapUrl === '' && isset($row['latitude'], $row['longitude'])) {
                    $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($row['latitude'] . ',' . $row['longitude']);
                }

                $groups['ร้านค้าและหน้าเว็บ'][] = [
                    'title' => $storeName,
                    'detail' => $detailStr,
                    'url' => $mapUrl !== '' ? $mapUrl : '#',
                    'tag' => 'ร้านค้า / สาขา'
                ];
            }
        }
    }

    // 3. ค้นหาสินค้า
    if (hasTable($pdo, 'products')) {
        $cols = array_column(tableColumns($pdo, 'products'), 'name');
        $publicText = array_values(array_intersect(['name','title','product_name','description','detail','details','sku','code','category','brand'], $cols));
        $idCol = in_array('id', $cols, true) ? 'id' : null;
        if ($publicText && $idCol) {
            $parts = [];
            foreach ($publicText as $i => $col) $parts[] = '"' . str_replace('"','""',$col) . '" LIKE :p' . $i;
            $st = $pdo->prepare('SELECT * FROM products WHERE (' . implode(' OR ', $parts) . ') ORDER BY id DESC LIMIT 30');
            foreach ($publicText as $i => $col) $st->bindValue(':p' . $i, $like);
            $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $title = (string)($row['name'] ?? $row['product_name'] ?? $row['title'] ?? ('สินค้า #' . $row['id']));
                $detail = (string)($row['description'] ?? $row['detail'] ?? $row['details'] ?? $row['category'] ?? '');
                $groups['สินค้า'][] = ['title' => $title, 'detail' => searchExcerpt($detail, $q), 'url' => 'product-detail.php?id=' . rawurlencode((string)$row['id']), 'tag' => (string)($row['category'] ?? 'สินค้า')];
            }
        }
    }

    // 4. ค้นหาตำแหน่งงาน
    if (hasTable($pdo, 'job_positions')) {
        $cols = array_column(tableColumns($pdo, 'job_positions'), 'name');
        $searchCols = array_values(array_intersect(['title','department','location','type','description'], $cols));
        if ($searchCols) {
            $where = [];
            foreach ($searchCols as $i => $col) $where[] = '"' . str_replace('"','""',$col) . '" LIKE :j' . $i;
            $st = $pdo->prepare('SELECT * FROM job_positions WHERE (' . implode(' OR ', $where) . ') ORDER BY id DESC LIMIT 30');
            foreach ($searchCols as $i => $col) $st->bindValue(':j' . $i, $like);
            $st->execute();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $groups['ตำแหน่งงาน'][] = [
                    'title' => (string)($row['title'] ?? 'ตำแหน่งงาน'), 
                    'detail' => searchExcerpt((string)($row['description'] ?? $row['department'] ?? ''), $q), 
                    'url' => 'job_detail.php?id=' . rawurlencode((string)($row['id'] ?? '')), 
                    'tag' => (string)($row['department'] ?? 'ร่วมงานกับเรา')
                ];
            }
        }
    }
}
$h = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$total = array_sum(array_map('count', $groups));
?>
<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ค้นหา | Big Cat Mart</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{background:#f5f8fc;color:#17345e}.top{background:linear-gradient(120deg,#123b70,#087eaa);color:#fff;padding:30px 0}.result-card{border:1px solid #e1e8f0;border-radius:14px;background:white;transition:.2s}.result-card:hover{transform:translateY(-2px);box-shadow:0 8px 24px #123b701a}.result-card a{color:#153b70;text-decoration:none}.tag{font-size:.76rem;color:#c45512;background:#fff0df;padding:4px 9px;border-radius:20px}.empty{border:1px dashed #bcc9d9;border-radius:14px;padding:22px;color:#64748b}.search-brand{min-width:0}.search-brand-logo{width:60px;height:60px;flex:0 0 60px;object-fit:contain;background:#fff;border-radius:50%}.search-brand-fallback{font-size:36px;line-height:1}.search-brand-title{font-size:17px;line-height:1.25}.search-brand-subtitle{font-size:12px;opacity:.82}@media(max-width:575.98px){.search-brand-logo{width:48px;height:48px;flex-basis:48px}.search-brand-title{font-size:14px}}
</style></head><body>

<header class="top shadow-sm">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
        <!-- โลโก้และชื่อร้าน (ใช้สไตล์เดียวกับหน้าแรก) -->
        <a href="index.php" class="search-brand text-white text-decoration-none d-flex align-items-center gap-2">
            <?php if ($searchSiteLogo !== ''): ?>
                <img src="<?= $h($searchSiteLogo) ?>" class="search-brand-logo" alt="โลโก้ <?= $h($searchSiteName) ?>">
            <?php else: ?>
                <span class="search-brand-fallback" aria-hidden="true">🐱</span>
            <?php endif; ?>
            <span class="d-flex flex-column">
                <strong class="search-brand-title"><?= $h($searchSiteName) ?></strong>
                <small class="search-brand-subtitle">Big Cat Mart</small>
            </span>
        </a>
        <!-- ลิงก์กลับหน้าแรก -->
        <nav>
            <a class="btn btn-outline-light btn-sm px-3" href="index.php">← กลับหน้าแรก</a>
        </nav>
    </div>
    <div class="container mt-3">
        <h1 class="h4 fw-bold mb-3">ค้นหาข้อมูลในเว็บไซต์</h1>
        <form action="search.php" method="get" class="d-flex gap-2">
            <input class="form-control form-control-lg" name="q" value="<?= $h($q) ?>" placeholder="ค้นหาร้านค้า สินค้า ข่าว หรือบทความ" minlength="2" required>
            <button class="btn btn-warning fw-bold px-4" type="submit">ค้นหา</button>
        </form>
    </div>
</header>

<main class="container py-4">
    <?php if ($q === ''): ?>
        <p class="text-secondary">พิมพ์คำค้นอย่างน้อย 2 ตัวอักษรเพื่อค้นหาข้อมูล</p>
    <?php elseif (mb_strlen($q,'UTF-8') < 2): ?>
        <p class="text-danger">กรุณาพิมพ์อย่างน้อย 2 ตัวอักษร</p>
    <?php else: ?>
        <p class="text-secondary">ผลการค้นหา “<?= $h($q) ?>” พบทั้งหมด <?= $total ?> รายการ</p>
        <?php foreach($groups as $label=>$items): if(!$items) continue; ?>
            <section class="mb-4">
                <h2 class="h5 fw-bold mb-3"><?= $h($label) ?> <span class="text-secondary">(<?= count($items) ?>)</span></h2>
                <div class="row g-3">
                    <?php foreach($items as $item): ?>
                        <div class="col-md-6">
                            <article class="result-card p-3 h-100">
                                <span class="tag"><?= $h($item['tag']) ?></span>
                                <h3 class="h6 fw-bold mt-2 mb-1"><a href="<?= $h($item['url']) ?>" target="_blank"><?= $h($item['title']) ?></a></h3>
                                <?php if($item['detail']!==''): ?>
                                    <p class="small text-secondary mb-0"><?= $h($item['detail']) ?></p>
                                <?php endif; ?>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
        <?php if(!$total): ?>
            <div class="empty text-center">ไม่พบข้อมูลที่ตรงกับคำค้น ลองใช้คำที่สั้นลงหรือค้นด้วยชื่อหมวด/จังหวัด</div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>

</body></html>