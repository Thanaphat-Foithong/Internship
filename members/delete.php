<?php
// members/delete.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../db_connect.php';

// ✔ ต้องเป็น staff หรือ admin เท่านั้น
$role = strtolower($_SESSION['role'] ?? '');
if (!in_array($role, ['staff', 'admin'], true)) {
    header("Location: " . BASE_URL . "/pages/index.php?error=no_permission");
    exit;
}

// ✔ ต้องมี user_id ส่งมา
if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    header("Location: " . BASE_URL . "/members/list.php?error=invalid_id");
    exit;
}

$user_id = (int) $_GET['user_id'];

// ✔ ห้าม staff ลบ admin
$stmtRole = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
$stmtRole->execute([':id' => $user_id]);
$userRole = $stmtRole->fetchColumn();

if (!$userRole) {
    header("Location: " . BASE_URL . "/members/list.php?error=user_not_found");
    exit;
}

// staff ห้ามลบ admin
if ($role === 'staff' && strtolower($userRole) === 'admin') {
    header("Location: " . BASE_URL . "/members/list.php?error=no_permission");
    exit;
}

// ✔ เริ่มทำการลบ (ลบข้อมูล members ก่อน แล้ว users)
$pdo->beginTransaction();

try {

    // ลบข้อมูลสมาชิกในตาราง members
    $stmt1 = $pdo->prepare("DELETE FROM members WHERE user_id = :uid");
    $stmt1->execute([':uid' => $user_id]);

    // ลบข้อมูลบัญชีผู้ใช้ใน users
    $stmt2 = $pdo->prepare("DELETE FROM users WHERE id = :uid");
    $stmt2->execute([':uid' => $user_id]);

    $pdo->commit();

    header("Location: " . BASE_URL . "/members/list.php?success=deleted");
} catch (Exception $e) {

    $pdo->rollback();
    header("Location: " . BASE_URL . "/members/list.php?error=delete_fail");
}

exit;
