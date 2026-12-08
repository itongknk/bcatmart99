<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - ระบบรับสมัครงาน & บันทึกข้อมูล (SQLite PDO)
// =========================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. เชื่อมต่อฐานข้อมูลผ่าน SQLite ตามคอนฟิกที่กำหนด
$db_file = __DIR__ . '/config/database.sqlite';
$conn = null;
$db_connected = false;

try {
    if (file_exists($db_file)) {
        $conn = new PDO('sqlite:' . $db_file);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db_connected = true;

        // สร้างตาราง applications อัตโนมัติหากยังไม่มี เพื่อป้องกัน Error
        $conn->exec("CREATE TABLE IF NOT EXISTS applications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            job_id INTEGER,
            fullname TEXT NOT NULL,
            email TEXT,
            phone TEXT,
            cover_letter TEXT,
            resume_file TEXT,
            applied_date DATETIME
        )");
    } else {
        die("❌ ไม่พบไฟล์ฐานข้อมูล SQLite ที่เส้นทาง: config/database.sqlite กรุณาตรวจสอบการสร้างฐานข้อมูล");
    }
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}

// ==========================================
// ส่วนที่ 1: ถ้ามีการกดส่งข้อมูล (POST) เข้ามา ให้ทำการบันทึก
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $job_id       = $_POST['job_id'] ?? '';
    $fullname     = $_POST['fullname'] ?? '';
    $email        = $_POST['email'] ?? '';
    $phone        = $_POST['phone'] ?? '';
    $cover_letter = $_POST['cover_letter'] ?? '';
    $applied_date = date('Y-m-d H:i:s');

    // จัดการอัปโหลดไฟล์เรซูเม่
    $resume_filename = "";
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
        $target_dir = "uploads/resumes/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES["resume"]["name"], PATHINFO_EXTENSION);
        $resume_filename = "resume_" . time() . "_" . mt_rand(1000, 9999) . "." . $file_extension;
        $target_file = $target_dir . $resume_filename;

        $allowed_types = ['pdf', 'doc', 'docx'];
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (!move_uploaded_file($_FILES["resume"]["tmp_name"], $target_file)) {
                echo "<script>alert('เกิดข้อผิดพลาดในการอัปโหลดไฟล์เรซูเม่'); window.history.back();</script>";
                exit();
            }
        } else {
            echo "<script>alert('อนุญาตให้อัปโหลดไฟล์สกุล PDF, DOC, DOCX เท่านั้น'); window.history.back();</script>";
            exit();
        }
    } else {
        echo "<script>alert('กรุณาแนบไฟล์เรซูเม่ก่อนส่งใบสมัคร'); window.history.back();</script>";
        exit();
    }

    try {
        // บันทึกข้อมูลลงตาราง applications ด้วย Prepared Statement (PDO)
        $sql = "INSERT INTO applications (job_id, fullname, email, phone, cover_letter, resume_file, applied_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$job_id, $fullname, $email, $phone, $cover_letter, $resume_filename, $applied_date]);

        echo "<script>
                alert('ส่งใบสมัครงานเรียบร้อยแล้ว ขอบคุณครับ'); 
                window.location.href = 'jobs.php';
              </script>";
    } catch (Exception $e) {
        echo "<script>
                alert('เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . addslashes($e->getMessage()) . "'); 
                window.history.back();
              </script>";
    }
    exit();
}

// ==========================================
// ส่วนที่ 2: ถ้าเข้ามาผ่านลิงก์ปกติ (GET มี id) ให้แสดงหน้าฟอร์ม
// ==========================================
$job_id = $_GET['id'] ?? '';
if (empty($job_id)) {
    header("Location: jobs.php");
    exit();
}

// ดึงข้อมูลตำแหน่งงานนั้นๆ มาแสดงหัวข้อให้ผู้สมัครเห็น
$job = null;
try {
    $stmt_job = $conn->prepare("SELECT * FROM job_positions WHERE id = ? LIMIT 1");
    $stmt_job->execute([$job_id]);
    $job = $stmt_job->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        echo "<script>alert('ไม่พบตำแหน่งงานนี้'); window.location.href='jobs.php';</script>";
        exit();
    }
} catch (Exception $e) {
    echo "<script>alert('เกิดข้อผิดพลาดในการดึงข้อมูลตำแหน่งงาน'); window.location.href='jobs.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครงาน: <?php echo htmlspecialchars($job['title']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Prompt', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 py-10">
    <div class="max-w-2xl mx-auto bg-white p-8 rounded-xl shadow-md border border-gray-100">
        <h2 class="text-2xl font-bold text-gray-800 mb-2">📝 สมัครงานตำแหน่ง: <?php echo htmlspecialchars($job['title']); ?></h2>
        <p class="text-gray-500 mb-6">กรอกข้อมูลส่วนตัวและแนบเรซูเม่ของคุณเพื่อสมัครงาน</p>

        <!-- ฟอร์มรับสมัคร (ส่งข้อมูลเข้าไฟล์นี้เองแบบ POST พร้อมแนบ id ไปด้วย) -->
        <form action="submit_application.php?id=<?php echo $job['id']; ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
            <!-- ส่ง Job ID ไปด้วยแบบ Hidden -->
            <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อ - นามสกุล *</label>
                <input type="text" name="fullname" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">อีเมล *</label>
                    <input type="email" name="email" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">เบอร์โทรศัพท์ *</label>
                    <input type="text" name="phone" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">แนะนำตัว / ข้อความถึง HR (Cover Letter)</label>
                <textarea name="cover_letter" rows="4" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">แนบไฟล์เรซูเม่ (PDF, DOC, DOCX) *</label>
                <input type="file" name="resume" accept=".pdf,.doc,.docx" required class="w-full px-3 py-2 border rounded-lg bg-gray-50">
            </div>

            <div class="flex items-center justify-between pt-4">
                <a href="jobs.php" class="text-gray-600 hover:underline">← ย้อนกลับ</a>
                <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-semibold px-6 py-2 rounded-lg transition">
                    🚀 ส่งใบสมัคร
                </button>
            </div>
        </form>
    </div>
</body>
</html>