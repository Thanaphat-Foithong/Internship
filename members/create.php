<?php
// members/create.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

// อนุญาตเฉพาะ admin เท่านั้น
$role = strtolower($_SESSION['role'] ?? '');
if ($role !== 'admin') {
    header("Location: " . BASE_URL . "/pages/index.php?error=no_permission");
    exit;
}

$errors  = [];
$success = "";

// ค่าเริ่มต้นของฟอร์ม
$user_role = "member";
$full_name = "";
$phone     = "";
$email     = "";

// เมื่อ submit ฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ดึงค่าจากฟอร์ม
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $password2  = $_POST['password_confirm'] ?? '';
    $user_role  = $_POST['role'] ?? 'member';

    $full_name  = trim($_POST['full_name'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');

    // ใช้ email เป็น username
    $username = $email;

    // --- validate เบื้องต้น --- //

    // อีเมลต้องไม่ว่าง และรูปแบบถูกต้อง
    if ($email === '') {
        $errors[] = "กรุณากรอกอีเมล (ใช้เป็นชื่อเข้าใช้ด้วย)";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "รูปแบบอีเมลไม่ถูกต้อง";
    }

    // รหัสผ่าน
    if ($password === '' || $password2 === '') {
        $errors[] = "กรุณากรอกรหัสผ่าน และยืนยันรหัสผ่าน";
    } elseif ($password !== $password2) {
        $errors[] = "รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน";
    }

    // สิทธิ์
    if (!in_array($user_role, ['member', 'staff', 'admin'], true)) {
        $errors[] = "สิทธิ์ผู้ใช้ไม่ถูกต้อง";
    }

    // ชื่อจริง
    if ($full_name === '') {
        $errors[] = "กรุณากรอกชื่อ - นามสกุล";
    }

    // ถ้าไม่ error ในขั้นต้น → ตรวจซ้ำในฐานข้อมูล
    if (empty($errors)) {
        try {
            // เช็คอีเมล/username ซ้ำ
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
            $stmt->execute([':u' => $username]);
            $count = (int)$stmt->fetchColumn();

            if ($count > 0) {
                $errors[] = "อีเมลนี้ถูกใช้ในระบบแล้ว กรุณาใช้อีเมลอื่น";
            }

            if (empty($errors)) {

                // เริ่ม transaction
                $pdo->beginTransaction();

                // 1) บันทึก users (username = email)
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmtUser = $pdo->prepare("
                    INSERT INTO users (username, password_hash, role, status, created_at)
                    VALUES (:username, :password_hash, :role, 'approved', NOW())
                ");
                $stmtUser->execute([
                    ':username'      => $username,   // = email
                    ':password_hash' => $password_hash,
                    ':role'          => $user_role,
                ]);

                $newUserId = (int)$pdo->lastInsertId();

                // 2) บันทึก members (email ใช้ค่าเดียวกัน)
                $stmtMem = $pdo->prepare("
                    INSERT INTO members (user_id, full_name, phone, email, avatar_path, profile_text, created_at)
                    VALUES (:uid, :full_name, :phone, :email, '', '', NOW())
                ");
                $stmtMem->execute([
                    ':uid'       => $newUserId,
                    ':full_name' => $full_name,
                    ':phone'     => $phone,
                    ':email'     => $email,
                ]);

                $pdo->commit();

                // เคลียร์ค่าฟอร์ม
                $user_role = "member";
                $full_name = "";
                $phone     = "";
                $email     = "";

                $success = "สร้างผู้ใช้ใหม่สำเร็จแล้ว";
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>สร้างผู้ใช้ใหม่</title>

    <!-- SweetAlert2 + helper กลาง -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= BASE_URL ?>/assets/js/swal_custom.js"></script>
</head>

<body id="page-top">

    <div id="wrapper">

        <!-- Sidebar -->
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <?php include __DIR__ . '/../includes/header.php'; ?>

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h3 text-gray-800 mb-0">สร้างผู้ใช้ใหม่</h1>
                        <a href="<?= BASE_URL ?>/members/list.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> กลับไปหน้ารายการสมาชิก
                        </a>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">ข้อมูลบัญชีผู้ใช้</h6>
                        </div>
                        <div class="card-body">

                            <form method="post" action="" id="createUserForm">

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="email">อีเมล (ใช้เป็นชื่อเข้าใช้ด้วย)</label>
                                        <input type="email"
                                            id="email"
                                            name="email"
                                            class="form-control"
                                            required
                                            value="<?= htmlspecialchars($email) ?>">
                                    </div>

                                    <div class="form-group col-md-3">
                                        <label for="password">รหัสผ่าน</label>
                                        <input type="password"
                                            id="password"
                                            name="password"
                                            class="form-control"
                                            required>
                                    </div>

                                    <div class="form-group col-md-3">
                                        <label for="password_confirm">ยืนยันรหัสผ่าน</label>
                                        <input type="password"
                                            id="password_confirm"
                                            name="password_confirm"
                                            class="form-control"
                                            required>
                                    </div>
                                </div>

                                <div class="form-group col-md-3 px-0">
                                    <label for="role">สิทธิ์การใช้งาน</label>
                                    <select id="role" name="role" class="form-control">
                                        <option value="member" <?= $user_role === 'member' ? 'selected' : '' ?>>member</option>
                                        <option value="staff" <?= $user_role === 'staff'  ? 'selected' : '' ?>>staff</option>
                                        <option value="admin" <?= $user_role === 'admin'  ? 'selected' : '' ?>>admin</option>
                                    </select>
                                </div>

                                <hr>

                                <h5 class="mb-3">ข้อมูลสมาชิก</h5>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="full_name">ชื่อ - นามสกุล</label>
                                        <input type="text"
                                            id="full_name"
                                            name="full_name"
                                            class="form-control"
                                            required
                                            value="<?= htmlspecialchars($full_name) ?>">
                                    </div>

                                    <div class="form-group col-md-3">
                                        <label for="phone">เบอร์โทรศัพท์</label>
                                        <input type="text"
                                            id="phone"
                                            name="phone"
                                            class="form-control"
                                            value="<?= htmlspecialchars($phone) ?>">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save mr-1"></i> บันทึกผู้ใช้ใหม่
                                </button>

                            </form>

                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const form = document.getElementById("createUserForm");
            if (!form) return;

            form.addEventListener("submit", function(e) {
                e.preventDefault();

                // ใช้ confirmSave() จาก swal_custom.js (ข้อความยืนยันกลาง)
                confirmSave(() => {
                    form.submit();
                });
            });
        });
    </script>

    <?php if (!empty($success)): ?>
        <script>
            alertSuccess("<?= htmlspecialchars($success, ENT_QUOTES) ?>");
        </script>
    <?php endif; ?>

</body>

</html>