<?php
// =========================================================================
// บิ๊กแคท มาร์ท (Big Cat Mart) - หน้าแสดงรายละเอียดตำแหน่งงาน (job_detail.php)
// =========================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_file = __DIR__ . '/config/database.sqlite';
$job = null;
$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$site_settings = [];

try {
    if (file_exists($db_file)) {
        $pdo = new PDO('sqlite:' . $db_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // 1. ดึงข้อมูลการตั้งค่าเว็บไซต์จากตาราง settings (ป้องกัน Error ตัวแปรไม่ถูกประกาศ)
        try {
            $stmt_set = $pdo->query("SELECT * FROM settings LIMIT 1");
            $site_settings = $stmt_set->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            $site_settings = [];
        }
        
        // 2. ดึงข้อมูลตำแหน่งงานตาม ID ที่ส่งมา
        if ($job_id > 0) {
            $stmt = $pdo->prepare("SELECT * FROM job_positions WHERE id = ?");
            $stmt->execute([$job_id]);
            $job = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // ถ้าหา ID นั้นไม่เจอ ให้ดึงตำแหน่งงานล่าสุดตัวแรกมาแสดงแทนอัตโนมัติ
        if (!$job) {
            $stmt = $pdo->query("SELECT * FROM job_positions ORDER BY id DESC LIMIT 1");
            $job = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
} catch (Exception $e) {
    $job = null;
}

// กำหนดค่าตัวแปรป้องกัน Warning
$site_name   = !empty($site_settings['site_name']) ? $site_settings['site_name'] : 'บิ๊กแคท มาร์ท';
$site_slogan = !empty($site_settings['site_slogan']) ? $site_settings['site_slogan'] : 'Big Cat Mart Enterprise';
$site_logo   = !empty($site_settings['site_logo']) ? $site_settings['site_logo'] : '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $job ? htmlspecialchars($job['title']) : 'ไม่พบตำแหน่งงาน' ?> | <?= htmlspecialchars($site_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
	<link rel="icon" type="image/png" href="image/cat-favicon.png?v=2">
    <link rel="shortcut icon" type="image/png" href="image/cat-favicon.png?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Prompt', 'sans-serif'] } } } }</script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col justify-between">
    
    <!-- Header / Navbar พร้อมโลโก้และจัดวางปุ่ม "ดูตำแหน่งงานอื่นๆ" ให้สวยงามลงตัว -->
    <header class="bg-slate-900 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-24 flex items-center justify-between">
            
            <!-- โลโก้และชื่อแบรนด์ -->
            <a href="index.php?slug=home" class="flex items-center space-x-4 text-decoration-none group">
                <?php if (!empty($site_logo)): ?>
                    <img src="<?= htmlspecialchars($site_logo) ?>" alt="Logo" style="height: 90px; width: auto; object-fit: contain;" class="rounded-xl">
                <?php else: ?>
                    <div class="bg-amber-500 text-slate-950 p-3.5 rounded-2xl font-bold text-2xl shadow-md group-hover:scale-105 transition flex items-center justify-center">
                        <i class="fa-solid fa-cat"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <span class="text-2xl font-extrabold tracking-tight text-white block leading-tight"><?= htmlspecialchars($site_name) ?></span>
                    <span class="text-xs text-amber-400 font-bold tracking-wider uppercase"><?= htmlspecialchars($site_slogan) ?></span>
                </div>
            </a>

            <!-- ปุ่มเมนูด้านขวา (จัดฟอนต์และระยะห่างปุ่ม "ดูตำแหน่งงานอื่นๆ" ให้เรียบร้อย) -->
            <div class="flex items-center gap-3">
                <a href="index.php?slug=home" class="hidden sm:flex items-center gap-2 bg-slate-800 hover:bg-slate-700 text-slate-200 px-4 py-2.5 rounded-xl text-sm font-bold transition">
                    <i class="fa-solid fa-house"></i> หน้าแรก
                </a>
                <a href="jobs.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 px-4.5 py-2.5 rounded-xl text-sm font-bold transition flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-arrow-left"></i> ดูตำแหน่งงานอื่นๆ
                </a>
            </div>

        </div>
    </header>

    <main class="flex-grow max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <?php if ($job): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 md:p-10 space-y-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="bg-amber-500 text-slate-950 text-xs font-bold px-3 py-1 rounded-md"><?= htmlspecialchars($job['badge'] ?? 'รับสมัคร') ?></span>
                    <span class="bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1 rounded-md"><?= htmlspecialchars($job['department'] ?? 'General') ?></span>
                </div>
                
                <h1 class="text-2xl md:text-3xl font-bold text-slate-900"><?= htmlspecialchars($job['title']) ?></h1>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-100 text-sm">
                    <div><span class="text-slate-400 block text-xs">สถานที่ปฏิบัติงาน</span><strong class="text-slate-700"><?= htmlspecialchars($job['location'] ?? 'สำนักงานใหญ่ (ยโสธร)') ?></strong></div>
                    <div><span class="text-slate-400 block text-xs">ประเภทการจ้าง</span><strong class="text-slate-700"><?= htmlspecialchars($job['type'] ?? 'เต็มเวลา') ?></strong></div>
                    <div><span class="text-slate-400 block text-xs">อัตราเงินเดือน</span><strong class="text-emerald-600"><?= htmlspecialchars($job['salary'] ?? 'ตามโครงสร้างบริษัท') ?></strong></div>
                </div>

                <div>
                    <h3 class="font-bold text-slate-900 mb-2">รายละเอียดงานและหน้าที่ความรับผิดชอบ (JD)</h3>
                    <div class="text-slate-600 text-sm leading-relaxed whitespace-pre-line bg-slate-50/50 p-4 rounded-xl border border-slate-100">
                        <?= nl2br(htmlspecialchars($job['description'])) ?>
                    </div>
                </div>

                <?php if (!empty($job['file_path'])): ?>
                    <div>
                        <a href="<?= htmlspecialchars($job['file_path']) ?>" target="_blank" class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 rounded-xl text-sm font-medium transition">
                            <i class="fa-regular fa-file-pdf text-red-500"></i> ดาวน์โหลดเอกสารรายละเอียดงาน (JD PDF)
                        </a>
                    </div>
                <?php endif; ?>

                <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row gap-4">
                    <a href="submit_application.php?id=<?= $job['id'] ?>" class="flex-1 text-center bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold py-3 px-6 rounded-xl transition shadow flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i> สมัครงานตำแหน่งนี้ทันที
                    </a>
                    <a href="jobs.php" class="text-center bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold py-3 px-6 rounded-xl transition">
                        กลับหน้าตำแหน่งงาน
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-12 text-center space-y-4">
                <i class="fa-solid fa-triangle-exclamation text-amber-500 text-4xl"></i>
                <h2 class="text-xl font-bold text-slate-900">ไม่พบข้อมูลประกาศงานที่คุณต้องการ</h2>
                <p class="text-sm text-slate-500">ประกาศนี้อาจถูกปิดรับสมัครแล้ว หรือลิงก์การเข้าถึงไม่ถูกต้อง</p>
                <a href="jobs.php" class="inline-block bg-slate-900 text-white font-medium px-6 py-2.5 rounded-xl text-sm transition">กลับสู่หน้าพิจารณาตำแหน่งงานทั้งหมด</a>
            </div>
        <?php endif; ?>
    </main>

    <footer class="bg-slate-900 text-slate-400 text-sm border-t border-slate-800 py-6 text-center text-xs">
        &copy; <?= date('Y') ?> <?= htmlspecialchars($site_name) ?>. All rights reserved.
    </footer>
</body>
</html>