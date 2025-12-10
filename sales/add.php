<?php
// sale/add.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

$role    = $_SESSION['role']    ?? null;
$user_id = $_SESSION['user_id'] ?? null;

// ให้เฉพาะ staff / admin เข้าได้
if (!$user_id || !in_array($role, ['staff', 'admin'])) {
    header("Location: ../pages/login.php");
    exit;
}

// ดึงรายชื่อสมาชิกมาให้เลือก
$stmt    = $pdo->query("SELECT id, full_name FROM members ORDER BY full_name");
$members = $stmt->fetchAll();

$success = $error = "";

// ถ้ามีการ submit ฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $member_id   = $_POST['member_id']   ?? '';
    $sale_date   = $_POST['sale_date']   ?? '';
    $amount      = $_POST['amount']      ?? '';
    $description = $_POST['description'] ?? '';

    if (empty($member_id) || empty($sale_date) || $amount === '') {
        $error = "กรุณากรอกข้อมูลให้ครบ (สมาชิก, วันที่, จำนวนเงิน)";
    } elseif (!is_numeric($amount) || $amount < 0) {
        $error = "จำนวนเงินต้องเป็นตัวเลข และไม่ติดลบ";
    } else {
        $stmtInsert = $pdo->prepare("
            INSERT INTO sales (member_id, amount, description, sale_date)
            VALUES (:mid, :amt, :desc, :sdate)
        ");
        $stmtInsert->execute([
            ':mid'   => $member_id,
            ':amt'   => $amount,
            ':desc'  => $description,
            ':sdate' => $sale_date . ' 00:00:00'
        ]);

        $success = "บันทึกยอดขายสำเร็จแล้ว";
        $_POST = []; // ล้างฟอร์ม
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>เพิ่มยอดขาย</title>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- JS รวมฟังก์ชัน SweetAlert (ต้องมี confirmSave(), alertSuccess() อยู่ในนี้) -->
    <script src="<?= BASE_URL ?>/assets/js/swal_custom.js"></script>
</head>

<body id="page-top">

    <div id="wrapper">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <?php include __DIR__ . '/../includes/header.php'; ?>

                <div class="container-fluid">
                    <h1 class="h3 mb-4 text-gray-800">เพิ่มข้อมูลยอดขาย (Staff / Admin)</h1>

                    <!-- FORM -->
                    <div class="card shadow mb-4" style="max-width: 640px;">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">ฟอร์มเพิ่มยอดขาย</h6>
                        </div>
                        <div class="card-body">

                            <form method="post" id="saleForm">

                                <div class="form-group">
                                    <label for="member_id">เลือกสมาชิก</label>
                                    <select name="member_id" id="member_id" class="form-control" required>
                                        <option value="">-- เลือกสมาชิก --</option>
                                        <?php foreach ($members as $m): ?>
                                            <option value="<?= $m['id'] ?>"
                                                <?= (isset($_POST['member_id']) && $_POST['member_id'] == $m['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($m['full_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="sale_date">วันที่ขาย</label>
                                    <input type="date"
                                        name="sale_date"
                                        id="sale_date"
                                        value="<?= htmlspecialchars($_POST['sale_date'] ?? date('Y-m-d')) ?>"
                                        class="form-control"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label for="amount">จำนวนเงิน (บาท)</label>
                                    <input type="number"
                                        step="0.01"
                                        min="0"
                                        name="amount"
                                        id="amount"
                                        value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>"
                                        class="form-control"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label for="description">รายละเอียดเพิ่มเติม (ถ้ามี)</label>
                                    <input type="text"
                                        name="description"
                                        id="description"
                                        value="<?= htmlspecialchars($_POST['description'] ?? '') ?>"
                                        class="form-control">
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    บันทึกยอดขาย
                                </button>

                            </form>

                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- ยืนยันก่อน submit ด้วย confirmSave() -->
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const form = document.getElementById("saleForm");

            if (!form) return;

            form.addEventListener("submit", function(e) {
                e.preventDefault(); // กันไม่ให้ส่งฟอร์มทันที

                confirmSave(() => {
                    form.submit(); // ถ้ากด "บันทึก" ใน SweetAlert ค่อยส่งฟอร์มจริง
                });
            });

            <?php if (!empty($success)): ?>
                alertSuccess("<?= htmlspecialchars($success, ENT_QUOTES) ?>");
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                alertError("<?= htmlspecialchars($error, ENT_QUOTES) ?>");
            <?php endif; ?>
        });
    </script>

</body>

</html>