<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

/**
 * ---------- จัดการ AJAX: ลบผู้ใช้ ----------
 * action = delete
 */
if (isset($_POST['action'], $_POST['user_id']) && $_POST['action'] === 'delete') {
    $user_id = (int) $_POST['user_id'];

    // ลบข้อมูลในตารางที่อ้างถึง user นี้ก่อน (เช่น members)
    $stmt = $pdo->prepare("DELETE FROM members WHERE user_id = :uid");
    $stmt->execute([':uid' => $user_id]);

    // จากนั้นลบในตาราง users
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :uid");
    $stmt->execute([':uid' => $user_id]);

    echo json_encode(['success' => true]);
    exit;
}

/**
 * ---------- จัดการ AJAX: เปลี่ยน role ----------
 */
if (isset($_POST['change_role']) && isset($_POST['user_id'])) {
    $user_id  = (int)$_POST['user_id'];
    $new_role = $_POST['change_role'];

    if (!in_array($new_role, ['member', 'staff', 'admin'], true)) {
        echo json_encode(['success' => false, 'message' => 'invalid role']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET role = :role WHERE id = :id");
    $stmt->execute([
        ':role' => $new_role,
        ':id'   => $user_id
    ]);

    echo json_encode(['success' => true]);
    exit;
}

// ตรวจสอบการเชื่อมต่อ DB
if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('DB connection not initialized');
}

// ดึงรายชื่อผู้ใช้ทั้งหมด (ยกเว้น pending)
$sql = "
    SELECT
        u.id AS user_id,
        u.username,
        u.role,
        u.status,
        u.created_at,
        m.full_name,
        m.phone,
        m.email
    FROM users u
    LEFT JOIN members m ON m.user_id = u.id
    WHERE u.status <> 'pending'
    ORDER BY u.created_at DESC
";

$stmt  = $pdo->query($sql);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>สิทธิ์การใช้งาน</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- SweetAlert2 + ฟังก์ชันกลาง -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= BASE_URL ?>/assets/js/swal_custom.js"></script>

    <style>
        body {
            font-family: "Sarabun", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
    </style>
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

                    <!-- Page Heading + Tabs -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h3 mb-0 text-gray-800">สิทธิ์การใช้งาน</h1>
                    </div>

                    <ul class="nav nav-pills mb-4">
                        <li class="nav-item">
                            <a class="nav-link" href="manage_member.php">
                                รออนุมัติ
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="manage_roles.php">
                                สิทธิ์การใช้งาน
                            </a>
                        </li>
                    </ul>

                    <!-- Card รายชื่อผู้ใช้ -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">จัดการสิทธิ์และสถานะผู้ใช้</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">

                                <table class="table table-bordered table-hover mb-0" width="100%" cellspacing="0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>ชื่อ</th>
                                            <th>เบอร์โทรศัพท์</th>
                                            <th>อีเมล</th>
                                            <th>บัญชี</th>
                                            <th>สิทธิ์</th>
                                            <th>สถานะ</th>
                                            <th class="text-right">การจัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($users)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">
                                                    ยังไม่มีผู้ใช้ในระบบ (นอกจาก pending)
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($users as $row): ?>
                                                <?php
                                                $uid      = (int)$row['user_id'];
                                                $fullname = $row['full_name'] ?: $row['username'];
                                                $phone    = $row['phone'] ?? '';
                                                $email    = $row['email'] ?? '';
                                                $role     = $row['role'];
                                                $status   = $row['status'];
                                                ?>
                                                <tr id="user-row-<?= $uid ?>">
                                                    <td><?= htmlspecialchars($fullname) ?></td>
                                                    <td><?= htmlspecialchars($phone ?: '-') ?></td>
                                                    <td><?= htmlspecialchars($email ?: '-') ?></td>
                                                    <td><?= htmlspecialchars($row['username']) ?></td>
                                                    <td>
                                                        <select class="form-control form-control-sm w-auto d-inline-block"
                                                            data-current="<?= htmlspecialchars($role) ?>"
                                                            onchange="changeRole(<?= $uid ?>, this)">
                                                            <option value="member" <?= $role === 'member' ? 'selected' : '' ?>>member</option>
                                                            <option value="staff" <?= $role === 'staff'  ? 'selected' : '' ?>>staff</option>
                                                            <option value="admin" <?= $role === 'admin'  ? 'selected' : '' ?>>admin</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <?php if ($status === 'approved'): ?>
                                                            <span class="badge badge-success">อนุมัติแล้ว</span>
                                                        <?php elseif ($status === 'rejected'): ?>
                                                            <span class="badge badge-secondary">ปฏิเสธ</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-warning">
                                                                <?= htmlspecialchars($status) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-right">
                                                        <button type="button"
                                                            class="btn btn-sm btn-danger"
                                                            onclick="deleteUser(<?= $uid ?>)">
                                                            ลบผู้ใช้
                                                        </button>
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

    <script>
        // เปลี่ยน role (ใช้ confirmSave + alertSuccess/alertError จาก swal_custom.js)
        function changeRole(userId, selectEl) {
            const newRole = selectEl.value;
            const oldRole = selectEl.getAttribute('data-current') || newRole;

            confirmSave(() => {
                fetch('manage_roles.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'change_role=' + encodeURIComponent(newRole) +
                            '&user_id=' + encodeURIComponent(userId)
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            selectEl.setAttribute('data-current', newRole);
                            alertSuccess('อัปเดตสิทธิ์ผู้ใช้เรียบร้อยแล้ว');
                        } else {
                            selectEl.value = oldRole;
                            alertError('ไม่สามารถอัปเดตสิทธิ์ได้');
                        }
                    })
                    .catch(() => {
                        selectEl.value = oldRole;
                        alertError('เกิดข้อผิดพลาดในการอัปเดตสิทธิ์');
                    });
            });
        }

        // ลบผู้ใช้ (ใช้ action=delete)
        function deleteUser(userId) {
            confirmSave(() => {
                fetch('manage_roles.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'action=delete&user_id=' + encodeURIComponent(userId)
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            alertSuccess('ลบผู้ใช้เรียบร้อยแล้ว');
                            setTimeout(() => location.reload(), 800);
                        } else {
                            alertError('ไม่สามารถลบผู้ใช้ได้');
                        }
                    })
                    .catch(() => {
                        alertError('เกิดข้อผิดพลาดในการลบผู้ใช้');
                    });
            });
        }
    </script>

</body>

</html>