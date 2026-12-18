<?php
/**
 * includes/helpers.php
 * Các hàm tiện ích dùng chung cho toàn bộ website.
 */

// ---------------------------------------------------------------------
// Hiển thị / định dạng
// ---------------------------------------------------------------------

/** Escape dữ liệu trước khi in ra HTML (chống XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** 185000 -> "185.000 ₫" */
function format_price($number): string
{
    return number_format((float) $number, 0, ',', '.') . ' ₫';
}

/** "2026-12-01 10:00:00" -> "01/12/2026 10:00" */
function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d/m/Y H:i', $ts) : '';
}

/** Trả về URL ảnh sản phẩm; nếu file không tồn tại thì dùng ảnh mặc định. */
function product_image_url(?string $image): string
{
    $image = trim((string) $image);
    if ($image !== '' && strpos($image, '..') === false) {
        $file = dirname(__DIR__) . '/' . ltrim($image, '/');
        if (is_file($file)) {
            return BASE_URL . '/' . ltrim($image, '/');
        }
    }
    return BASE_URL . '/assets/images/placeholder.svg';
}

// ---------------------------------------------------------------------
// Chuyển hướng & thông báo flash
// ---------------------------------------------------------------------

/**
 * Chuyển hướng. $path có thể là:
 *  - đường dẫn tính từ gốc dự án, ví dụ "cart/index.php" (tự thêm BASE_URL)
 *  - đường dẫn tuyệt đối bắt đầu bằng "/" hoặc URL đầy đủ
 */
function redirect(string $path): void
{
    if ($path === '') {
        $path = 'index.php';
    }
    if (!preg_match('#^(https?:)?//#i', $path) && $path[0] !== '/') {
        $path = BASE_URL . '/' . $path;
    }
    header('Location: ' . $path);
    exit;
}

/** Chỉ chấp nhận địa chỉ nội bộ của website khi chuyển hướng "quay lại" (chống open redirect). */
function sanitize_redirect(string $url, string $default = 'index.php'): string
{
    $url = trim($url);
    if ($url === '' || $url[0] !== '/' || strpos($url, '//') === 0
        || strpos($url, '\\') !== false || preg_match('/[\r\n]/', $url)) {
        return $default;
    }
    return strpos($url, BASE_URL . '/') === 0 ? $url : $default;
}

/** Lưu thông báo hiển thị ở lần tải trang kế tiếp. $type: success | error | warning | info */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Lấy (và xóa) thông báo flash. */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ---------------------------------------------------------------------
// Đọc dữ liệu đầu vào
// ---------------------------------------------------------------------

/** Lấy chuỗi đã trim từ $_POST (mặc định) hoặc $_GET. */
function input_str(string $key, string $method = 'POST'): string
{
    $source = strtoupper($method) === 'GET' ? $_GET : $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Lấy số nguyên dương (id) từ $_GET hoặc $_POST; không hợp lệ trả về 0. */
function input_id(string $key, string $method = 'GET'): int
{
    $source = strtoupper($method) === 'POST' ? $_POST : $_GET;
    $value = $source[$key] ?? null;
    if (!is_string($value) && !is_int($value)) {
        return 0;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? 0 : (int) $id;
}

/** Số điện thoại Việt Nam: 10 số, bắt đầu bằng 0. */
function is_valid_phone(string $phone): bool
{
    return (bool) preg_match('/^0\d{9}$/', $phone);
}

/** In thông báo lỗi dưới ô nhập (nếu có). */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="form-error">' . e($errors[$key]) . '</div>' : '';
}

// ---------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Ô ẩn chứa token, đặt trong mọi form POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && $token !== ''
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Yêu cầu request là POST hợp lệ (có CSRF token); nếu không thì chuyển hướng về $fail_redirect. */
function require_post(string $fail_redirect): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        redirect($fail_redirect);
    }
    if (!csrf_check()) {
        set_flash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        redirect($fail_redirect);
    }
}

// ---------------------------------------------------------------------
// Trạng thái đơn hàng
// ---------------------------------------------------------------------

function order_statuses(): array
{
    return [
        'pending'   => 'Chờ xác nhận',
        'shipping'  => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];
}

function order_status_label(string $status): string
{
    return order_statuses()[$status] ?? $status;
}

/** Nhãn trạng thái dạng badge (đã escape sẵn). */
function order_status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(order_status_label($status)) . '</span>';
}

/** Các trạng thái được phép chuyển tới từ trạng thái hiện tại. */
function order_allowed_transitions(string $status): array
{
    $map = [
        'pending'  => ['shipping', 'cancelled'],
        'shipping' => ['completed', 'cancelled'],
    ];
    return $map[$status] ?? [];
}

// ---------------------------------------------------------------------
// Phân trang
// ---------------------------------------------------------------------

function paginate(int $total, int $per_page, int $page): array
{
    $pages = max(1, (int) ceil($total / $per_page));
    $page = min(max(1, $page), $pages);
    return [
        'total'    => $total,
        'per_page' => $per_page,
        'pages'    => $pages,
        'page'     => $page,
        'offset'   => ($page - 1) * $per_page,
    ];
}

/** Tạo query string từ $_GET hiện tại, ghi đè/bỏ bớt tham số (giá trị null hoặc rỗng sẽ bị bỏ). */
function query_with(array $overrides): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        }
    }
    return '?' . http_build_query($params);
}

function render_pagination(array $pg): void
{
    if ($pg['pages'] <= 1) {
        return;
    }
    $current = $pg['page'];
    $last = $pg['pages'];

    echo '<nav class="pagination" aria-label="Phân trang">';
    if ($current > 1) {
        echo '<a class="page-link" href="' . e(query_with(['page' => $current - 1])) . '">&laquo;</a>';
    }
    $printed = 0;
    for ($i = 1; $i <= $last; $i++) {
        if ($i === 1 || $i === $last || abs($i - $current) <= 2) {
            if ($i - $printed > 1) {
                echo '<span class="page-gap">…</span>';
            }
            if ($i === $current) {
                echo '<span class="page-link active">' . $i . '</span>';
            } else {
                echo '<a class="page-link" href="' . e(query_with(['page' => $i])) . '">' . $i . '</a>';
            }
            $printed = $i;
        }
    }
    if ($current < $last) {
        echo '<a class="page-link" href="' . e(query_with(['page' => $current + 1])) . '">&raquo;</a>';
    }
    echo '</nav>';
}

// ---------------------------------------------------------------------
// Trang lỗi 404 (dùng cho giao diện khách hàng; gọi TRƯỚC khi include header)
// ---------------------------------------------------------------------

function abort_404(string $message = 'Không tìm thấy nội dung bạn yêu cầu.'): void
{
    global $pdo;
    http_response_code(404);
    $page_title = 'Không tìm thấy';
    require_once __DIR__ . '/header.php';
    echo '<div class="container"><div class="empty-state"><h1>404</h1><p>' . e($message) . '</p>'
        . '<a class="btn btn-primary" href="' . BASE_URL . '/index.php">Về trang chủ</a></div></div>';
    require_once __DIR__ . '/footer.php';
    exit;
}
