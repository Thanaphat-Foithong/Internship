<?php
// members/list.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

// ✔ อนุญาตเฉพาะ staff / admin
$role = strtolower($_SESSION['role'] ?? '');
if (!in_array($role, ['staff', 'admin'], true)) {
    // ถ้าไม่ใช้ BASE_URL ก็ใช้ path เดิมได้
    header("Location: " . BASE_URL . "/pages/index.php");
    exit;
}

// ✔ ดึงเฉพาะคนที่เป็น "สมาชิกแล้ว" เท่านั้น (approved และมีข้อมูล members)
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
    WHERE u.status = 'approved'
    ORDER BY u.created_at DESC
";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>รายการสมาชิก</title>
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

                    <h1 class="h3 mb-4 text-gray-800">รายการสมาชิกทั้งหมด</h1>
                    <?php if ($role === 'admin'): ?>
                        <div class="mb-3 text-right">
                            <a href="../members/create.php" class="btn btn-success btn-sm">
                                <i class="fas fa-user-plus mr-1"></i> สร้างผู้ใช้ใหม่
                            </a>
                        </div>
                    <?php endif; ?>
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                รายชื่อสมาชิกที่อนุมัติแล้ว
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>ชื่อ</th>
                                            <th>โทรศัพท์</th>
                                            <th>อีเมล</th>
                                            <th>บัญชี</th>
                                            <th>บทบาท</th>
                                            <th>วันที่สมัคร</th>
                                            <th class="text-right">การจัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($rows)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">
                                                    ไม่พบข้อมูลสมาชิก
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($rows as $u): ?>
                                                <?php
                                                $userId    = (int)$u['user_id'];
                                                $userRole  = strtolower($u['role']);
                                                $canManage = ($role === 'admin') || ($role === 'staff' && $userRole !== 'admin');
                                                ?>
                                                <tr>
                                                    <!-- ชื่อ -->
                                                    <td><?= htmlspecialchars($u['full_name'] ?: '-') ?></td>

                                                    <!-- โทรศัพท์ -->
                                                    <td><?= htmlspecialchars($u['phone'] ?: '-') ?></td>

                                                    <!-- อีเมล -->
                                                    <td><?= htmlspecialchars($u['email'] ?: '-') ?></td>

                                                    <!-- username -->
                                                    <td><?= htmlspecialchars($u['username']) ?></td>

                                                    <!-- บทบาท -->
                                                    <td>
                                                        <span class="badge badge-secondary text-capitalize">
                                                            <?= htmlspecialchars($userRole) ?>
                                                        </span>
                                                    </td>

                                                    <!-- วันที่สมัคร -->
                                                    <td><?= htmlspecialchars($u['user_created']) ?></td>

                                                    <!-- การจัดการ -->
                                                    <td class="text-right">
                                                        <?php if ($canManage): ?>
                                                            <a href="../members/edit.php?user_id=<?= $userId ?>"
                                                                class="btn btn-sm btn-primary">
                                                                แก้ไข
                                                            </a>
                                                            <a href="../members/delete.php?user_id=<?= $userId ?>"
                                                                class="btn btn-sm btn-danger"
                                                                onclick="return confirm('ยืนยันการลบสมาชิกคนนี้หรือไม่?');">
                                                                ลบ
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted small">ไม่มีสิทธิ์</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

</body>

</html>