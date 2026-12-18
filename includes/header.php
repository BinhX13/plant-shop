<?php
/**
 * includes/header.php
 * Phần đầu trang dùng chung cho giao diện KHÁCH HÀNG (admin dùng admin_header.php riêng).
 *
 * CÁCH DÙNG trong mỗi trang:
 *
 *   require_once __DIR__ . '/includes/bootstrap.php';  // đường dẫn tùy vị trí file
 *   $page_title  = 'Trang chủ';                       // tiêu đề tab (không bắt buộc)
 *   $active_menu = 'home';                            // home | shop | cart | orders (không bắt buộc)
 *   $extra_css   = ['assets/css/shop.css'];           // CSS riêng của trang (không bắt buộc)
 *   require_once __DIR__ . '/includes/header.php';
 *   ... nội dung trang (tự bọc trong <div class="container"> nếu cần) ...
 *   require_once __DIR__ . '/includes/footer.php';
 *
 * PHỤ THUỘC:
 *   - includes/helpers.php : e(), get_flash()
 *   - includes/auth.php    : current_user()
 *   - includes/cart.php    : cart_count()   (TV3 làm; chưa có thì giỏ hàng hiện 0)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
 * BASE_URL: đường dẫn gốc của website, ví dụ "/plant-shop".
 * Dùng để tạo link đúng ở mọi thư mục con (auth/, shop/, admin/...).
 * Nên chuyển đoạn define này sang config/db.php để cả nhóm dùng chung.
 */
if (!defined('BASE_URL')) {
    $doc_root = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'])), '/');
    $app_root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    define('BASE_URL', (string) preg_replace('#^' . preg_quote($doc_root, '#') . '#i', '', $app_root));
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
if (file_exists(__DIR__ . '/cart.php')) {
    require_once __DIR__ . '/cart.php';
}

// ---- Giá trị mặc định cho các biến cấu hình của trang ----
$page_title  = $page_title  ?? 'Plant & Garden Shop';
$active_menu = $active_menu ?? '';
$extra_css   = $extra_css   ?? [];

// ---- Dữ liệu hiển thị trên header ----
$user       = current_user();                                   // mảng user hoặc null
$cart_count = function_exists('cart_count') ? (int) cart_count() : 0;
$flash      = function_exists('get_flash') ? get_flash() : null; // ['type' => ..., 'message' => ...] hoặc null
$keyword    = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';

// Trả về ' active' nếu mục menu đang được chọn
$is_active = function (string $key) use ($active_menu): string {
    return $active_menu === $key ? ' active' : '';
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> | Plant &amp; Garden Shop</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php foreach ($extra_css as $css): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>/<?= e(ltrim($css, '/')) ?>">
    <?php endforeach; ?>
</head>
<body>

<header class="site-header">
    <div class="container header-inner">

        <a class="brand" href="<?= BASE_URL ?>/index.php">
            <span class="brand-icon" aria-hidden="true">🌿</span>
            <span class="brand-text">Plant &amp; Garden</span>
        </a>

        <button type="button" class="nav-toggle" aria-label="Mở menu" aria-expanded="false" aria-controls="header-menu">
            <span></span><span></span><span></span>
        </button>

        <div class="header-menu" id="header-menu">

            <nav class="main-nav" aria-label="Menu chính">
                <ul>
                    <li><a class="nav-link<?= $is_active('home') ?>" href="<?= BASE_URL ?>/index.php">Trang chủ</a></li>
                    <li><a class="nav-link<?= $is_active('shop') ?>" href="<?= BASE_URL ?>/shop/index.php">Sản phẩm</a></li>
                </ul>
            </nav>

            <form class="search-form" action="<?= BASE_URL ?>/shop/index.php" method="get" role="search">
                <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm cây, dụng cụ..." aria-label="Tìm kiếm sản phẩm">
                <button type="submit" aria-label="Tìm kiếm">Tìm</button>
            </form>

            <ul class="header-actions">
                <li>
                    <a class="nav-link cart-link<?= $is_active('cart') ?>" href="<?= BASE_URL ?>/cart/index.php">
                        Giỏ hàng
                        <span class="cart-badge<?= $cart_count > 0 ? '' : ' is-empty' ?>"><?= $cart_count ?></span>
                    </a>
                </li>

                <?php if ($user): ?>
                    <li class="has-dropdown">
                        <button type="button" class="nav-link dropdown-toggle" aria-expanded="false">
                            Xin chào, <strong><?= e($user['full_name']) ?></strong> ▾
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="<?= BASE_URL ?>/orders/index.php">Đơn hàng của tôi</a></li>
                            <?php if (($user['role'] ?? '') === 'admin'): ?>
                                <li><a href="<?= BASE_URL ?>/admin/index.php">Trang quản trị</a></li>
                            <?php endif; ?>
                            <li><a href="<?= BASE_URL ?>/auth/logout.php">Đăng xuất</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li><a class="nav-link" href="<?= BASE_URL ?>/auth/login.php">Đăng nhập</a></li>
                    <li><a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/auth/register.php">Đăng ký</a></li>
                <?php endif; ?>
            </ul>

        </div>
    </div>
</header>

<?php if ($flash): ?>
    <?php
    $flash_type = in_array($flash['type'] ?? '', ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
    ?>
    <div class="container">
        <div class="alert alert-<?= $flash_type ?>" role="alert">
            <span><?= e($flash['message'] ?? '') ?></span>
            <button type="button" class="alert-close" aria-label="Đóng thông báo">&times;</button>
        </div>
    </div>
<?php endif; ?>

<main class="site-main">
