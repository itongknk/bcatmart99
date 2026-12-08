<?php
include '../config/db.php';

try {
    // 1. ลบตารางเก่าทิ้งแล้วสร้างใหม่ให้มีคอลัมน์ role ครบถ้วน
    $pdo->exec("DROP TABLE IF EXISTS admins");
    
    $pdo->exec("CREATE TABLE admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL,
        password TEXT NOT NULL,
        role TEXT DEFAULT 'inventory'
    )");

    // 2. เพิ่มบัญชีแอดมินตั้งต้น พร้อมสิทธิ์ super_admin
    $stmt = $pdo->prepare("INSERT INTO admins (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute(['admin', '123456', 'super_admin']);

    echo "<h2 style='color: green;'>✅ ตั้งค่าฐานข้อมูลสำเร็จ!</h2>";
    echo "<p>ตอนนี้สร้างตารางและกำหนดสิทธิ์ super_admin ให้เรียบร้อยแล้ว</p>";
    echo "<a href='login.php' style='font-size: 18px;'>คลิกที่นี่เพื่อไปหน้าเข้าสู่ระบบ</a>";

} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ เกิดข้อผิดพลาด:</h2>";
    echo $e->getMessage();
}
?>