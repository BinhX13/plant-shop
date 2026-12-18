<?php
/**
 * includes/admin_functions.php
 * Hàm dùng riêng cho khu vực quản trị: upload ảnh, kiểm tra form sản phẩm.
 */

if (!defined('MAX_IMAGE_SIZE')) {
    define('MAX_IMAGE_SIZE', 2 * 1024 * 1024); // 2 MB
}

/**
 * Xử lý upload ảnh sản phẩm.
 * - Không chọn file: trả về null, $error = ''.
 * - Lỗi: trả về null, $error có nội dung.
 * - Thành công: trả về đường dẫn tương đối, ví dụ "assets/uploads/products/ab12cd.jpg".
 * Kiểm tra loại file bằng NỘI DUNG thật (getimagesize), không tin đuôi file.
 */
function handle_image_upload(array $file, string &$error): ?string
{
    $error = '';
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $error = 'Ảnh vượt quá dung lượng cho phép (tối đa 2 MB).';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Tải ảnh lên thất bại, vui lòng thử lại.';
        return null;
    }
    if ($file['size'] > MAX_IMAGE_SIZE) {
        $error = 'Ảnh vượt quá dung lượng cho phép (tối đa 2 MB).';
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $error = 'File tải lên không hợp lệ.';
        return null;
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowed[$info['mime']])) {
        $error = 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.';
        return null;
    }

    $dir = dirname(__DIR__) . '/assets/uploads/products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        $error = 'Không tạo được thư mục lưu ảnh.';
        return null;
    }

    $filename = bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        $error = 'Không lưu được ảnh lên máy chủ.';
        return null;
    }
    return 'assets/uploads/products/' . $filename;
}

/** Xóa file ảnh sản phẩm (chỉ xóa file nằm trong assets/uploads/products/). */
function delete_product_image(?string $path): void
{
    $path = (string) $path;
    $prefix = 'assets/uploads/products/';
    if (strpos($path, $prefix) !== 0) {
        return;
    }
    $name = basename($path);
    $file = dirname(__DIR__) . '/' . $prefix . $name;
    if ($name !== '' && is_file($file)) {
        @unlink($file);
    }
}

/**
 * Kiểm tra dữ liệu form thêm/sửa sản phẩm (từ $_POST).
 * Trả về [$data, $errors]. $data giữ nguyên giá trị người dùng nhập để hiển thị lại form.
 */
function validate_product_form(PDO $pdo): array
{
    $data = [
        'name'        => input_str('name'),
        'category_id' => input_id('category_id', 'POST'),
        'price'       => input_str('price'),
        'stock'       => input_str('stock'),
        'description' => input_str('description'),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
    ];
    $errors = [];

    $name_len = mb_strlen($data['name']);
    if ($name_len < 2 || $name_len > 150) {
        $errors['name'] = 'Tên sản phẩm phải từ 2 đến 150 ký tự.';
    }

    if ($data['category_id'] === 0) {
        $errors['category_id'] = 'Vui lòng chọn danh mục.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
        $stmt->execute([$data['category_id']]);
        if (!$stmt->fetch()) {
            $errors['category_id'] = 'Danh mục không tồn tại.';
        }
    }

    $price = filter_var($data['price'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999999999]]);
    if ($price === false) {
        $errors['price'] = 'Giá phải là số nguyên lớn hơn 0 (tối đa 999.999.999).';
    }

    $stock = filter_var($data['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    if ($stock === false) {
        $errors['stock'] = 'Tồn kho phải là số nguyên từ 0 trở lên.';
    }

    if (mb_strlen($data['description']) > 5000) {
        $errors['description'] = 'Mô tả tối đa 5000 ký tự.';
    }

    return [$data, $errors];
}
