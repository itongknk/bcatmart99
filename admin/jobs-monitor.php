<?php
// Big Cat Mart: monitor published job positions (read-only)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['admin_logged'])) {
    header('Location: login.php');
    exit;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$pdo = null;
$dbPath = '';
$errorMessage = '';
$jobs = [];
$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'open', 'closed'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

// Use the same SQLite path as the existing admin settings page, with the legacy path as fallback.
$dbCandidates = [
    __DIR__ . '/../config/database.sqlite',
    __DIR__ . '/../database.sqlite'
];
foreach ($dbCandidates as $candidate) {
    if (is_file($candidate)) {
        $dbPath = $candidate;
        break;
    }
}

try {
    if ($dbPath === '') {
        throw new RuntimeException('ไม่พบไฟล์ฐานข้อมูล');
    }
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $tableExists = $pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='job_positions'")->fetchColumn();
    if (!$tableExists) {
        throw new RuntimeException('ไม่พบตาราง job_positions');
    }

    $columns = array_column($pdo->query('PRAGMA table_info(job_positions)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    $hasStatus = in_array('status', $columns, true);
    $where = [];
    $params = [];

    if ($q !== '') {
        $searchColumns = array_values(array_intersect(
            ['title', 'department', 'location', 'type', 'salary', 'description'],
            $columns
        ));
        if ($searchColumns) {
            $where[] = '(' . implode(' OR ', array_map(function ($column) {
                return 'COALESCE(' . $column . ', "") LIKE ?';
            }, $searchColumns)) . ')';
            foreach ($searchColumns as $_) {
                $params[] = '%' . $q . '%';
            }
        }
    }

    if ($statusFilter !== 'all' && $hasStatus) {
        $where[] = 'status = ?';
        $params[] = $statusFilter;
    }

    $sql = 'SELECT * FROM job_positions';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // Avoid displaying database paths or internal errors in the admin page.
    $errorMessage = 'อ่านข้อมูลตำแหน่งงานไม่สำเร็จ กรุณาตรวจสอบฐานข้อมูลและตาราง job_positions';
}

$openCount = 0;
$closedCount = 0;
foreach ($jobs as $job) {
    if (($job['status'] ?? '') === 'open') $openCount++;
    if (($job['status'] ?? '') === 'closed') $closedCount++;
}
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ติดตามตำแหน่งงาน | Big Cat Mart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: Prompt, sans-serif; background: #f1f5f9; color: #173454; }
        .topbar { background: #0f2042; color: #fff; border-bottom: 3px solid #ff9f1c; }
        .panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 5px 18px rgba(15,32,66,.06); }
        .job-description { max-width: 420px; white-space: pre-wrap; overflow-wrap: anywhere; }
    </style>
</head>
<body>
<header class="topbar py-3 mb-4">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><h1 class="h5 mb-0 fw-bold">ติดตามตำแหน่งงาน</h1><div class="small opacity-75">รายการรับสมัครและสถานะงานทั้งหมด</div></div>
        <nav class="d-flex gap-2">
            <a href="settings.php" class="btn btn-outline-warning btn-sm">จัดการตำแหน่งงาน</a>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">กลับ Dashboard</a>
        </nav>
    </div>
</header>
<main class="container pb-5">
    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= h($errorMessage) ?></div>
    <?php endif; ?>

    <section class="panel p-3 p-md-4 mb-4">
        <div class="row g-3 mb-3">
            <div class="col-sm-4"><div class="small text-muted">รายการที่ตรงกับตัวกรอง</div><strong class="fs-4"><?= count($jobs) ?></strong></div>
            <div class="col-sm-4"><div class="small text-muted">เปิดรับในผลลัพธ์</div><strong class="fs-4 text-success"><?= $openCount ?></strong></div>
            <div class="col-sm-4"><div class="small text-muted">ปิดรับในผลลัพธ์</div><strong class="fs-4 text-secondary"><?= $closedCount ?></strong></div>
        </div>
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-7"><label for="q" class="form-label">ค้นหาตำแหน่ง แผนก หรือพื้นที่</label><input id="q" name="q" class="form-control" value="<?= h($q) ?>" placeholder="พิมพ์คำค้น"></div>
            <div class="col-md-3"><label for="status" class="form-label">สถานะ</label><select id="status" name="status" class="form-select"><option value="all" <?= $statusFilter==='all'?'selected':'' ?>>ทั้งหมด</option><option value="open" <?= $statusFilter==='open'?'selected':'' ?>>เปิดรับ</option><option value="closed" <?= $statusFilter==='closed'?'selected':'' ?>>ปิดรับ</option></select></div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary">ค้นหา</button></div>
        </form>
    </section>

    <section class="panel p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>#</th><th>ตำแหน่งงาน</th><th>แผนก / พื้นที่</th><th>รูปแบบ / เงินเดือน</th><th>สถานะ</th><th>วันที่สร้าง</th><th>เอกสาร</th></tr></thead>
                <tbody>
                <?php if (!$errorMessage && $jobs): foreach ($jobs as $i => $job): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><div class="fw-semibold"><?= h($job['title'] ?? 'ไม่ระบุตำแหน่ง') ?></div><details class="mt-1"><summary class="small text-primary">ดูรายละเอียดงาน</summary><div class="job-description small mt-2"><?= h($job['description'] ?? 'ไม่มีรายละเอียด') ?></div></details></td>
                        <td><?= h($job['department'] ?? '-') ?><br><small class="text-muted"><?= h($job['location'] ?? '-') ?></small></td>
                        <td><?= h($job['type'] ?? '-') ?><br><small class="text-muted"><?= h($job['salary'] ?? '-') ?></small></td>
                        <td><?php if (($job['status'] ?? '') === 'open'): ?><span class="badge text-bg-success">เปิดรับ</span><?php elseif (($job['status'] ?? '') === 'closed'): ?><span class="badge text-bg-secondary">ปิดรับ</span><?php else: ?><span class="badge text-bg-warning">ยังไม่มีข้อมูลสถานะ</span><?php endif; ?></td>
                        <td><small><?= h($job['created_at'] ?? '-') ?></small></td>
                        <td><?php if (!empty($job['file_path'])): ?><a href="../<?= h($job['file_path']) ?>" target="_blank" rel="noopener">ไฟล์ JD</a><?php else: ?>-<?php endif; ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7" class="text-center text-muted py-5"><?= $errorMessage ? 'ไม่สามารถโหลดรายการได้' : 'ไม่พบตำแหน่งงานตามเงื่อนไข' ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
