<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login();
require_post('checkout/index.php');

$session_user = current_user();

$name    = input_str('customer_name');
$phone   = input_str('customer_phone');
$address = input_str('shipping_address');
$note    = input_str('note');

// ---- Kiểm tra dữ liệu ----
$errors = [];
$name_len = mb_strlen($name);
if ($name_len < 2 || $name_len > 100) {
    $errors['customer_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
}
if (!is_valid_phone($phone)) {
    $errors['customer_phone'] = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.';
}
$addr_len = mb_strlen($address);
if ($addr_len < 5 || $addr_len > 255) {
    $errors['shipping_address'] = 'Địa chỉ phải từ 5 đến 255 ký tự.';
}
if (mb_strlen($note) > 255) {
    $errors['note'] = 'Ghi chú tối đa 255 ký tự.';
}

if ($errors) {
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old'] = [
        'customer_name'    => $name,
        'customer_phone'   => $phone,
        'shipping_address' => $address,
        'note'             => $note,
    ];
    redirect('checkout/index.php');
}

$cart = cart_get();
if (!$cart) {
    set_flash('warning', 'Giỏ hàng của bạn đang trống.');
    redirect('cart/index.php');
}

// ---- Tạo đơn hàng trong một transaction ----
try {
    $pdo->beginTransaction();

    // Khóa các dòng sản phẩm để kiểm tra và trừ tồn kho an toàn
    $ids = array_map('intval', array_keys($cart));
    sort($ids);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id IN ($placeholders) ORDER BY id FOR UPDATE");
    $stmt->execute($ids);

    $products = [];
    foreach ($stmt->fetchAll() as $row) {
        $products[(int) $row['id']] = $row;
    }

    $total = 0;
    $lines = [];
    foreach ($cart as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if ($qty <= 0) {
            continue;
        }
        if (!isset($products[$pid])) {
            throw new RuntimeException('Một sản phẩm trong giỏ không còn tồn tại. Vui lòng kiểm tra lại giỏ hàng.');
        }
        $product = $products[$pid];
        if ((int) $product['stock'] < $qty) {
            throw new RuntimeException('Sản phẩm «' . $product['name'] . '» chỉ còn ' . (int) $product['stock'] . ' sản phẩm, không đủ số lượng bạn đặt.');
        }
        // Giá luôn lấy từ CSDL, không tin dữ liệu từ trình duyệt
        $price = (int) $product['price'];
        $total += $price * $qty;
        $lines[] = ['product_id' => $pid, 'quantity' => $qty, 'price' => $price];
    }

    if (!$lines) {
        throw new RuntimeException('Giỏ hàng của bạn đang trống.');
    }

    $insert_order = $pdo->prepare(
        'INSERT INTO orders (user_id, customer_name, customer_phone, shipping_address, note, total_amount, payment_method, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert_order->execute([
        $session_user['id'],
        $name,
        $phone,
        $address,
        $note !== '' ? $note : null,
        $total,
        'COD',
        'pending',
    ]);
    $order_id = (int) $pdo->lastInsertId();

    $insert_detail = $pdo->prepare('INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
    $update_stock  = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
    foreach ($lines as $line) {
        $insert_detail->execute([$order_id, $line['product_id'], $line['quantity'], $line['price']]);
        $update_stock->execute([$line['quantity'], $line['product_id']]);
    }

    $pdo->commit();

    cart_clear();
    redirect('checkout/success.php?id=' . $order_id);

} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $ex->getMessage());
    redirect('cart/index.php');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Có lỗi xảy ra khi đặt hàng, vui lòng thử lại sau.');
    redirect('checkout/index.php');
}
