<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

// ป้องกันคนที่ไม่ใช่แอดมินเข้า
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit;
}

// --- ส่วนจัดการ AJAX Request (กดปุ่มอนุมัติ/ปฏิเสธ) ---
if (isset($_POST['action']) && isset($_POST['user_id'])) {

    $status  = ($_POST['action'] === "approve") ? "approved" : "rejected";
    $user_id = intval($_POST['user_id']);

    // ตาราง users ใช้คอลัมน์ id (ไม่ใช่ user_id)
    $stmt = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id");
    $stmt->execute([
        ':status' => $status,
        ':id'     => $user_id
    ]);

    echo json_encode(["success" => true]);
    exit;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('DB connection not initialized');
}

// --- ดึงเฉพาะ users ที่ status = 'pending' + join ข้อมูลจาก members ---
$sql = "
    SELECT 
        u.id AS user_id,
        u.username,
        u.role,
        u.created_at,
        u.status,
        m.full_name,
        m.phone,
        m.email
    FROM users u
    LEFT JOIN members m ON m.user_id = u.id
    WHERE u.status = 'pending'
    ORDER BY u.created_at DESC
";

$stmt  = $pdo->query($sql);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>จัดการสมาชิก (รออนุมัติ)</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

                    <!-- Heading + Tabs -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h3 mb-0 text-gray-800">คำขออนุมัติสมาชิก</h1>
                    </div>

                    <ul class="nav nav-pills mb-4">
                        <li class="nav-item">
                            <a class="nav-link active" href="manage_member.php">
                                รออนุมัติ
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_roles.php">
                                สิทธิ์การใช้งาน
                            </a>
                        </li>
                    </ul>

                    <!-- Card: รายการคำขอ -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                รายการคำขอสมัครสมาชิกที่รออนุมัติ
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover mb-0" width="100%" cellspacing="0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>ผู้สมัคร</th>
                                            <th>เบอร์โทรศัพท์</th>
                                            <th>อีเมล</th>
                                            <th>วันที่สมัคร</th>
                                            <th class="text-right">การจัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($users)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">
                                                    ไม่มีคำขอสมัครสมาชิก
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($users as $row): ?>
                                                <?php
                                                $fullname = $row['full_name'] ?: $row['username'];
                                                $phone    = $row['phone'] ?? '';
                                                $email    = $row['email'] ?? '';
                                                $userId   = (int)$row['user_id'];
                                                ?>
                                                <tr id="user-row-<?= $userId ?>">
                                                    <td><?= htmlspecialchars($fullname) ?></td>
                                                    <td><?= htmlspecialchars($phone ?: '-') ?></td>
                                                    <td><?= htmlspecialchars($email ?: '-') ?></td>
                                                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                                                    <td class="text-right">
                                                        <button
                                                            class="btn btn-sm btn-success"
                                                            data-user-id="<?= $userId ?>"
                                                            data-action="approve">
                                                            อนุมัติ
                                                        </button>
                                                        <button
                                                            class="btn btn-sm btn-danger"
                                                            data-user-id="<?= $userId ?>"
                                                            data-action="reject">
                                                            ปฏิเสธ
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
        document.querySelectorAll('button[data-action]').forEach(btn => {
            btn.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const action = this.getAttribute('data-action'); // approve / reject
                const actionTxt = action === 'approve' ? 'อนุมัติ' : 'ปฏิเสธ';

                // SweetAlert ยืนยันก่อน
                Swal.fire({
                    title: `ยืนยันการ${actionTxt}?`,
                    text: `คุณต้องการ${actionTxt}ผู้ใช้ ID ${userId} หรือไม่?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'ยืนยัน',
                    cancelButtonText: 'ยกเลิก'
                }).then((result) => {

                    if (!result.isConfirmed) {
                        return;
                    }

                    // ส่ง AJAX ไป PHP
                    fetch(window.location.href, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'action=' + encodeURIComponent(action) +
                                '&user_id=' + encodeURIComponent(userId)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {

                                // ลบแถวออกจากตาราง
                                const row = document.getElementById(`user-row-${userId}`);
                                if (row) row.remove();

                                const tbody = document.querySelector('tbody');
                                if (tbody && tbody.querySelectorAll('tr').length === 0) {
                                    tbody.innerHTML =
                                        '<tr><td colspan="5" class="text-center text-muted">ไม่มีคำขอสมัครสมาชิก</td></tr>';
                                }

                                Swal.fire({
                                    icon: 'success',
                                    title: `${actionTxt}สำเร็จ!`,
                                    text: 'ดำเนินการเรียบร้อยแล้ว',
                                    confirmButtonText: 'ตกลง'
                                });

                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'เกิดข้อผิดพลาด',
                                    text: `เกิดข้อผิดพลาดในการ${actionTxt}`,
                                    confirmButtonText: 'ตกลง'
                                });
                            }
                        })
                        .catch(() => {
                            Swal.fire({
                                icon: 'error',
                                title: 'เกิดข้อผิดพลาด',
                                text: `เกิดข้อผิดพลาดในการ${actionTxt}`,
                                confirmButtonText: 'ตกลง'
                            });
                        });
                });
            });
        });
    </script>

</body>

</html>