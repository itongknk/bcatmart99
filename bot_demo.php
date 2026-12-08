<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ทดสอบแชทบอท - บิ๊กแคทมาร์ทยโสธร</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f4f7f6; 
            margin: 0; 
            padding: 20px; 
        }
        .container { 
            max-width: 600px; 
            margin: 40px auto; 
            background: white; 
            padding: 25px; 
            border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.08); 
        }
        h2 { 
            color: #333; 
            margin-top: 0; 
            font-size: 22px;
            border-bottom: 2px solid #ff6600;
            padding-bottom: 10px;
        }
        .form-group { 
            margin-bottom: 15px; 
        }
        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: bold; 
            color: #555; 
        }
        textarea { 
            width: 100%; 
            height: 90px; 
            padding: 12px; 
            box-sizing: border-box; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            font-size: 15px;
            resize: vertical;
        }
        textarea:focus {
            border-color: #ff6600;
            outline: none;
        }
        button { 
            background: #ff6600; 
            color: white; 
            border: none; 
            padding: 12px 20px; 
            border-radius: 8px; 
            cursor: pointer; 
            width: 100%; 
            font-size: 16px; 
            font-weight: bold;
            transition: background 0.2s;
        }
        button:hover { 
            background: #e55c00; 
        }
        .result-box { 
            background: #fdf3eb; 
            border-left: 4px solid #ff6600;
            padding: 15px; 
            border-radius: 4px; 
            margin-top: 20px; 
            white-space: pre-wrap; 
            color: #333;
            line-height: 1.6;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>🤖 ทดสอบระบบ AI แชทบอท บิ๊กแคทมาร์ทยโสธร</h2>
    
    <form method="POST">
        <div class="form-group">
            <label>พิมพ์คำถามที่ต้องการทดสอบ:</label>
            <textarea name="question" placeholder="เช่น ร้านเปิดกี่โมง? หรือ เงื่อนไขราคาส่งคืออะไร?"><?php echo isset($_POST['question']) ? htmlspecialchars($_POST['question']) : ''; ?></textarea>
        </div>
        <button type="submit">ส่งคำถามหาบอท</button>
    </form>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['question'])) {
        $user_question = trim($_POST['question']);
        
        // ชี้ไปยังไฟล์ Python ในโฟลเดอร์ ai_backend
        $script_path = __DIR__ . "/ai_backend/bot_service.py";
        
        // คำสั่งรัน Python ผ่าน shell_exec (หากรันไม่ผ่าน สามารถเปลี่ยนคำว่า python เป็น path เต็มของ python.exe ได้ครับ)
        $command = "python " . escapeshellarg($script_path) . " " . escapeshellarg($user_question);
        
        // ประมวลผลและดึงคำตอบ
        $bot_answer = shell_exec($command . " 2>&1");
        
        echo '<div class="result-box">';
        echo '<strong>💬 คำตอบจาก AI:</strong><br><br>';
        if (!empty(trim($bot_answer))) {
            echo htmlspecialchars($bot_answer);
        } else {
            echo 'เกิดข้อผิดพลาดในการเชื่อมต่อกับ Python หรือไม่พบผลลัพธ์การรัน';
        }
        echo '</div>';
    }
    ?>
</div>

</body>
</html>