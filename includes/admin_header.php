<?php
/**
 * includes/admin_header.php
 * Giao diện khung cho khu vực quản trị. Tự gọi require_admin().
 *
 * Cách dùng:
 *   require_once __DIR__ . '/../../includes/bootstrap.php';
 *   require_admin();
 *   ... xử lý logic, truy vấn ...
 *   $page_title = 'Tên trang'; $admin_active = 'products';   // dashboard|categories|products|orders|users
 *   require_once __DIR__ . '/../../includes/admin_header.php';
 *   ... nội dung ...
 *   require_once __DIR__ . '/../../includes/admin_footer.php';
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_admin();

$page_title   = $page_title ?? 'Quản trị';
$admin_active = $admin_active ?? '';
$admin_user   = current_user();
$admin_flash  = get_flash();

$admin_menu = [
    'dashboard'  => ['📊', 'Tổng quan',  'admin/index.php'],
    'categories' => ['🗂️', 'Danh mục',   'admin/categories/index.php'],
    'products'   => ['🪴', 'Sản phẩm',   'admin/products/index.php'],
    'orders'     => ['📦', 'Đơn hàng',   'admin/orders/index.php'],
    'users'      => ['👥', 'Người dùng', 'admin/users/index.php'],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Quản trị Plant &amp; Garden</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">

<header class="admin-topbar">
    <a class="admin-brand" href="<?= BASE_URL ?>/admin/index.php">🌿 Quản trị Plant &amp; Garden</a>
    <div class="admin-topbar-right">
        <span>Xin chào, <strong><?= e($admin_user['full_name']) ?></strong></span>
        <a href="<?= BASE_URL ?>/index.php">Xem website</a>
        <a href="<?= BASE_URL ?>/auth/logout.php">Đăng xuất</a>
    </div>
</header>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <nav aria-label="Menu quản trị">
            <ul>
                <?php foreach ($admin_menu as $menu_key => $menu_item): ?>
                    <li>
                        <a class="<?= $admin_active === $menu_key ? 'active' : '' ?>" href="<?= BASE_URL ?>/<?= e($menu_item[2]) ?>">
                            <span aria-hidden="true"><?= $menu_item[0] ?></span> <?= e($menu_item[1]) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>

    <main class="admin-content">
        <?php if ($admin_flash): ?>
            <?php $admin_flash_type = in_array($admin_flash['type'] ?? '', ['success', 'error', 'warning', 'info'], true) ? $admin_flash['type'] : 'info'; ?>
            <div class="alert alert-<?= $admin_flash_type ?>" role="alert">
                <span><?= e($admin_flash['message'] ?? '') ?></span>
                <button type="button" class="alert-close" aria-label="Đóng thông báo">&times;</button>
            </div>
        <?php endif; ?>
