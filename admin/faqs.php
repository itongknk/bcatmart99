<?php
session_start();
if (!isset($_SESSION['admin_logged'])) { 
    header('Location: login.php'); 
    exit; 
}
include '../config/db.php';

// สร้างตาราง faqs หากยังไม่มี
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS faqs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        question TEXT NOT NULL,
        answer TEXT NOT NULL,
        sort_order INTEGER DEFAULT 0
    )");
} catch (Exception $e) {}

$message = '';

// จัดการลบ FAQ
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: faqs.php?success=deleted');
    exit;
}

// จัดการบันทึก (เพิ่ม/แก้ไข)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id       = intval($_POST['faq_id'] ?? 0);
    $question = trim($_POST['question']);
    $answer   = trim($_POST['answer']);
    $sort     = intval($_POST['sort_order'] ?? 0);

    if (!empty($question) && !empty($answer)) {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE faqs SET question = ?, answer = ?, sort_order = ? WHERE id = ?");
            $stmt->execute([$question, $answer, $sort, $id]);
            $message = "อัปเดตคำถามพบบ่อยเรียบร้อยแล้ว!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO faqs (question, answer, sort_order) VALUES (?, ?, ?)");
            $stmt->execute([$question, $answer, $sort]);
            $message = "เพิ่มคำถามพบบ่อยเรียบร้อยแล้ว!";
        }
    }
}

$edit_faq = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_faq = $stmt->fetch();
}

$faqs = $pdo->query("SELECT * FROM faqs ORDER BY sort_order ASC, id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการคำถามพบบ่อย (FAQ) - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none"><i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด</a>
            <span class="text-white fw-bold">ระบบจัดการคำถามพบบ่อย (FAQ Manager)</span>
        </div>
    </nav>

    <div class="container mb-5" style="max-width: 900px;">
        <?php if (!empty($message)): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

        <div class="card shadow-sm border-0 p-4 bg-white mb-4">
            <h5 class="fw-bold text-primary mb-3"><i class="fas fa-question-circle me-2"></i> <?= $edit_faq ? 'แก้ไขคำถามพบบ่อย' : 'เพิ่มคำถามพบบ่อยใหม่' ?></h5>
            <form method="POST">
                <input type="hidden" name="faq_id" value="<?= $edit_faq['id'] ?? 0 ?>">
                <div class="mb-3">
                    <label class="form-label fw-bold">คำถาม (Question)</label>
                    <input type="text" name="question" class="form-control" required value="<?= htmlspecialchars($edit_faq['question'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">คำตอบ (Answer)</label>
                    <textarea name="answer" class="form-control" rows="3" required><?= htmlspecialchars($edit_faq['answer'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">ลำดับการแสดงผล (Sort Order)</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= htmlspecialchars($edit_faq['sort_order'] ?? 0) ?>">
                </div>
                <button type="submit" class="btn btn-primary fw-bold px-4"><i class="fas fa-save me-1"></i> บันทึกข้อมูล</button>
                <?php if ($edit_faq): ?>
                    <a href="faqs.php" class="btn btn-secondary ms-2">ยกเลิก</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card shadow-sm border-0 p-4 bg-white">
            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-list me-2"></i> รายการคำถามพบบ่อยทั้งหมด</h5>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th width="10%">ลำดับ</th>
                            <th width="35%">คำถาม</th>
                            <th width="40%">คำตอบ</th>
                            <th width="15%" class="text-end">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($faqs)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">ยังไม่มีข้อมูลคำถามพบบ่อย</td></tr>
                        <?php else: ?>
                            <?php foreach ($faqs as $f): ?>
                                <tr>
                                    <td><span class="badge bg-dark"><?= $f['sort_order'] ?></span></td>
                                    <td><strong><?= htmlspecialchars($f['question']) ?></strong></td>
                                    <td class="small text-secondary"><?= nl2br(htmlspecialchars($f['answer'])) ?></td>
                                    <td class="text-end">
                                        <a href="faqs.php?edit=<?= $f['id'] ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                                        <a href="faqs.php?delete=<?= $f['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('ยืนยันลบรายการนี้?')"><i class="fas fa-trash"></i></a>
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