<?php
// เปิดการแสดง Error เพื่อเช็กปัญหา
error_reporting(E_ALL);
ini_set('display_errors', 1);

// กำหนด Header ให้ถูกต้อง
header('Content-Type: application/json; charset=utf-8');

// อ่านข้อมูลที่ส่งมาจาก fetch API
$raw_input = file_get_contents('php://input');
$input = json_decode($raw_input, true);

$message = $input['message'] ?? '';

if (empty($message) && isset($_POST['message'])) {
    $message = $_POST['message'];
}

$reply = "สวัสดีครับ! น้องบิ๊กแคท AI ยินดีให้บริการครับ สนใจสอบถามเรื่องสินค้ายกลัง ราคาส่ง หรือขอใบเสนอราคา แจ้งได้เลยนะครับ";

if ($message === '__GREETING__') {
    $reply = "สวัสดีครับ! พี่บิ๊กแคท AI ยินดีต้อนรับสู่ บิ๊กแคท มาร์ท ยโสธร มีอะไรให้ช่วย 24 ชม.ไหมครับ?";
} elseif (!empty($message)) {
    $lower = mb_strtolower(trim($message), 'UTF-8');
    
    // ตรวจสอบคำว่า ราคา หรือ ยกลัง
    if (strpos($lower, 'ราคา') !== false || strpos($lower, 'ยกลัง') !== false) {
        $reply = "สำหรับสินค้ายกลังราคาส่ง สามารถดูตารางเปรียบเทียบราคาในหน้าเว็บไซต์ หรือกดปุ่มขอใบเสนอราคา (B2B) ด้านล่างได้เลยครับ!";
    } 
    // ตรวจสอบคำว่า ติดต่อ, เบอร์, หรือ โทร
    elseif (strpos($lower, 'ติดต่อ') !== false || strpos($lower, 'เบอร์') !== false || strpos($lower, 'โทร') !== false) {
        $reply = "ติดต่อเราได้ที่เบอร์โทรศัพท์ 065-4122102 หรือแอด LINE: @bigcatmart ได้เลยครับ ยินดีให้บริการ";
    } 
    // ตรวจสอบคำว่า otop หรือ ข้าว
    elseif (strpos($lower, 'otop') !== false || strpos($lower, 'ข้าว') !== false) {
        $reply = "ทางบิ๊กแคท มาร์ท มีการสนับสนุนสินค้า OTOP และข้าวหอมมะลิอินทรีย์แท้ 100% จากจังหวัดยโสธรด้วยนะครับ สนใจสั่งยกลังสอบถามได้เลย!";
    } 
	elseif (strpos($lower, 'ชื่อคลัง') !== false || strpos($lower, 'สาขา') !== false) {
        $reply = "บิ๊กแคท มาร์ท ตั้งอยู่ที่ 402/6 ถนนวิทยะธำรงค์ ตำบลในเมือง อำเภอเมืองยโสธร จังหวัดยโสธร 35000 เปิดให้บริการทุกวันครับ!";
    }
    else {
        $reply = "ได้รับข้อความของคุณแล้วครับ: \"" . htmlspecialchars($message) . "\" หากต้องการสั่งซื้อสินค้าด่วนหรือสอบถามราคาพิเศษ สามารถติดต่อ Admin ผ่านทาง LINE ได้ตลอดเวลาครับ!";
    }
}

echo json_encode(['reply' => $reply], JSON_UNESCAPED_UNICODE);
exit;