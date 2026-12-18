<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/admin_functions.php';
require_admin();
require_post('admin/products/index.php');

$product_id = input_id('id', 'POST');
if ($product_id === 0) {
    set_flash('error', 'Sản phẩm không hợp lệ.');
    redirect('admin/products/index.php');
}

$stmt = $pdo->prepare('SELECT id, name, image FROM products WHERE id = ?');
$stmt->execute([$product_id]);
$product = $stmt->fetch();
if (!$product) {
    set_flash('error', 'Sản phẩm không tồn tại.');
    redirect('admin/products/index.php');
}

// Sản phẩm đã nằm trong đơn hàng thì không xóa (order_details đang tham chiếu)
$stmt = $pdo->prepare('SELECT COUNT(*) FROM order_details WHERE product_id = ?');
$stmt->execute([$product_id]);
if ((int) $stmt->fetchColumn() > 0) {
    set_flash('error', 'Sản phẩm «' . $product['name'] . '» đã có trong đơn hàng nên không thể xóa. Bạn có thể đặt tồn kho về 0 để ngừng bán.');
    redirect('admin/products/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$product_id]);
    delete_product_image($product['image']);
    set_flash('success', 'Đã xóa sản phẩm «' . $product['name'] . '».');
} catch (PDOException $ex) {
    set_flash('error', 'Không thể xóa sản phẩm này.');
}
redirect('admin/products/index.php');
