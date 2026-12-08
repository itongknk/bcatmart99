<?php
session_start();
if (!isset($_SESSION['admin_logged'])) { 
    header('Location: login.php'); 
    exit; 
}
include '../config/db.php';

if (!is_dir('../uploads')) {
    mkdir('../uploads', 0777, true);
}

// ตรวจสอบและเพิ่มคอลัมน์ที่จำเป็นในฐานข้อมูล
try { $pdo->exec("ALTER TABLE pages ADD COLUMN status TEXT DEFAULT 'published'"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pages ADD COLUMN is_featured INT DEFAULT 0"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE pages ADD COLUMN type TEXT DEFAULT 'update'"); } catch (Exception $e) {}

$message = '';
$error = '';

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM pages WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: pages.php?success=deleted');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? '';
    $title = trim($_POST['title']);
    $slug = trim($_POST['slug']);
    $content = $_POST['content'] ?? '';
    $status = $_POST['status'] ?? 'published';
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $type = $_POST['type'] ?? 'update';

    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
        if(empty($slug)) { $slug = 'page-' . time(); }
    }

    $image = $_POST['old_image'] ?? '';
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $ext = pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION);
        $filename = 'page_' . time() . '.' . $ext;
        $target = '../uploads/' . $filename;
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target)) {
            $image = 'uploads/' . $filename;
        }
    }

    try {
        if (!empty($id)) {
            $stmt = $pdo->prepare("UPDATE pages SET title = ?, slug = ?, image = ?, content = ?, status = ?, is_featured = ?, type = ? WHERE id = ?");
            $stmt->execute([$title, $slug, $image, $content, $status, $is_featured, $type, $id]);
            header('Location: pages.php?success=updated');
            exit;
        } else {
            $stmt = $pdo->prepare("INSERT INTO pages (title, slug, image, content, status, is_featured, type) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $image, $content, $status, $is_featured, $type]);
            header('Location: pages.php?success=created');
            exit;
        }
    } catch (Exception $e) {
        $error = "เกิดข้อผิดพลาด (Slug อาจซ้ำกัน): " . $e->getMessage();
    }
}

// ระบบค้นหาและกรองข้อมูล
$search = trim($_GET['search'] ?? '');
$filter_type = trim($_GET['filter_type'] ?? '');

$query = "SELECT * FROM pages WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR slug LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_type)) {
    $query .= " AND type = ?";
    $params[] = $filter_type;
}

$query .= " ORDER BY id DESC";
$stmt_pages = $pdo->prepare($query);
$stmt_pages->execute($params);
$pages = $stmt_pages->fetchAll();

