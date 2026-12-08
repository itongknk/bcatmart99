<?php
session_start();

// ล้างค่าตัวแปร Session ทั้งหมด
$_SESSION = array();

// ทำลาย Session ทิ้ง
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect กลับไปยังหน้า Login
header('Location: ../jobs.php');
exit;
?>