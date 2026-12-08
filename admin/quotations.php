<?php
// =========================================================================
// ระบบหลังบ้าน: ตรวจสอบและจัดการคำขอใบเสนอราคา (admin/quotations.php)
// =========================================================================
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

$pdo = $pdo ?? ($conn ?? null);
if (!$pdo instanceof PDO) {
    $db_file = __DIR__ . '/../config/database.sqlite';
    if (file_exists($db_file)) {
        $pdo = new PDO('sqlite:' . $db_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
}

$quotations = [];
try {
    if ($pdo instanceof PDO) {
        $stmt = $pdo->query("SELECT * FROM quotations ORDER BY id DESC");
        if ($stmt) { $quotations = $stmt->fetchAll(PDO::FETCH_ASSOC); }
    }
} catch (Exception $e) {
    $quotations = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายการคำขอใบเสนอราคา | Admin Backend</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h4 fw-bold mb-0">📋 รายการคำขอใบเสนอราคา (B2B Quotations)</h2>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">← กลับหน้าแดชบอร์ด</a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>ชื่อผู้ติดต่อ / ร้านค้า</th>
                        <th>เบอร์โทร</th>
                        <th>รายละเอียดสินค้า</th>
                        <th>ไฟล์แนบ</th>
                        <th>วันที่ส่งคำขอ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($quotations)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">ยังไม่มีคำขอใบเสนอราคาในขณะนี้</td></tr>
                    <?php else: ?>
                        <?php foreach ($quotations as $q): ?>
                            <tr>
                                <td class="fw-bold">#<?= $q['id'] ?></td>
                                <td><?= htmlspecialchars($q['customer_name'] ?? $q['name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($q['phone'] ?? '-') ?></td>
                                <td><?= nl2br(htmlspecialchars($q['item_details'] ?? $q['details'] ?? '-')) ?></td>
                                <td>
                                    <?php if (!empty($q['attachment_file']) || !empty($q['file_path'])): ?>
                                        <a href="../<?= htmlspecialchars($q['attachment_file'] ?? $q['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">ดาวน์โหลด</a>
                                    <?php else: ?>
                                        <span class="text-muted small">ไม่มีไฟล์</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($q['created_at'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>