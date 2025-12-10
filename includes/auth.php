<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$role = $_SESSION['role'] ?? 'guest';

$ROLE_ACCESS = [
    'admin' => [
        'index.php',
        'my_sales.php',
        'admin/*',
        'members/*',
        'sales/*',
    ],

    'staff' => [
        'index.php',
        'members/list.php',
        'members/profile.php',
        'members/edit.php',
        'sales/*',
    ],

    'member' => [
        'index.php',
        'members/profile.php',
        'my_sales.php',
    ]
];

// path ปัจจุบัน (อิงจาก root ของเว็บ)
$current = $_SERVER['REQUEST_URI'];

// ลบ prefix ที่เป็น root project เช่น /INTERNSHIP/
$projectFolder = '/INTERNSHIP/';
if (strpos($current, $projectFolder) === 0) {
    $current = substr($current, strlen($projectFolder));
}

// Remove query string เช่น ?id=5
$current = strtok($current, '?');

$canAccess = false;

foreach ($ROLE_ACCESS[$role] as $path) {

    // wildcard → regex
    $pattern = '#^' . str_replace('\*', '.*', preg_quote($path, '#')) . '$#';

    if (preg_match($pattern, $current)) {
        $canAccess = true;
        break;
    }
}

if (!$canAccess) {
    header("Location: /INTERNSHIP/index.php?error=forbidden");
    exit;
}
