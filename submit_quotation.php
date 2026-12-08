<?php
session_start();
include 'config/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone         = trim($_POST['phone'] ?? '');
    $item_details  = trim($_POST['item_details'] ?? '');
    
    $attachment_path = '';
    $uploaded_file_full_path = '';

    // 1. ตรวจสอบและจัดการอัปโหลดไฟล์แนบ (ถ้ามี)
    if (isset($_FILES['attachment_file']) && $_FILES['attachment_file']['error'] == 0) {
        $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xls', 'xlsx'];
        $file_ext = strtolower(pathinfo($_FILES['attachment_file']['name'], PATHINFO_EXTENSION));
        $file_size = $_FILES['attachment_file']['size'];
        $max_size = 5 * 1024 * 1024; // จำกัดขนาดไม่เกิน 5 MB

        if (!in_array($file_ext, $allowed_extensions)) {
            echo "<script>alert('ไม่อนุญาตให้อัปโหลดไฟล์ประเภทนี้'); window.history.back();</script>";
            exit;
        }

        if ($file_size > $max_size) {
            echo "<script>alert('ไฟล์มีขนาดใหญ่เกินไป (จำกัดไม่เกิน 5MB)'); window.history.back();</script>";
            exit;
        }

        $filename = 'quotation_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
        $target_dir = 'uploads/';
        
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['attachment_file']['tmp_name'], $target_file)) {
            $attachment_path = $target_file;
            $uploaded_file_full_path = __DIR__ . '/' . $target_file;
        }
    }

    if (!empty($customer_name) && !empty($phone) && !empty($item_details)) {
        try {
            // 2. บันทึกข้อมูลคำขอใบเสนอราคาลงฐานข้อมูล
            $stmt = $pdo->prepare("INSERT INTO quotations (customer_name, phone, item_details, attachment_path, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$customer_name, $phone, $item_details, $attachment_path]);

            // 3. ดึงการตั้งค่าจากตาราง settings สำหรับส่งเมล
            $settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
            $sales_email = trim($settings['sales_email'] ?? '') ?: trim($settings['hr_email'] ?? '');
            $enable_smtp = intval($settings['enable_smtp'] ?? 0);

            // 4. หากเปิดใช้งาน SMTP และมีอีเมลผู้รับ
            if ($enable_smtp === 1 && !empty($sales_email) && !empty($settings['smtp_user']) && !empty($settings['smtp_pass'])) {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = $settings['smtp_host'] ?? 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $settings['smtp_user'];
                    $mail->Password   = $settings['smtp_pass'];
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = intval($settings['smtp_port'] ?? 587);
                    $mail->CharSet    = 'UTF-8';

                    $mail->setFrom($settings['smtp_user'], 'ระบบขอใบเสนอราคา B2B');
                    $mail->addAddress($sales_email);

                    // แนบไฟล์เอกสาร (ถ้ามี)
                    if (!empty($uploaded_file_full_path) && file_exists($uploaded_file_full_path)) {
                        $mail->addAttachment($uploaded_file_full_path, 'Quotation_Doc.' . pathinfo($uploaded_file_full_path, PATHINFO_EXTENSION));
                    }

                    $mail->isHTML(true);
                    $mail->Subject = '📋 มีคำขอใบเสนอราคาใหม่จาก: ' . $customer_name;
                    $mail->Body    = "
                        <h3>มีคำขอใบเสนอราคา / สั่งซื้อสินค้ายกลังเข้ามาใหม่</h3>
                        <p><strong>ชื่อร้านค้า / ผู้ติดต่อ:</strong> {$customer_name}</p>
                        <p><strong>เบอร์โทรศัพท์:</strong> {$phone}</p>
                        <p><strong>รายการสินค้าและจำนวน:</strong><br>" . nl2br(htmlspecialchars($item_details)) . "</p>
                        <p><strong>วันที่ส่งคำขอ:</strong> " . date('d/m/Y H:i') . "</p>
                        <hr>
                        <p><small>* อีเมลฉบับนี้ถูกส่งไปยังฝ่ายขายโดยอัตโนมัติจากหน้าเว็บไซต์</small></p>
                    ";

                    $mail->send();
                } catch (Exception $e) {
                    // หากส่งอีเมลขัดข้อง ข้อมูลยังคงถูกบันทึกลงฐานข้อมูลปกติ
                }
            }

            echo "<script>
                alert('ส่งคำขอใบเสนอราคาเรียบร้อยแล้ว! แอดมินจะติดต่อกลับภายใน 24 ชม.');
                window.location.href = 'index.php';
            </script>";
            exit;

        } catch (Exception $e) {
            echo "<script>
                alert('เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . addslashes($e->getMessage()) . "');
                window.history.back();
            </script>";
            exit;
        }
    } else {
        echo "<script>
            alert('กรุณากรอกข้อมูลผู้ติดต่อ เบอร์โทรศัพท์ และรายการสินค้าให้ครบถ้วน');
            window.history.back();
        </script>";
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}
?>