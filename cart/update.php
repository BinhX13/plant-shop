<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_post('cart/index.php');

$quantities = $_POST['quantities'] ?? [];
if (!is_array($quantities) || !$quantities) {
    redirect('cart/index.php');
}

// Lọc dữ liệu hợp lệ: [product_id => quantity]
$requested = [];
foreach ($quantities as $pid => $qty) {
    $pid = filter_var($pid, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $qty = is_string($qty) ? filter_var(trim($qty), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]) : false;
    if ($pid !== false && $qty !== false) {
        $requested[(int) $pid] = (int) $qty;
    }
}
if (!$requested) {
    set_flash('error', 'Số lượng không hợp lệ.');
    redirect('cart/index.php');
}

$ids = array_keys($requested);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT id, name, stock FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products = [];
foreach ($stmt->fetchAll() as $row) {
    $products[(int) $row['id']] = $row;
}

$notes = [];
foreach ($requested as $pid => $qty) {
    // Chỉ cập nhật sản phẩm đang có trong giỏ
    if (!isset(cart_get()[$pid])) {
        continue;
    }
    if (!isset($products[$pid])) {
        cart_set($pid, 0);
        continue;
    }
    $stock = (int) $products[$pid]['stock'];
    if ($qty > $stock) {
        $notes[] = '«' . $products[$pid]['name'] . '» chỉ còn ' . $stock . ' sản phẩm nên số lượng đã được điều chỉnh.';
        $qty = $stock;
    }
    cart_set($pid, $qty);
}

if ($notes) {
    set_flash('warning', implode(' ', $notes));
} else {
    set_flash('success', 'Đã cập nhật giỏ hàng.');
}
redirect('cart/index.php');
