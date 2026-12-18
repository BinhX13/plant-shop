<?php
/**
 * config/db.php
 * Cấu hình kết nối CSDL (PDO), khởi tạo session và định nghĩa BASE_URL.
 * Thông tin mặc định của XAMPP: user = root, mật khẩu rỗng.
 */

// ---- Session (bảo mật cơ bản) ----
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

// ---- Thông tin kết nối: sửa lại nếu máy bạn khác mặc định ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'plant_shop');
define('DB_USER', 'root');
define('DB_PASS', '');

/*
 * BASE_URL: đường dẫn gốc của website, ví dụ "/plant-shop".
 * Tự động tính từ vị trí thư mục dự án so với thư mục htdocs.
 */
if (!defined('BASE_URL')) {
    $doc_root = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $app_root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    define('BASE_URL', (string) preg_replace('#^' . preg_quote($doc_root, '#') . '#i', '', $app_root));
}

// ---- Kết nối PDO ----
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit(
        '<h2>Không thể kết nối cơ sở dữ liệu</h2>'
        . '<p>Hãy kiểm tra: (1) XAMPP đã bật MySQL, (2) đã import file <code>sql/plant_shop.sql</code>, '
        . '(3) thông tin trong <code>config/db.php</code> đúng.</p>'
        . '<pre>' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>'
    );
}
