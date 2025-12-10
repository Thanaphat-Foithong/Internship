<?php
// login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/db_connect.php";

$errors = [];
$email  = "";

// // ถ้าล็อกอินอยู่แล้ว → ส่งไปหน้า index.php ทุกบทบาท
// if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
//     header("Location: /index.php");
//     exit;
// }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // เช็คค่าว่าง
    if ($email === '' || $password === '') {
        $errors[] = "กรุณากรอกอีเมลและรหัสผ่าน";
    }

    // เช็ค format email
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "รูปแบบอีเมลไม่ถูกต้อง";
    }

    if (empty($errors)) {

        try {
            // ใช้ email เป็น username
            $username = $email;

            $sql = "
                SELECT 
                    u.id,
                    u.username,
                    u.password_hash,
                    u.role,
                    u.status,
                    m.full_name,
                    m.avatar_path
                FROM users u
                LEFT JOIN members m ON m.user_id = u.id
                WHERE u.username = :username
                LIMIT 1
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = "อีเมลหรือรหัสผ่านไม่ถูกต้อง";
            } else {
                // เช็คสถานะการอนุมัติ
                if ($user['status'] !== 'approved') {
                    if ($user['status'] === 'pending') {
                        $errors[] = "บัญชีของคุณยังไม่ได้รับการอนุมัติจากผู้ดูแลระบบ";
                    } else {
                        $errors[] = "ไม่สามารถเข้าสู่ระบบได้ กรุณาติดต่อผู้ดูแลระบบ";
                    }
                } else {
                    // ล็อกอินสำเร็จ → เก็บข้อมูล session
                    $_SESSION['user_id']      = $user['id'];
                    $_SESSION['username']     = $user['username'];
                    $_SESSION['role']         = $user['role']; // ใช้ตรงนี้ไปเช็คที่ sidebar
                    $_SESSION['full_name']    = $user['full_name'] ?? '';
                    $_SESSION['avatar_path']  = $user['avatar_path'] ?? '../uploads/avatars/kulisara_logo.png';

                    header("Location: index.php");
                    exit;
                }
            }
        } catch (PDOException $e) {
            $errors[] = "เกิดข้อผิดพลาดในการเข้าสู่ระบบ: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - ระบบข้อมูลยอดขายสินค้า</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Sarabun', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col md:flex-row">

    <!-- ฝั่งซ้าย (ข้อมูล/โลโก้) -->
    <div class="flex-1 bg-gradient-to-br from-sky-100 to-white p-8 md:p-10 flex flex-col">
        <div class="flex flex-col md:flex-row items-center gap-5 mb-8">
            <img src="uploads/kulisara_logo.png" class="w-24 h-auto object-contain" alt="logo">
            <div class="text-center md:text-left">
                <h1 class="text-[30px] font-semibold text-[#2a76cc] leading-tight">Internship</h1>
                <h2 class="text-[22px] text-[#2b9bba] tracking-wide">Deena Solution</h2>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-md p-7 md:p-8 flex-1">
            <h3 class="text-[20px] font-semibold text-gray-800 mb-4">
                เข้าสู่ระบบเพื่อดูข้อมูลยอดขายสินค้า
            </h3>
            <p class="text-[16px] text-gray-700 leading-relaxed mb-4">
                สำหรับสมาชิกที่ผ่านการอนุมัติจากผู้ดูแลระบบแล้ว สามารถเข้าสู่ระบบได้ด้วยอีเมลและรหัสผ่านที่ใช้สมัครสมาชิก
            </p>

            <ul class="list-disc pl-5 space-y-2 text-[16px] text-gray-800">
                <li>สมาชิกทั่วไป (Member) : ดูข้อมูลที่เกี่ยวข้องกับตนเอง</li>
                <li>เจ้าหน้าที่ (Staff) : จัดการข้อมูลบางส่วนที่ได้รับมอบหมาย</li>
                <li>ผู้ดูแลระบบ (Admin) : จัดการระบบ ตรวจสอบคำขอสมัครสมาชิก</li>
            </ul>
        </div>
    </div>

    <!-- ฝั่งขวา (ฟอร์มล็อกอิน) -->
    <div class="flex-1 bg-gradient-to-br from-yellow-50 to-pink-100 flex items-center justify-center p-8 md:p-12 relative overflow-hidden">
        <!-- วงกลมเบลอ -->
        <div class="pointer-events-none absolute -top-40 -right-40 w-[450px] h-[450px] bg-white/40 rounded-full"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 w-[320px] h-[320px] bg-white/30 rounded-full"></div>

        <div class="relative z-10 w-full max-w-md bg-white rounded-[30px] shadow-2xl px-8 pt-8 pb-10">

            <h2 class="text-2xl font-semibold text-gray-800 mb-6 text-center">
                เข้าสู่ระบบ
            </h2>

            <?php if (!empty($errors)): ?>
                <div class="mb-4 rounded-lg bg-red-50 text-red-700 text-sm px-3 py-2 space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <div>- <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="" class="space-y-4">

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-800 mb-2">
                        อีเมล
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-0 w-11 h-11 flex items-center justify-center text-[20px] text-sky-500">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                            value="<?= htmlspecialchars($email) ?>"
                            class="w-full pl-12 pr-3 py-2.5 rounded-xl border-2 border-gray-200 text-[16px] focus:outline-none focus:border-sky-400 transition">
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-800 mb-2">
                        รหัสผ่าน
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-0 w-11 h-11 flex items-center justify-center text-[20px] text-yellow-400">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            class="w-full pl-12 pr-10 py-2.5 rounded-xl border-2 border-gray-200 text-[16px] focus:outline-none focus:border-sky-400 transition">
                        <button
                            type="button"
                            id="togglePassword"
                            class="absolute right-3 text-xl text-gray-500 hover:text-gray-700">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- ปุ่มล็อกอิน -->
                <button
                    type="submit"
                    class="w-full mt-4 py-3 rounded-full bg-gradient-to-r from-indigo-600 to-indigo-300 text-white text-[18px] font-semibold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition">
                    เข้าสู่ระบบ
                </button>

                <div class="text-center text-[14px] text-gray-600 mt-3">
                    ยังไม่มีบัญชีผู้ใช้งาน?
                    <a href="register.php" class="text-sky-500 font-semibold hover:underline">
                        สมัครสมาชิก
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const passwordInput = document.getElementById("password");
        const togglePassword = document.getElementById("togglePassword");
        let isShown = false;

        if (togglePassword) {
            togglePassword.addEventListener("click", function() {
                isShown = !isShown;
                passwordInput.type = isShown ? "text" : "password";
                togglePassword.innerHTML = isShown ?
                    '<i class="fa-solid fa-eye-slash"></i>' :
                    '<i class="fa-solid fa-eye"></i>';
            });
        }
    </script>
</body>

</html>