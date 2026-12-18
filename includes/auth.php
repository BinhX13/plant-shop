<?php
/**
 * includes/auth.php
 * Xác thực và phân quyền. Thông tin đăng nhập lưu ở $_SESSION['user'].
 */
require_once __DIR__ . '/helpers.php';

/** Người dùng đang đăng nhập (mảng id, username, full_name, role) hoặc null. */
function current_user(): ?array
{
    return (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

/** Ghi thông tin đăng nhập vào session (gọi sau khi password_verify thành công). */
function login_user(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int) $row['id'],
        'username'  => $row['username'],
        'full_name' => $row['full_name'],
        'role'      => $row['role'],
    ];
}

/** Xóa toàn bộ session hiện tại rồi mở session mới (để còn hiển thị flash). */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

/** Bắt buộc đăng nhập; chưa đăng nhập thì chuyển đến trang đăng nhập. */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        $target = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') ? ($_SERVER['REQUEST_URI'] ?? '') : '';
        redirect('auth/login.php' . ($target !== '' ? '?redirect=' . urlencode($target) : ''));
    }
}

/** Bắt buộc là admin; nếu không thì chặn và chuyển về trang chủ. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'Bạn không có quyền truy cập trang quản trị.');
        redirect('index.php');
    }
}
