<?php
session_start();

// ลบค่าทุกอย่างใน Session
$_SESSION = [];

// เคลียร์ Cookie ของ Session (ถ้ามี)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// ทำลาย Session
session_destroy();

header("Location: /INTERNSHIP/login.php");
exit;
