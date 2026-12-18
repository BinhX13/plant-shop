<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/admin_functions.php';
require_admin();

$product_id = input_id('id');
$current = null;
if ($product_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$product_id]);
    $current = $stmt->fetch() ?: null;
}
if (!$current) {
    set_flash('error', 'Sản phẩm không tồn tại.');
    redirect('admin/products/index.php');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$errors = [];
$product = [
    'name'        => $current['name'],
    'category_id' => (int) $current['category_id'],
    'price'       => (string) (int) $current['price'],
    'stock'       => (string) (int) $current['stock'],
    'description' => (string) $current['description'],
    'is_featured' => (int) $current['is_featured'],
    'image'       => (string) $current['image'],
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
            // Không chọn ảnh mới thì giữ ảnh cũ
            $image_to_save = $new_image !== null ? $new_image : $current['image'];
            try {
                $stmt = $pdo->prepare(
                    'UPDATE products
                     SET category_id = ?, name = ?, price = ?, stock = ?, image = ?, description = ?, is_featured = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $data['category_id'],
                    $data['name'],
                    (int) $data['price'],
                    (int) $data['stock'],
                    $image_to_save,
                    $data['description'] !== '' ? $data['description'] : null,
                    $data['is_featured'],
                    $current['id'],
                ]);
                // Lưu thành công mới xóa ảnh cũ
                if ($new_image !== null) {
                    delete_product_image($current['image']);
                }
                set_flash('success', 'Đã cập nhật sản phẩm «' . $data['name'] . '».');
                redirect('admin/products/index.php');
            } catch (PDOException $ex) {
                delete_product_image($new_image);
                $errors['form'] = 'Không thể cập nhật sản phẩm, vui lòng thử lại.';
            }
        }
    }
}

$page_title   = 'Sửa sản phẩm';
$admin_active = 'products';
$submit_label = 'Cập nhật sản phẩm';
$is_edit      = true;
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="admin-title">Sửa sản phẩm #<?= (int) $current['id'] ?></h1>
<?php require __DIR__ . '/_form.php'; ?>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
