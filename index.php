<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/db_connect.php';

$user_id   = $_SESSION['user_id'] ?? null;
$user_role = strtolower($_SESSION['role'] ?? 'member');
$full_name = $_SESSION['full_name'] ?? 'Guest';

// จำนวนสมาชิกทั้งหมด
$totalMembers = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();

// ยอดขายรวมทั้งหมด
$totalSales = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM sales")->fetchColumn();

//ดึงข้อมูลทำกราฟภาพรวมยอดขายรายเดือนของปีนี้//
$year = date('Y');

$sqlChart = "
    SELECT 
        DATE_FORMAT(sale_date, '%Y-%m') AS ym,
        SUM(amount) AS total_amount
    FROM sales
    WHERE YEAR(sale_date) = :y
    GROUP BY ym
    ORDER BY ym ASC
";
$stmtChart = $pdo->prepare($sqlChart);
$stmtChart->execute([':y' => $year]);
$rowsChart = $stmtChart->fetchAll();

$chartLabels = [];
$chartData   = [];

foreach ($rowsChart as $row) {
    $ts = strtotime($row['ym'] . '-01');
    $chartLabels[] = date('M Y', $ts);    // เช่น Mar 2025
    $chartData[]   = (float)$row['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>หน้าหลัก - Dashboard</title>
    <style>
        .chart-wrapper {
            position: relative;
            width: 100%;
            height: 320px;
        }

        .chart-wrapper canvas {
            width: 100% !important;
            height: 100% !important;
        }
    </style>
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

                    <!-- การ์ดข้อมูลรวมระบบ -->
                    <div class="row mb-4">

                        <!-- การ์ด: จำนวนสมาชิกทั้งหมด -->
                        <div class="col-xl-6 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        สมาชิกทั้งหมดในระบบ
                                    </div>
                                    <div class="h4 mb-0 font-weight-bold text-gray-800">
                                        <?= (int)$totalMembers ?> คน
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- การ์ด: ยอดขายรวมทั้งหมด -->
                        <div class="col-xl-6 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        ยอดขายรวมทั้งหมด
                                    </div>
                                    <div class="h4 mb-0 font-weight-bold text-gray-800">
                                        <?= number_format($totalSales, 2) ?> บาท
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- กราฟภาพรวมยอดขาย -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                ภาพรวมยอดขายรายเดือน (ปี <?= htmlspecialchars($year) ?>)
                            </h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-3 text-muted small">
                                แสดงยอดขายรวมต่อเดือนของปีนี้ เพื่อดูภาพรวมเท่านั้น ไม่ลงรายละเอียดรายวัน
                            </p>
                            <div class="chart-wrapper">
                                <canvas id="salesOverviewChart"></canvas>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!--Chart.js สำหรับกราฟ -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const salesLabels = <?= json_encode($chartLabels) ?>;
        const salesData = <?= json_encode($chartData) ?>;

        const ctx = document.getElementById('salesOverviewChart').getContext('2d');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: salesLabels,
                datasets: [{
                    label: 'ยอดขายรวม (บาท)',
                    data: salesData,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' ฿';
                            }
                        }
                    }
                }
            }
        });
    </script>

</body>

</html>