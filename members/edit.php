<?php
// members/edit.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

$loginRole    = strtolower($_SESSION['role'] ?? '');
$loginUserId  = $_SESSION['user_id'] ?? null;

// ❗ ต้องมี user_id ส่งมาใน URL เวลา admin/staff จะแก้ไขคนอื่น
if (!isset($_GET['user_id'])) {
    // ถ้าไม่ส่งมาก็เด้งกลับ
    header("Location: " . BASE_URL . "/members/list.php");
    exit;
}

$targetUserId = (int) $_GET['user_id'];

// ---- เช็คสิทธิ์การเข้าถึง ---- //
// ให้ admin แก้ไขได้ทุกคน
// ให้ staff แก้ได้ ยกเว้น user ที่เป็น admin
// ถ้าเป็น member ปกติ ไม่ควรเข้าหน้านี้เลย (กันไว้ก่อน)
if (!in_array($loginRole, ['admin', 'staff'], true)) {
    header("Location: " . BASE_URL . "/pages/index.php");
    exit;
}

// ดึงข้อมูล user + member ที่จะถูกแก้ไข
$sql = "
    SELECT 
        u.id AS user_id,
        u.username,
        u.role,
        u.status,
        u.created_at AS user_created,

        m.full_name,
        m.phone,
        m.email,
        m.profile_text,
        m.avatar_path,
        m.created_at AS member_created
    FROM users u
    INNER JOIN members m ON m.user_id = u.id
    WHERE u.id = :uid
    LIMIT 1
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $targetUserId]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    // ไม่เจอ member ตาม id
    header("Location: " . BASE_URL . "/members/list.php");
    exit;
}

// ถ้าเป็น staff ห้ามแก้ admin
if ($loginRole === 'staff' && strtolower($member['role']) === 'admin') {
    header("Location: " . BASE_URL . "/members/list.php");
    exit;
}

// --- รับค่าจากฟอร์มแล้ว UPDATE --- //
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name    = trim($_POST['full_name'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $profile_text = trim($_POST['profile_text'] ?? '');

    // (ตรงนี้แล้วแต่จะ validate เพิ่มเอง)

    if (empty($errors)) {
        $sqlUpdate = "
            UPDATE members
            SET full_name = :full_name,
                phone = :phone,
                email = :email,
                profile_text = :profile_text
            WHERE user_id = :uid
        ";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ':full_name'    => $full_name,
            ':phone'        => $phone,
            ':email'        => $email,
            ':profile_text' => $profile_text,
            ':uid'          => $targetUserId,   // ❗ ใช้ targetUserId ไม่ใช่ session
        ]);

        $success = "บันทึกข้อมูลเรียบร้อยแล้ว";

        // อัปเดตตัวแปร $member ให้เป็นค่าใหม่ (ถ้าจะใช้แสดงต่อ)
        $member['full_name']    = $full_name;
        $member['phone']        = $phone;
        $member['email']        = $email;
        $member['profile_text'] = $profile_text;
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>แก้ไขข้อมูลสมาชิก</title>
</head>

<body id="page-top">

    <div id="wrapper">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <?php include __DIR__ . '/../includes/header.php'; ?>

                <div class="container-fluid">

                    <h1 class="h3 mb-4 text-gray-800">แก้ไขข้อมูลสมาชิก</h1>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <div class="card shadow mb-4">
                        <div class="card-body">
                            <form method="post" action="">
                                <!-- ไม่จำเป็นต้อง hidden user_id ก็ได้ เพราะเราเอาจาก $_GET อยู่แล้ว 
                                 แต่หากอยากเก็บก็ใส่ hidden ไว้เฉย ๆ -->
                                <!-- <input type="hidden" name="user_id" value="<?= $member['user_id'] ?>"> -->

                                <div class="form-group">
                                    <label>ชื่อ-สกุล</label>
                                    <input type="text" name="full_name" class="form-control"
                                        value="<?= htmlspecialchars($member['full_name'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>โทรศัพท์</label>
                                    <input type="text" name="phone" class="form-control"
                                        value="<?= htmlspecialchars($member['phone'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>อีเมล</label>
                                    <input type="email" name="email" class="form-control"
                                        value="<?= htmlspecialchars($member['email'] ?? '') ?>">
                                </div>

                                <button type="submit" class="btn btn-primary">บันทึก</button>
                                <a href="list.php" class="btn btn-secondary">กลับไปหน้ารายการสมาชิก</a>
                            </form>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>

</body>

</html>