<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$back = sanitize_redirect(input_str('redirect'), 'cart/index.php');
require_post($back);

$product_id = input_id('product_id', 'POST');
$quantity = filter_var(input_str('quantity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);

if ($product_id === 0 || $quantity === false) {
    set_flash('error', 'Dữ liệu không hợp lệ. Vui lòng chọn số lượng từ 1 trở lên.');
    redirect($back);
}

$stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ?');
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Sản phẩm không tồn tại hoặc đã bị xóa.');
    redirect('shop/index.php');
}

$stock = (int) $product['stock'];
if ($stock <= 0) {
    set_flash('error', '«' . $product['name'] . '» hiện đã hết hàng.');
    redirect($back);
}

$in_cart = (int) (cart_get()[$product_id] ?? 0);
$new_qty = $in_cart + $quantity;

if ($new_qty > $stock) {
    $msg = 'Không đủ hàng: «' . $product['name'] . '» chỉ còn ' . $stock . ' sản phẩm';
    if ($in_cart > 0) {
        $msg .= ' (trong giỏ của bạn đã có ' . $in_cart . ')';
    }
    set_flash('error', $msg . '.');
    redirect($back);
}

cart_set($product_id, $new_qty);
set_flash('success', 'Đã thêm «' . $product['name'] . '» vào giỏ hàng.');
redirect($back);
