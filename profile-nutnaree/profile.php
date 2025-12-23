<?php
require_once 'config.php';

// ตรวจสอบการล็อกอิน
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$success = '';
$error = '';

// ดึงข้อมูลผู้ใช้
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// อัพเดทโปรไฟล์
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = clean($_POST['full_name']);
    $email = clean($_POST['email']);
    $bio = clean($_POST['bio']);
    
    if (empty($full_name) || empty($email)) {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } else {
        $update_sql = "UPDATE users SET full_name = ?, email = ?, bio = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sssi", $full_name, $email, $bio, $user_id);
        
        if ($stmt->execute()) {
            $success = 'อัพเดทโปรไฟล์สำเร็จ';
            // รีเฟรชข้อมูล
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        } else {
            $error = 'เกิดข้อผิดพลาดในการอัพเดท';
        }
    }
}

// เปลี่ยนรหัสผ่าน
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];
    
    if (password_verify($current_password, $user['password'])) {
        if (strlen($new_password) >= 6) {
            if ($new_password === $confirm_new_password) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("si", $hashed, $user_id);
                
                if ($stmt->execute()) {
                    $success = 'เปลี่ยนรหัสผ่านสำเร็จ';
                } else {
                    $error = 'เกิดข้อผิดพลาด';
                }
            } else {
                $error = 'รหัสผ่านใหม่ไม่ตรงกัน';
            }
        } else {
            $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
        }
    } else {
        $error = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['username']); ?> - Profile</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="profile-wrapper">
        <!-- Top Navigation Bar -->
        <div class="top-nav">
            <div class="nav-left">
                <h1>PAYAP</h1>
            </div>
            <div class="nav-right">
                <span class="user-greeting">สวัสดี, <?php echo htmlspecialchars($user['username']); ?></span>
                <a href="logout.php" class="logout-btn">ออกจากระบบ</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="profile-content">
            <div class="page-header">
                <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                <p>จัดการข้อมูลโปรไฟล์ของคุณ</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✓ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">✗ <?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Profile Display Card -->
            <div class="profile-card-modern">
                <div class="card-left">
                    <img class="profile-avatar-large" src="me.jpg">
                        <?php 
                        $initials = mb_substr($user['full_name'], 0, 2);
                        echo strtoupper($initials);
                        ?>
                </div>
                <div class="card-right">
                    <div class="profile-detail">
                        <label>ชื่อ</label>
                        <div class="detail-value"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    </div>
                    <div class="profile-detail">
                        <label>ประวัติ</label>
                        <div class="detail-value"><?php echo !empty($user['bio']) ? htmlspecialchars($user['bio']) : 'ไม่มีข้อมูล'; ?></div>
                    </div>
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="stat-label">อีเมล</div>
                            <div class="stat-value"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-label">สมาชิกเมื่อ</div>
                            <div class="stat-value"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Section -->
            <div class="edit-container">
                <div class="edit-card">
                    <div class="card-header">
                        <h3>แก้ไขข้อมูลส่วนตัว</h3>
                    </div>
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-field">
                                <label>ชื่อ-นามสกุล</label>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                            <div class="form-field">
                                <label>อีเมล</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        <div class="form-field">
                            <label>เกี่ยวกับคุณ</label>
                            <textarea name="bio" rows="3" placeholder="บอกเล่าเกี่ยวกับตัวคุณ..."><?php echo htmlspecialchars($user['bio']); ?></textarea>
                        </div>
                        <button type="submit" name="update_profile" class="btn-save">
                            <span>💾</span> บันทึกการเปลี่ยนแปลง
                        </button>
                    </form>
                </div>

                <div class="edit-card">
                    <div class="card-header">
                        <h3>เปลี่ยนรหัสผ่าน</h3>
                    </div>
                    <form method="POST" action="">
                        <div class="form-field">
                            <label>รหัสผ่านปัจจุบัน</label>
                            <input type="password" name="current_password" required>
                        </div>
                        <div class="form-grid">
                            <div class="form-field">
                                <label>รหัสผ่านใหม่</label>
                                <input type="password" name="new_password" required>
                            </div>
                            <div class="form-field">
                                <label>ยืนยันรหัสผ่านใหม่</label>
                                <input type="password" name="confirm_new_password" required>
                            </div>
                        </div>
                        <button type="submit" name="change_password" class="btn-change">
                            <span>🔒</span> เปลี่ยนรหัสผ่าน
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>