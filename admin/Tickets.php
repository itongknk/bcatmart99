<?php
session_start();
if (!isset($_SESSION['admin_logged'])) { 
    header('Location: login.php'); 
    exit; 
}

include '../config/db.php';

// ตรวจสอบและสร้างตาราง tickets หากยังไม่มี
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        sender_name TEXT NOT NULL,
        department TEXT NOT NULL,
        issue_title TEXT NOT NULL,
        issue_detail TEXT,
        status TEXT DEFAULT 'รอรับเรื่อง',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

// อัปเดตสถานะ Ticket
if (isset($_GET['status']) && isset($_GET['id'])) {
    $new_status = $_GET['status'];
    $ticket_id = intval($_GET['id']);
    
    $stmt = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $ticket_id]);
    header('Location: tickets.php?success=updated');
    exit;
}

// ลบ Ticket
if (isset($_GET['delete'])) {
    $ticket_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    header('Location: tickets.php?success=deleted');
    exit;
}

// ดึงรายการ Ticket ทั้งหมด
$tickets = $pdo->query("SELECT * FROM tickets ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการ Ticket แจ้งปัญหา - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none">
                <i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด
            </a>
            <span class="text-white fw-bold">ระบบจัดการ Ticket / แจ้งปัญหาออนไลน์ (Helpdesk)</span>
        </div>
    </nav>

    <div class="container flex-grow-1 mb-5" style="max-width: 1200px;">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> ดำเนินการอัปเดตสถานะหรือลบ Ticket เรียบร้อยแล้ว!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 p-4 bg-white">
            <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-ticket-alt me-2 text-primary"></i> รายการ Ticket ที่พนักงานแจ้งเข้ามาทั้งหมด</h5>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#ID</th>
                            <th>ผู้แจ้ง / แผนก</th>
                            <th>หัวข้อปัญหา / รายละเอียด</th>
                            <th>สถานะ</th>
                            <th>วันที่แจ้ง</th>
                            <th class="text-center">เปลี่ยนสถานะ / จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($tickets)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">ยังไม่มีรายการ Ticket แจ้งปัญหาในขณะนี้</td></tr>
                        <?php else: ?>
                            <?php foreach($tickets as $t): ?>
                            <tr>
                                <td class="fw-bold">#<?= $t['id'] ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($t['sender_name']) ?></div>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($t['department']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-primary"><?= htmlspecialchars($t['issue_title']) ?></div>
                                    <small class="text-muted"><?= nl2br(htmlspecialchars($t['issue_detail'] ?? '')) ?></small>
                                </td>
                                <td>
                                    <?php 
                                        $t_status = $t['status'] ?? 'รอรับเรื่อง';
                                        $badge_bg = 'warning text-dark';
                                        if($t_status == 'กำลังดำเนินการ') $badge_bg = 'info text-dark';
                                        elseif($t_status == 'เสร็จสิ้น') $badge_bg = 'success';
                                    ?>
                                    <span class="badge bg-<?= $badge_bg ?>"><?= $t_status ?></span>
                                </td>
                                <td><small class="text-muted"><?= htmlspecialchars($t['created_at'] ?? '-') ?></small></td>
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        <a href="tickets.php?id=<?= $t['id'] ?>&status=รอรับเรื่อง" class="btn btn-sm btn-outline-warning" title="รอรับเรื่อง">รอรับ</a>
                                        <a href="tickets.php?id=<?= $t['id'] ?>&status=กำลังดำเนินการ" class="btn btn-sm btn-outline-info" title="กำลังดำเนินการ">ทำเรื่อง</a>
                                        <a href="tickets.php?id=<?= $t['id'] ?>&status=เสร็จสิ้น" class="btn btn-sm btn-outline-success" title="เสร็จสิ้น">เสร็จ</a>
                                        <a href="tickets.php?delete=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันลบ Ticket นี้?')" title="ลบ"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>