$edit_data = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการหน้าเพจและบทความองค์กร - Admin Panel</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Summernote Lite CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #F8FAFC;
            font-family: 'Prompt', sans-serif;
            color: #1E293B;
        }
        .card {
            border-radius: 1rem;
            border: none;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        }
        .note-editor.note-frame {
            border-radius: 0.5rem;
            border-color: #CBD5E1;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Navbar -->
    <nav class="navbar navbar-dark bg-primary shadow-sm mb-4">
        <div class="container py-2">
            <a href="dashboard.php" class="navbar-brand text-white text-decoration-none fw-semibold">
                <i class="fas fa-arrow-left me-2"></i> กลับแดชบอร์ด
            </a>
            <span class="text-white fw-bold"><i class="fas fa-file-alt me-2"></i> ระบบจัดการหน้าเพจและคู่มือองค์กร (Helpdesk & CMS)</span>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container flex-grow-1 mb-5" style="max-width: 1300px;">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> 
                <?php 
                    if($_GET['success'] == 'updated') echo "อัปเดตหน้าเพจและบทความเรียบร้อยแล้ว!";
                    elseif($_GET['success'] == 'created') echo "สร้างหน้าเพจหรือบทความใหม่สำเร็จ!";
                    elseif($_GET['success'] == 'deleted') echo "ลบรายการเรียบร้อยแล้ว!";
                    else echo "ดำเนินการสำเร็จเรียบร้อยแล้ว";
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- ฝั่งฟอร์มสร้าง/แก้ไข -->
            <div class="col-lg-5">
                <div class="card p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-primary">
                        <i class="fas <?= $edit_data ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i> 
                        <?= $edit_data ? 'แก้ไขบทความ / หน้าเพจ' : 'สร้างบทความ / หน้าเพจใหม่' ?>
                    </h5>
                    <!-- เพิ่ม onsubmit เพื่อดึงค่าจาก Summernote ลง textarea ก่อนส่งฟอร์ม -->
                    <form method="POST" enctype="multipart/form-data" onsubmit="$('#summernote').val($('#summernote').summernote('code'));">
                        <input type="hidden" name="id" value="<?= $edit_data['id'] ?? '' ?>">
                        <input type="hidden" name="old_image" value="<?= $edit_data['image'] ?? '' ?>">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ชื่อหัวข้อบทความ / หน้าเพจ</label>
                            <input type="text" name="title" class="form-control rounded-3" placeholder="ระบุหัวข้อ..." value="<?= htmlspecialchars($edit_data['title'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Slug (URL ภาษาอังกฤษ)</label>
                            <input type="text" name="slug" class="form-control rounded-3" placeholder="เช่น helpdesk-guide หรือ privacy-policy" value="<?= htmlspecialchars($edit_data['slug'] ?? '') ?>">
                            <div class="form-text small text-muted">หากเว้นว่าง ระบบจะสร้าง Slug จากชื่อหัวข้อให้อัตโนมัติ</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">หมวดหมู่เนื้อหาองค์กร (Type)</label>
                            <select name="type" class="form-select rounded-3">
                                <option value="news" <?= (($edit_data['type'] ?? '') == 'news') ? 'selected' : '' ?>>1. ข่าวสารและประกาศองค์กร (News)</option>
                                <option value="governance" <?= (($edit_data['type'] ?? '') == 'governance') ? 'selected' : '' ?>>2. ธรรมาภิบาลและความโปร่งใส (Governance)</option>
                                <option value="csr" <?= (($edit_data['type'] ?? '') == 'csr') ? 'selected' : '' ?>>3. กิจกรรม CSR และความยั่งยืน (CSR)</option>
                                <option value="partners" <?= (($edit_data['type'] ?? '') == 'partners') ? 'selected' : '' ?>>4. ศูนย์รวมบริการและพันธมิตร (Partners)</option>
                                <option value="support" <?= (($edit_data['type'] ?? '') == 'support') ? 'selected' : '' ?>>5. ศูนย์ช่วยเหลือและบริการ (Support / Helpdesk)</option>
                                <option value="update" <?= (($edit_data['type'] ?? 'update') == 'update') ? 'selected' : '' ?>>บทความทั่วไป / อัปเดต (Update)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">อัปโหลดรูปภาพประกอบหน้าปก</label>
                            <input type="file" name="image_file" class="form-control rounded-3" accept="image/*">
                            <?php if (!empty($edit_data['image'])): ?>
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <img src="../<?= htmlspecialchars($edit_data['image']) ?>" height="50" class="rounded-3 border object-fit-cover">
                                    <span class="small text-muted">รูปภาพปัจจุบัน</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">สถานะการแสดงผล</label>
                            <select name="status" class="form-select rounded-3">
                                <option value="published" <?= (($edit_data['status'] ?? '') == 'published') ? 'selected' : '' ?>>เผยแพร่ทันที (Published)</option>
                                <option value="draft" <?= (($edit_data['status'] ?? '') == 'draft') ? 'selected' : '' ?>>ฉบับร่าง (Draft)</option>
                            </select>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_featured" class="form-check-input" id="featuredCheck" value="1" <?= (($edit_data['is_featured'] ?? 0) == 1) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="featuredCheck">แสดงเป็นข้อมูลแนะนำในหน้าแรก (Featured)</label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">เนื้อหา (รองรับบทความ คู่มือ และจัดรูปแบบ)</label>
                            <textarea name="content" id="summernote" class="form-control"><?= htmlspecialchars($edit_data['content'] ?? '') ?></textarea>
                        </div>

                        <!-- ปุ่มกดดูตัวอย่าง (Preview Mode) -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill w-100 py-2" data-bs-toggle="modal" data-bs-target="#previewModal">
                                <i class="fas fa-eye me-1"></i> ดูตัวอย่างการแสดงผลบนหน้าเว็บ (Preview)
                            </button>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-semibold shadow-sm">
                                <i class="fas fa-save me-1"></i> บันทึกข้อมูล
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="pages.php" class="btn btn-outline-secondary rounded-pill">ยกเลิกการแก้ไข</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ฝั่งตารางรายการบทความ -->
            <div class="col-lg-7">
                <div class="card p-4 bg-white">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center mb-3 gap-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="fas fa-list me-2"></i> รายการหน้าเพจและบทความทั้งหมด</h5>
                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold">ทั้งหมด <?= count($pages) ?> รายการ</span>
                    </div>

                    <!-- ฟอร์มค้นหาและกรอง -->
                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-7">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0 bg-light rounded-end-3" placeholder="ค้นหาชื่อหัวข้อ หรือ Slug..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select name="filter_type" class="form-select bg-light rounded-3">
                                <option value="">-- ทุกหมวดหมู่ --</option>
                                <option value="news" <?= $filter_type == 'news' ? 'selected' : '' ?>>ข่าวสารองค์กร</option>
                                <option value="governance" <?= $filter_type == 'governance' ? 'selected' : '' ?>>ธรรมาภิบาล</option>
                                <option value="csr" <?= $filter_type == 'csr' ? 'selected' : '' ?>>กิจกรรม CSR</option>
                                <option value="partners" <?= $filter_type == 'partners' ? 'selected' : '' ?>>พันธมิตร</option>
                                <option value="support" <?= $filter_type == 'support' ? 'selected' : '' ?>>ศูนย์ช่วยเหลือ</option>
                                <option value="update" <?= $filter_type == 'update' ? 'selected' : '' ?>>บทความทั่วไป</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-grid">
                            <button type="submit" class="btn btn-outline-primary rounded-3" title="ค้นหา"><i class="fas fa-filter"></i></button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="py-3">หัวข้อ / ประเภท</th>
                                    <th class="py-3">สถานะ</th>
                                    <th class="py-3">Slug URL</th>
                                    <th class="text-center py-3">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($pages)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">ไม่พบข้อมูลหน้าเพจหรือบทความในระบบ</td></tr>
                                <?php else: ?>
                                    <?php foreach($pages as $pg): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark mb-1"><?= htmlspecialchars($pg['title']) ?></div>
                                            <?php 
                                                $ptype = $pg['type'] ?? 'update';
                                                $badge_bg = 'secondary';
                                                $badge_text = 'ทั่วไป';
                                                if($ptype == 'news') { $badge_bg = 'info text-dark'; $badge_text = 'ข่าวสารองค์กร'; }
                                                elseif($ptype == 'governance') { $badge_bg = 'primary'; $badge_text = 'ธรรมาภิบาล'; }
                                                elseif($ptype == 'csr') { $badge_bg = 'success'; $badge_text = 'กิจกรรม CSR'; }
                                                elseif($ptype == 'partners') { $badge_bg = 'success'; $badge_text = 'พันธมิตร'; }
                                                elseif($ptype == 'support') { $badge_bg = 'warning text-dark'; $badge_text = 'ศูนย์ช่วยเหลือ'; }
                                            ?>
                                            <span class="badge bg-<?= $badge_bg ?> small"><?= $badge_text ?></span>
                                            <?php if(($pg['is_featured'] ?? 0) == 1): ?>
                                                <span class="badge bg-dark small">แนะนำหน้าแรก</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if(($pg['status'] ?? 'published') == 'published'): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success fw-semibold px-2 py-1">เผยแพร่</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold px-2 py-1">ฉบับร่าง</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="../index.php?slug=<?= htmlspecialchars($pg['slug']) ?>" target="_blank" class="text-decoration-none small text-primary text-truncate d-inline-block" style="max-width: 150px;" title="เปิดดูหน้าเว็บ">
                                                index.php?slug=<?= htmlspecialchars($pg['slug']) ?>
                                            </a>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <a href="pages.php?edit=<?= $pg['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle" style="width: 32px; height: 32px;" title="แก้ไข"><i class="fas fa-edit"></i></a>
                                                <a href="pages.php?delete=<?= $pg['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle" style="width: 32px; height: 32px;" onclick="return confirm('ยืนยันการลบหน้านี้?')" title="ลบ"><i class="fas fa-trash"></i></a>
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
        </div>
    </div>

    <!-- Modal สำหรับดูตัวอย่างหน้าเว็บ (Preview Mode) -->
    <div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="previewModalLabel"><i class="fas fa-eye me-2"></i> ตัวอย่างการแสดงผลบนหน้าเว็บไซต์</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <h2 id="prevTitle" class="fw-bold text-dark mb-3">ชื่อหัวข้อบทความ</h2>
                        <hr>
                        <div id="prevContent" class="content-body text-secondary lh-lg" style="min-height: 200px;">
                            <!-- เนื้อหาจาก Editor จะแสดงที่นี่ -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <script>
        $(document).ready(function() {
            // เปิดใช้งาน Summernote Editor
            $('#summernote').summernote({
                placeholder: 'พิมพ์เนื้อหา คู่มือ หรือรายละเอียดที่นี่...',
                tabsize: 2,
                height: 380,
                toolbar: [
                    ['style', ['style']], 
                    ['font', ['fontname', 'fontsize', 'bold', 'underline', 'italic', 'strikethrough', 'clear']], 
                    ['color', ['forecolor', 'backcolor']], 
                    ['para', ['ul', 'ol', 'paragraph', 'height']], 
                    ['table', ['table']], 
                    ['insert', ['link', 'picture', 'video', 'hr']], 
                    ['view', ['fullscreen', 'codeview', 'help']] 
                ],
                fontNames: ['Prompt', 'Sarabun', 'Tahoma', 'Arial', 'Cordia New'],
                fontNamesIgnoreCheck: ['Prompt', 'Sarabun'],
                fontSizeUnits: ['px', 'pt']
            });

            // ดึงค่ามาแสดงใน Modal Preview เมื่อกดปุ่มดูตัวอย่าง
            $('#previewModal').on('show.bs.modal', function () {
                let titleVal = $('input[name="title"]').val() || 'ยังไม่ได้ระบุหัวข้อ';
                let contentVal = $('#summernote').summernote('code');
                
                $('#prevTitle').text(titleVal);
                $('#prevContent').html(contentVal);
            });
        });
    </script>
</body>
</html>