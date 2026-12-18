<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/admin_functions.php';
require_admin();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$errors = [];
$product = [
    'name' => '', 'category_id' => 0, 'price' => '', 'stock' => '0',
    'description' => '', 'is_featured' => 0, 'image' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['form'] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        [$data, $errors] = validate_product_form($pdo);
        $product = array_merge($product, $data);

        $new_image = null;
        if (!$errors) {
            $img_error = '';
            $new_image = handle_image_upload($_FILES['image'] ?? [], $img_error);
            if ($img_error !== '') {
                $errors['image'] = $img_error;
            }
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (category_id, name, price, stock, image, description, is_featured)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $data['category_id'],
                    $data['name'],
                    (int) $data['price'],
                    (int) $data['stock'],
                    $new_image,
                    $data['description'] !== '' ? $data['description'] : null,
                    $data['is_featured'],
                ]);
                set_flash('success', 'Đã thêm sản phẩm «' . $data['name'] . '».');
                redirect('admin/products/index.php');
            } catch (PDOException $ex) {
                delete_product_image($new_image);
                $errors['form'] = 'Không thể lưu sản phẩm, vui lòng thử lại.';
            }
        }
    }
}

$page_title   = 'Thêm sản phẩm';
$admin_active = 'products';
$submit_label = 'Lưu sản phẩm';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="admin-title">Thêm sản phẩm mới</h1>
<?php require __DIR__ . '/_form.php'; ?>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
