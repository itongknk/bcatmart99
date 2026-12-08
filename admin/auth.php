import os

os.makedirs('admin', exist_ok=True)
auth_code = """<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ตรวจสอบสถานะการเข้าสู่ระบบ (Admin หรือ User)
if (!isset($_SESSION['admin_logged']) && !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
"""

file_path = 'admin/auth.php'
with open(file_path, 'w', encoding='utf-8') as f:
    f.write(auth_code)

print(f"File created at {file_path}")