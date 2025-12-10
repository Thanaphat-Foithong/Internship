<?php
// sales/my_sales.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/db_connect.php';

// ต้องล็อกอิน
$user_id = $_SESSION['user_id'] ?? null;
$role    = $_SESSION['role'] ?? 'member';

if (!$user_id) {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

// หา member_id ของผู้ใช้คนนี้
$stmt = $pdo->prepare("SELECT id FROM members WHERE user_id = :uid LIMIT 1");
$stmt->execute([':uid' => $user_id]);
$member_id = $stmt->fetchColumn();

if (!$member_id) {
    die("ไม่พบข้อมูลสมาชิกของผู้ใช้คนนี้");
}

// รับช่วงวันที่จาก GET (default = เดือนนี้)
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date   = $_GET['end_date']   ?? date('Y-m-t');

// ดึงยอดขายของ member คนนี้
$sql = "
    SELECT id, amount, description, sale_date
    FROM sales
    WHERE member_id = :mid
      AND sale_date BETWEEN :start AND :end
    ORDER BY sale_date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':mid'   => $member_id,
    ':start' => $start_date . ' 00:00:00',
    ':end'   => $end_date   . ' 23:59:59',
]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// คำนวณยอดรวม
$totalAmount = 0;
foreach ($sales as $s) {
    $totalAmount += (float)$s['amount'];
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ยอดขายของฉัน</title>
</head>

<body id="page-top">

    <div id="wrapper">

        <!-- Sidebar -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <?php include __DIR__ . '/includes/header.php'; ?>

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <h1 class="h3 mb-4 text-gray-800">ยอดขายของฉัน</h1>

                    <!-- ฟิลเตอร์วันที่ -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">เลือกช่วงวันที่</h6>
                        </div>
                        <div class="card-body">
                            <form method="get" class="form-row align-items-end">

                                <div class="form-group col-md-4">
                                    <label for="start_date">วันที่เริ่มต้น</label>
                                    <input type="date"
                                        name="start_date"
                                        id="start_date"
                                        value="<?= htmlspecialchars($start_date) ?>"
                                        class="form-control">
                                </div>

                                <div class="form-group col-md-4">
                                    <label for="end_date">วันที่สิ้นสุด</label>
                                    <input type="date"
                                        name="end_date"
                                        id="end_date"
                                        value="<?= htmlspecialchars($end_date) ?>"
                                        class="form-control">
                                </div>

                                <div class="form-group col-md-4">
                                    <button type="submit" class="btn btn-primary mt-4">
                                        แสดงผล
                                    </button>
                                </div>

                            </form>
                        </div>
                    </div>

                    <!-- สรุปยอดรวม -->
                    <div class="card shadow mb-4">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    ยอดขายรวมในช่วงวันที่ที่เลือก
                                </div>
                                <div class="h4 mb-0 font-weight-bold text-gray-800">
                                    <?= number_format($totalAmount, 2) ?> บาท
                                </div>
                            </div>
                            <div class="text-right text-muted small">
                                จำนวนรายการ: <?= count($sales) ?> รายการ
                            </div>
                        </div>
                    </div>

                    <!-- ตารางรายการยอดขาย -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">รายการยอดขาย</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" width="100%" cellspacing="0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>วันที่ขาย</th>
                                            <th class="text-right">จำนวนเงิน (บาท)</th>
                                            <th>รายละเอียด</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($sales)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">
                                                    ยังไม่มียอดขายในช่วงวันที่นี้
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($sales as $s): ?>
                                                <tr>
                                                    <td>
                                                        <?= htmlspecialchars(date('Y-m-d', strtotime($s['sale_date']))) ?>
                                                    </td>
                                                    <td class="text-right">
                                                        <?= number_format($s['amount'], 2) ?>
                                                    </td>
                                                    <td>
                                                        <?= htmlspecialchars($s['description'] ?? '-') ?>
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