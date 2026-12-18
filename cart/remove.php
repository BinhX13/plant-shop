<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_post('cart/index.php');

$product_id = input_id('product_id', 'POST');
if ($product_id > 0 && isset(cart_get()[$product_id])) {
    cart_set($product_id, 0);
    set_flash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
}
redirect('cart/index.php');
