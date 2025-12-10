<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

$user_id   = $_SESSION['user_id'] ?? null;
$full_name = $_SESSION['full_name'] ?? 'Guest';

$totalSalesAll = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM sales")->fetchColumn();

//ดึงข้อมูลทำกราฟ (Daily / Weekly / Monthly / /
$sqlDaily = "
    SELECT 
        DATE(sale_date) AS d,
        SUM(amount) AS total
    FROM sales
    GROUP BY DATE(sale_date)
    ORDER BY d
";
$stmt = $pdo->query($sqlDaily);
$dailyLabels = [];
$dailyData   = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $dailyLabels[] = $row['d'];
    $dailyData[]   = (float)$row['total'];
}
$sqlWeekly = "
    SELECT
        YEARWEEK(sale_date, 1) AS yw,
        MIN(DATE(sale_date)) AS week_start,
        MAX(DATE(sale_date)) AS week_end,
        SUM(amount) AS total
    FROM sales
    GROUP BY YEARWEEK(sale_date, 1)
    ORDER BY yw
";
$stmt = $pdo->query($sqlWeekly);
$weeklyLabels = [];
$weeklyData   = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $weeklyLabels[] = $row['week_start'] . ' ถึง ' . $row['week_end'];
    $weeklyData[]   = (float)$row['total'];
}
$sqlMonthly = "
    SELECT
        DATE_FORMAT(sale_date, '%Y-%m') AS ym,
        SUM(amount) AS total
    FROM sales
    GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
    ORDER BY ym
";
$stmt = $pdo->query($sqlMonthly);
$monthlyLabels = [];
$monthlyData   = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $monthlyLabels[] = $row['ym'];      // 2025-01
    $monthlyData[]   = (float)$row['total'];
}
$sqlYearly = "
    SELECT
        YEAR(sale_date) AS yy,
        SUM(amount) AS total
    FROM sales
    GROUP BY YEAR(sale_date)
    ORDER BY yy
";
$stmt = $pdo->query($sqlYearly);
$yearlyLabels = [];
$yearlyData   = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $yearlyLabels[] = $row['yy'];       // 2024, 2025
    $yearlyData[]   = (float)$row['total'];
}

?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>แดชบอร์ดยอดขาย</title>

    <style>
        .chart-wrapper {
            position: relative;
            width: 100%;
            height: 360px;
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
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <?php include __DIR__ . '/../includes/header.php'; ?>

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- หัวข้อ -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                        <div>
                            <h1 class="h3 mb-1 text-gray-800">แดชบอร์ดยอดขาย</h1>
                            <p class="mb-0 text-muted small">
                                สรุปยอดขายจากตาราง <strong>sales</strong> สามารถเลือกดูแบบรายวัน / สัปดาห์ / เดือน / ปี และเปลี่ยนรูปแบบกราฟได้
                            </p>
                        </div>
                    </div>

                    <!-- การ์ดสรุปยอดขายรวม -->
                    <div class="row mb-4">
                        <div class="col-xl-4 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        ยอดขายรวมทั้งหมด
                                    </div>
                                    <div class="h4 mb-0 font-weight-bold text-gray-800">
                                        <?= number_format($totalSalesAll, 2) ?> บาท
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- ถ้าจะเพิ่มการ์ดอื่น เช่น จำนวนบิล / ยอดเฉลี่ยต่อบิล เพิ่ม col ได้ -->
                    </div>

                    <!-- กล่องกราฟหลัก -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-md-between">
                            <h6 class="m-0 font-weight-bold text-primary mb-2 mb-md-0">
                                กราฟยอดขายตามช่วงเวลา
                            </h6>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <div class="mr-2 mb-2 mb-md-0">
                                    <label for="timeMode" class="small text-muted mr-1">ช่วงเวลา:</label>
                                    <select id="timeMode" class="form-control form-control-sm d-inline-block w-auto">
                                        <option value="daily">รายวัน</option>
                                        <option value="weekly">รายสัปดาห์</option>
                                        <option value="monthly" selected>รายเดือน</option>
                                        <option value="yearly">รายปี</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="chartType" class="small text-muted mr-1">รูปแบบกราฟ:</label>
                                    <select id="chartType" class="form-control form-control-sm d-inline-block w-auto">
                                        <option value="bar" selected>แท่ง (Bar)</option>
                                        <option value="line">เส้น (Line)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-wrapper">
                                <canvas id="salesMainChart"></canvas>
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

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // ข้อมูลจาก PHP
        const dailyLabels = <?= json_encode($dailyLabels,   JSON_UNESCAPED_UNICODE); ?>;
        const dailyData = <?= json_encode($dailyData); ?>;

        const weeklyLabels = <?= json_encode($weeklyLabels,  JSON_UNESCAPED_UNICODE); ?>;
        const weeklyData = <?= json_encode($weeklyData); ?>;

        const monthlyLabels = <?= json_encode($monthlyLabels, JSON_UNESCAPED_UNICODE); ?>;
        const monthlyData = <?= json_encode($monthlyData); ?>;

        const yearlyLabels = <?= json_encode($yearlyLabels,  JSON_UNESCAPED_UNICODE); ?>;
        const yearlyData = <?= json_encode($yearlyData); ?>;

        const timeModeSelect = document.getElementById('timeMode');
        const chartTypeSelect = document.getElementById('chartType');
        const ctx = document.getElementById('salesMainChart').getContext('2d');

        let salesChart = null;

        function getDatasetByMode(mode) {
            switch (mode) {
                case 'daily':
                    return {
                        labels: dailyLabels,
                            data: dailyData,
                            labelText: 'ยอดขายรายวัน'
                    };
                case 'weekly':
                    return {
                        labels: weeklyLabels,
                            data: weeklyData,
                            labelText: 'ยอดขายรายสัปดาห์'
                    };
                case 'monthly':
                    return {
                        labels: monthlyLabels,
                            data: monthlyData,
                            labelText: 'ยอดขายรายเดือน'
                    };
                case 'yearly':
                    return {
                        labels: yearlyLabels,
                            data: yearlyData,
                            labelText: 'ยอดขายรายปี'
                    };
                default:
                    return {
                        labels: monthlyLabels,
                            data: monthlyData,
                            labelText: 'ยอดขายรายเดือน'
                    };
            }
        }

        function renderChart() {
            const mode = timeModeSelect.value;
            const chartType = chartTypeSelect.value;
            const set = getDatasetByMode(mode);

            if (salesChart) {
                salesChart.destroy();
            }

            salesChart = new Chart(ctx, {
                type: chartType,
                data: {
                    labels: set.labels,
                    datasets: [{
                        label: set.labelText,
                        data: set.data,
                        borderWidth: 2,
                        fill: chartType === 'line' ? false : true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'ยอดขาย (บาท)'
                            },
                            ticks: {
                                callback: function(value) {
                                    return value.toLocaleString() + ' ฿';
                                }
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'ช่วงเวลา'
                            }
                        }
                    }
                }
            });
        }

        timeModeSelect.addEventListener('change', renderChart);
        chartTypeSelect.addEventListener('change', renderChart);

        // เริ่มต้น: แสดงแบบรายเดือน + bar
        renderChart();
    </script>

</body>

</html>