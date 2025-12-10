<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

// ดึงข้อมูลโปรไฟล์
$stmt = $pdo->prepare("
    SELECT u.username, u.role,
           m.id AS member_id, m.full_name, m.phone, m.email, m.avatar_path
    FROM users u
    LEFT JOIN members m ON m.user_id = u.id
    WHERE u.id = :uid
    LIMIT 1
");
$stmt->execute([':uid' => $user_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) die("ไม่พบข้อมูลโปรไฟล์");

$member_id = $profile['member_id'];
$avatar    = $profile['avatar_path'] ?: BASE_URL . "/uploads/avatars/default.png";


$success = $error = "";

/* อัปโหลดรูปภาพ (เฉพาะหน้า profile)*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {

    if (!empty($_FILES['avatar']['name'])) {

        $fileName = time() . "_" . basename($_FILES['avatar']['name']);
        $targetDir = __DIR__ . "/../uploads/avatars/";
        $targetFile = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($fileType, $allowed)) {
            $error = "อัปโหลดได้เฉพาะไฟล์ JPG, JPEG, PNG, WEBP";
        } else {
            // ย้ายไฟล์
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFile)) {

                $avatarPath = "../uploads/avatars/" . $fileName;

                // อัปเดต DB
                $stmtUp = $pdo->prepare("UPDATE members SET avatar_path = :p WHERE id = :mid");
                $stmtUp->execute([
                    ':p'   => $avatarPath,
                    ':mid' => $member_id
                ]);

                $success = "อัปเดตรูปโปรไฟล์สำเร็จ";
                $avatar = $avatarPath;
            } else {
                $error = "อัปโหลดไฟล์ไม่สำเร็จ";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= BASE_URL ?>/assets/js/swal_custom.js"></script>
    <title>โปรไฟล์ของฉัน</title>
</head>

<body id="page-top">
    <div id="wrapper">

        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">

                <?php include __DIR__ . '/../includes/header.php'; ?>

                <div class="container-fluid">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h3 text-gray-800">โปรไฟล์ของฉัน</h1>

                        <?php if (in_array($_SESSION['role'], ['staff', 'admin'])): ?>
                            <a href="edit.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-user-edit mr-1"></i> จัดการข้อมูลสมาชิก
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>


                    <div class="row">
                        <!-- การ์ดซ้าย -->
                        <div class="col-md-4 mb-4">
                            <div class="card shadow text-center">
                                <div class="card-body">

                                    <img src="<?= htmlspecialchars($avatar) ?>"
                                        class="rounded-circle mb-3"
                                        style="width:140px;height:140px;object-fit:cover;">

                                    <h4 class="font-weight-bold">
                                        <?= htmlspecialchars($profile['full_name'] ?: $profile['username']) ?>
                                    </h4>
                                    <div class="text-muted mb-2">บัญชี: <?= $profile['username'] ?></div>

                                    <span class="badge badge-info text-capitalize">
                                        <?= $profile['role'] ?>
                                    </span>

                                    <!-- ฟอร์มอัปโหลดรูป -->
                                    <form method="post" enctype="multipart/form-data" class="mt-3">
                                        <input type="file" name="avatar" class="form-control mb-2" required>
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            เปลี่ยนรูปโปรไฟล์
                                        </button>
                                    </form>

                                </div>
                            </div>
                        </div>

                        <!-- การ์ดขวา: ข้อมูล -->
                        <div class="col-md-8 mb-4">
                            <div class="card shadow">
                                <div class="card-header">
                                    <h6 class="m-0 font-weight-bold text-primary">ข้อมูลส่วนตัว</h6>
                                </div>
                                <div class="card-body">

                                    <div class="row mb-3">
                                        <div class="col-sm-4 text-muted">ชื่อ - นามสกุล</div>
                                        <div class="col-sm-8"><?= htmlspecialchars($profile['full_name']) ?></div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-sm-4 text-muted">อีเมล</div>
                                        <div class="col-sm-8"><?= htmlspecialchars($profile['email']) ?></div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-sm-4 text-muted">เบอร์โทรศัพท์</div>
                                        <div class="col-sm-8"><?= htmlspecialchars($profile['phone']) ?></div>
                                    </div>

                                </div>
                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </div>

    </div>
</body>
<script>
    document.addEventListener("DOMContentLoaded", () => {

        const form = document.getElementById("memberEditForm");

        if (form) {
            form.addEventListener("submit", function(e) {
                e.preventDefault();

                const fullNameInput = form.querySelector('input[name="full_name"]');
                const fullName = fullNameInput.value.trim();

                if (!fullName) {
                    showErrorAlert("กรุณากรอกชื่อ-นามสกุล", "ข้อมูลไม่ครบ");
                    return;
                }

                showConfirmAlert({
                        title: "ยืนยันการบันทึก?",
                        text: "ต้องการบันทึกการเปลี่ยนแปลงข้อมูลสมาชิกหรือไม่",
                        icon: "question",
                        confirmText: "บันทึก",
                        cancelText: "ยกเลิก"
                    },
                    function() {
                        form.submit();
                    }
                );
            });
        }

        // หลังจาก submit แล้ว PHP เซ็ต $success / $error
        <?php if (!empty($success)): ?>
            showSuccessAlert("<?= htmlspecialchars($success, ENT_QUOTES) ?>");
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            showErrorAlert("<?= htmlspecialchars($error, ENT_QUOTES) ?>");
        <?php endif; ?>
    });
</script>

</html>