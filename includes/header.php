<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db_connect.php';


$role    = $_SESSION['role']    ?? 'guest';
$user_id = $_SESSION['user_id'] ?? null;

$pendingCount = 0;

if (in_array($role, ['admin', 'staff'])) {
    $sqlPending   = "SELECT COUNT(*) FROM users WHERE status = 'pending'";
    $pendingCount = (int) $pdo->query($sqlPending)->fetchColumn();
}

// รูปโปรไฟล์เริ่มต้น
$avatar = "/uploads/avatars/kulisara_logo.png";

if ($user_id) {
    $stmt = $pdo->prepare("
        SELECT avatar_path 
        FROM members 
        WHERE user_id = :uid 
        LIMIT 1
    ");
    $stmt->execute([':uid' => $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!empty($row['avatar_path'])) {
        $avatar = $row['avatar_path'];
    }
}
?>
<link href="/internship/startbootstrap-sb-admin-2-gh-pages/vendor/fontawesome-free/css/all.min.css"
    rel="stylesheet" type="text/css">
<link href="/internship/startbootstrap-sb-admin-2-gh-pages/css/sb-admin-2.min.css"
    rel="stylesheet">
<nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
        <i class="fa fa-bars"></i>
    </button>

    <!-- Topbar Navbar -->
    <ul class="navbar-nav ml-auto">

        <?php if (in_array($role, ['admin', 'staff'])): ?>
            <li class="nav-item mx-1">
                <a class="nav-link position-relative" href="<?= BASE_URL ?>/admin/manage_member.php" title="สมาชิกที่รออนุมัติ">
                    <i class="fas fa-bell fa-fw"></i>
                    <?php if ($pendingCount > 0): ?>
                        <span class="badge badge-danger badge-counter">
                            <?= $pendingCount ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endif; ?>

        <div class="topbar-divider d-none d-sm-block"></div>

        <?php if ($user_id): ?>
            <!-- ข้อมูลผู้ใช้ + เมนูดรอปดาวน์ -->
            <li class="nav-item dropdown no-arrow">
                <a class="nav-link dropdown-toggle"
                    href="#"
                    id="userDropdown"
                    role="button"
                    data-toggle="dropdown"
                    aria-haspopup="true"
                    aria-expanded="false">
                    <span class="mr-2 d-none d-lg-inline text-gray-600 small">
                        <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>
                    </span>
                    <img class="img-profile rounded-circle"
                        src="<?= htmlspecialchars($avatar) ?>"
                        style="width: 32px; height: 32px; object-fit: cover;">
                </a>
                <!-- Dropdown - User Information -->
                <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                    aria-labelledby="userDropdown">

                    <a class="dropdown-item" href="<?= BASE_URL ?>/members/profile.php">
                        <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                        โปรไฟล์
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/action/logout.php">
                        <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-danger"></i>
                        ออกจากระบบ
                    </a>
                </div>
            </li>
        <?php endif; ?>

    </ul>
</nav>
<script src="/internship/startbootstrap-sb-admin-2-gh-pages/vendor/jquery/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<!-- Bootstrap -->
<script src="/internship/startbootstrap-sb-admin-2-gh-pages/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="/internship/startbootstrap-sb-admin-2-gh-pages/vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="/internship/startbootstrap-sb-admin-2-gh-pages/js/sb-admin-2.min.js"></script>