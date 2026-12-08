<?php
// กำหนดพาธให้ไฟล์ database.sqlite อยู่ภายในโฟลเดอร์ config/ เดียวกัน
$db_file = __DIR__ . '/database.sqlite';

try {
    // สร้างการเชื่อมต่อ PDO ไปยัง SQLite
    $pdo = new PDO('sqlite:' . $db_file);
    
    // ตั้งค่า Error Mode ให้แสดง Exception เมื่อเกิดข้อผิดพลาดทาง SQL
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // ตั้งค่า Default Fetch Mode เป็น Associative Array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // สร้างตารางอัตโนมัติพร้อมรองรับการเพิ่มสินค้าแบบยังไม่มีรูปภาพ (status เป็น draft)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            site_name TEXT,
            about_text TEXT,
            phone TEXT,
            line_id TEXT,
            footer_text TEXT,
            notice_title TEXT,
            notice_content TEXT,
            enable_ticker INTEGER DEFAULT 1,
            enable_floating_chat INTEGER DEFAULT 1
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            barcode TEXT,
            title TEXT NOT NULL,
            price REAL NOT NULL,
            cost_price REAL,
            unit TEXT,
            category_id INTEGER,
            stock INTEGER DEFAULT 0,
            image TEXT DEFAULT '',
            status TEXT DEFAULT 'draft',
            badge_text TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS pages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT UNIQUE NOT NULL,
            title TEXT NOT NULL,
            content TEXT,
            image TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS menus (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            url TEXT NOT NULL,
            sort_order INTEGER DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS banners (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            image_url TEXT NOT NULL,
            link_url TEXT,
            sort_order INTEGER DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL
        );
    ");

    // ตรวจสอบและสร้างบัญชีผู้ดูแลระบบเริ่มต้น (Username: admin / Password: 1234)
    $admin_check = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    if ($admin_check == 0) {
        $default_user = 'admin';
        $default_pass = password_hash('1234', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $stmt->execute([$default_user, $default_pass]);
    }

    // ตรวจสอบและใส่ข้อมูลตั้งค่าเว็บไซต์เริ่มต้น หากยังไม่มี
    $settings_check = $pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn();
    if ($settings_check == 0) {
        $pdo->exec("INSERT INTO settings (site_name, about_text, phone, line_id, footer_text, enable_ticker, enable_floating_chat) 
                    VALUES ('ShopChamp Promo', 'เว็บไซต์ศูนย์รวมโปรโมชั่นและสินค้าแนะนำ', '081-234-5678', '@shopchamp', 'Copyright 2026 ShopChamp. All rights reserved.', 1, 1)");
    }

} catch (PDOException $e) {
    die("เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล: " . $e->getMessage());
}
?>