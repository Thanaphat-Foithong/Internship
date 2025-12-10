<?php
// includes/sidebar.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

$role      = strtolower($_SESSION['role'] ?? 'member'); // member / staff / admin
$full_name = $_SESSION['full_name'] ?? 'Guest';

$dashboardUrl    = BASE_URL . '/index.php';
$mySalesUrl      = BASE_URL . '/my_sales.php';
$addSalesUrl     = BASE_URL . '/sales/add.php';
$memberListUrl   = BASE_URL . '/members/list.php';
$manageMemberUrl = BASE_URL . '/admin/manage_member.php';
$salesDashUrl    = BASE_URL . '/sales/dashboard.php';

// ---------- เมนูหลัก ----------
$userMenu = [
    [
        'label' => 'หน้าแรก',
        'href'  => $dashboardUrl,
        'match' => ['index.php'],
        'icon'  => 'home',
    ],
];

if ($role === 'member') {
    $userMenu[] = [
        'label' => 'ยอดขายของฉัน',
        'href'  => $mySalesUrl,
        'match' => ['my_sales.php'],
        'icon'  => 'chart',
    ];
}

if ($role === 'staff' || $role === 'admin') {
    $userMenu[] = [
        'label' => 'ยอดขายของฉัน',
        'href'  => $mySalesUrl,
        'match' => ['my_sales.php'],
        'icon'  => 'chart',
    ];
    $userMenu[] = [
        'label' => 'เพิ่มยอดขาย',
        'href'  => $addSalesUrl,
        'match' => ['add.php'],
        'icon'  => 'add',
    ];
    $userMenu[] = [
        'label' => 'รายชื่อสมาชิก',
        'href'  => $memberListUrl,
        'match' => ['list.php'],
        'icon'  => 'profile',
    ];
}

// ---------- เมนูผู้ดูแล ----------
$adminMenu = [];
if ($role === 'admin') {
    $adminMenu = [
        [
            'label' => 'จัดการผู้ใช้',
            'href'  => $manageMemberUrl,
            'match' => ['manage_member.php'],
            'icon'  => 'profile',
        ],
        [
            'label' => 'แดชบอร์ดยอดขาย',
            'href'  => $salesDashUrl,
            'match' => ['dashboard.php'],
            'icon'  => 'chart',
        ],
    ];
}


// helper: เช็ก active
if (!function_exists('is_active')) {
    function is_active($names) {
        $path    = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
        $current = basename($path);
        if (!is_array($names)) {
            $names = [$names];
        }
        return in_array($current, $names, true) ? 'active' : '';
    }
}

// helper: map icon เป็น class ของ Font Awesome
if (!function_exists('fa_icon_class')) {
    function fa_icon_class($name) {
        $map = [
            'home'    => 'fa-home',
            'profile' => 'fa-user',
            'add'     => 'fa-plus',
            'chart'   => 'fa-chart-line',
        ];
        return $map[$name] ?? 'fa-circle';
    }
}
?>

<!-- Sidebar -->
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= htmlspecialchars($dashboardUrl) ?>">
        <div class="sidebar-brand-icon">
            <img src="<?= BASE_URL ?>/uploads/kulisara_logo.png"
                style="width: 32px; height:32px; object-fit:contain;">
        </div>
        <div class="sidebar-brand-text mx-3">
            Internship<br><small>Deena</small>
        </div>
    </a>

    <hr class="sidebar-divider my-2">

    <!-- แสดงชื่อผู้ใช้อยู่ใต้โลโก้ -->
    <div class="sidebar-heading text-white-50">
        <?= htmlspecialchars($full_name) ?> (<?= htmlspecialchars($role) ?>)
    </div>

    <hr class="sidebar-divider">

    <!-- เมนูหลัก -->
    <div class="sidebar-heading">เมนูหลัก</div>

    <?php foreach ($userMenu as $i): ?>
        <li class="nav-item <?= is_active($i['match']) ?>">
            <a class="nav-link" href="<?= htmlspecialchars($i['href']) ?>">
                <i class="fas fa-fw <?= fa_icon_class($i['icon']) ?>"></i>
                <span><?= htmlspecialchars($i['label']) ?></span>
            </a>
        </li>
    <?php endforeach; ?>

    <?php if (!empty($adminMenu)): ?>
        <hr class="sidebar-divider">

        <div class="sidebar-heading">ผู้ดูแลระบบ</div>

        <?php foreach ($adminMenu as $i): ?>
            <li class="nav-item <?= is_active($i['match']) ?>">
                <a class="nav-link" href="<?= htmlspecialchars($i['href']) ?>">
                    <i class="fas fa-fw <?= fa_icon_class($i['icon']) ?>"></i>
                    <span><?= htmlspecialchars($i['label']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    <?php endif; ?>

    <hr class="sidebar-divider d-none d-md-block">

    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>
</ul>