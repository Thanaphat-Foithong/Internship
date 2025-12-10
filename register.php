<?php
// register.php

include __DIR__ . "/db_connect.php";

$errors   = [];
$success  = "";
$full_name = "";
$phone     = "";
$email     = "";

// ส่งฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // รับค่า
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    // เช็คกรอกครบ (ตามฟอร์ม)
    if ($full_name === '' || $phone === '' || $email === '' || $password === '') {
        $errors[] = "กรุณากรอกข้อมูลให้ครบถ้วน";
    }

    // เช็ค email format
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "รูปแบบอีเมลไม่ถูกต้อง";
    }

    if (empty($errors)) {
        try {
            // ใช้ email เป็น username
            $username = $email;

            // เช็ค username (email) ซ้ำในตาราง users
            $checkSql  = "SELECT COUNT(*) FROM users WHERE username = :username";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([':username' => $username]);

            if ($checkStmt->fetchColumn() > 0) {
                $errors[] = "อีเมลนี้มีผู้ใช้งานแล้ว";
            } else {
                // เริ่ม transaction เพื่อให้ insert สองตารางไปด้วยกัน
                $pdo->beginTransaction();

                // hash password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // 1) บันทึกลง users
                $userSql = "
                    INSERT INTO users (
                        username,
                        password_hash,
                        role,
                        status,
                        created_at
                    ) VALUES (
                        :username,
                        :password_hash,
                        'user',
                        'pending',
                        NOW()
                    )
                ";

                $userStmt = $pdo->prepare($userSql);
                $userStmt->execute([
                    ':username'      => $username,
                    ':password_hash' => $password_hash,
                ]);

                // ดึง user_id ที่เพิ่งสร้าง
                $user_id = $pdo->lastInsertId();

                // 2) บันทึกข้อมูลโปรไฟล์ลง members
                $memberSql = "
                    INSERT INTO members (
                        user_id,
                        full_name,
                        phone,
                        email,
                        profile_text,
                        avatar_path,
                        created_at
                    ) VALUES (
                        :user_id,
                        :full_name,
                        :phone,
                        :email,
                        '',
                        '../uploads/avatars/kulisara_logo.png',
                        NOW()
                    )
                ";

                $memberStmt = $pdo->prepare($memberSql);
                $memberStmt->execute([
                    ':user_id'   => $user_id,
                    ':full_name' => $full_name,
                    ':phone'     => $phone,
                    ':email'     => $email,
                ]);

                // ทุกอย่างผ่าน → commit
                $pdo->commit();

                // สมัครสำเร็จ → ให้ popup ทำงาน
                $success  = "สมัครสมาชิกสำเร็จ! กรุณารอผู้ดูแลระบบอนุมัติบัญชีของคุณ ก่อนเข้าสู่ระบบ";

                // เคลียร์ค่าในฟอร์ม
                $full_name = $phone = $email = "";
            }
        } catch (PDOException $e) {
            // ถ้าใช้ transaction อยู่ ให้ rollback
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - ระบบปฏิทิน</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Sarabun', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col md:flex-row">

    <!-- ฝั่งซ้าย -->
    <div class="flex-1 bg-gradient-to-br from-sky-100 to-white p-8 md:p-10 flex flex-col">
        <!-- logo -->
        <div class="flex flex-col md:flex-row items-center gap-5 mb-8">
            <img src="../uploads/kulisara_logo.png" class="w-24 h-auto object-contain" alt="logo">
            <div class="text-center md:text-left">
                <h1 class="text-[30px] font-semibold text-[#2a76cc] leading-tight">Internship</h1>
                <h2 class="text-[22px] text-[#2b9bba] tracking-wide">Deena Solution</h2>
            </div>
        </div>

        <!-- กล่องข้อความ -->
        <div class="bg-white rounded-2xl shadow-md p-7 md:p-8 flex-1">
            <h3 class="text-[20px] font-semibold text-gray-800 mb-5">
                แบบฟอร์มสมัครสมาชิกดูข้อมูลยอดขายสินค้า
            </h3>

            <ul class="list-none mb-6 space-y-2 text-[16px] text-gray-800 leading-relaxed">
                <li>1. กรอกข้อมูลให้ครบถ้วนและถูกต้อง เพื่อใช้ในการพิจารณาอนุมัติสิทธิ์การเข้าใช้งานระบบ</li>
                <li>2. หลังจากสมัครสมาชิกแล้ว โปรดรอการยืนยันจากผู้ดูแลระบบก่อนจึงจะสามารถเข้าสู่ระบบได้</li>
            </ul>

            <hr class="border-t border-dotted border-gray-400 my-5">

            <ul class="list-none space-y-2 text-[16px] text-gray-800">
                <li>1. ...................................</li>
                <li>2. .............................</li>
            </ul>
        </div>
    </div>

    <div class="flex-1 bg-gradient-to-br from-yellow-50 to-pink-100 flex items-center justify-center p-8 md:p-12 relative overflow-hidden">
        <!-- วงกลมเบลอ ๆ ด้านหลัง -->
        <div class="pointer-events-none absolute -top-40 -right-40 w-[450px] h-[450px] bg-white/40 rounded-full"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 w-[320px] h-[320px] bg-white/30 rounded-full"></div>

        <div class="relative z-10 w-full max-w-md bg-white rounded-[30px] shadow-2xl px-8 pt-8 pb-10">

            <?php if (!empty($errors)): ?>
                <div class="mb-4 rounded-lg bg-red-50 text-red-700 text-sm px-3 py-2 space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <div>- <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form id="registerForm" method="post" action="" class="space-y-4">
                <!-- full_name -->
                <div>
                    <label for="full_name" class="block text-sm font-semibold text-gray-800 mb-2">
                        ชื่อ - นามสกุล
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-0 w-11 h-11 flex items-center justify-center text-[20px] text-sky-500">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            required
                            value="<?= htmlspecialchars($full_name) ?>"
                            class="w-full pl-12 pr-3 py-2.5 rounded-xl border-2 border-gray-200 text-[16px] focus:outline-none focus:border-sky-400 transition">
                    </div>
                </div>

                <!-- phone -->
                <div>
                    <label for="phone" class="block text-sm font-semibold text-gray-800 mb-2">
                        เบอร์โทรศัพท์
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-0 w-11 h-11 flex items-center justify-center text-[20px] text-sky-500">
                            <i class="fa-solid fa-phone"></i>
                        </span>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            required
                            value="<?= htmlspecialchars($phone) ?>"
                            class="w-full pl-12 pr-3 py-2.5 rounded-xl border-2 border-gray-200 text-[16px] focus:outline-none focus:border-sky-400 transition">
                    </div>
                </div>

                <!-- email -->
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

                <!-- password -->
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

                <!-- ปุ่มสมัคร -->
                <button
                    type="submit"
                    class="w-full mt-4 py-3 rounded-full bg-gradient-to-r from-indigo-600 to-indigo-300 text-white text-[18px] font-semibold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition">
                    สมัครสมาชิก
                </button>

                <div class="text-center text-[14px] text-gray-600 mt-2">
                    มีบัญชีผู้ใช้งานแล้ว?
                    <a href="login.php" class="text-sky-500 font-semibold hover:underline">
                        เข้าสู่ระบบ
                    </a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="fixed inset-0 flex items-center justify-center bg-black/40 z-[999]">
            <div class="bg-white rounded-2xl shadow-2xl px-8 py-7 max-w-sm w-[90%] text-center">
                <div class="w-16 h-16 rounded-full border-4 border-green-500 flex items-center justify-center text-[34px] text-green-500 mx-auto mb-4">
                    ✔
                </div>
                <div class="text-[20px] font-semibold mb-2 text-gray-800">
                    สมัครสมาชิกสำเร็จ!
                </div>
                <div class="text-[15px] text-gray-600 mb-4">
                    <?= htmlspecialchars($success) ?>
                </div>
                <button
                    class="px-6 py-2.5 rounded-full bg-gradient-to-r from-sky-400 to-sky-500 text-white font-semibold text-[15px] shadow-md hover:shadow-lg hover:-translate-y-0.5 transition"
                    onclick="goToLogin()">
                    ตกลง
                </button>
            </div>
        </div>
    <?php endif; ?>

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

        function goToLogin() {
            window.location.href = 'login.php';
        }
    </script>
</body>