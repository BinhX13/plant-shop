<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login();

$cart_data = cart_load_items($pdo);
if (!$cart_data['items']) {
    set_flash('warning', 'Giỏ hàng của bạn đang trống.');
    redirect('cart/index.php');
}
if ($cart_data['notes']) {
    set_flash('warning', implode(' ', $cart_data['notes']));
}

// Điền sẵn thông tin từ tài khoản
$session_user = current_user();
$stmt = $pdo->prepare('SELECT full_name, phone, address FROM users WHERE id = ?');
$stmt->execute([$session_user['id']]);
$profile = $stmt->fetch() ?: ['full_name' => '', 'phone' => '', 'address' => ''];

// Dữ liệu và lỗi từ lần gửi form trước (nếu có)
$errors = $_SESSION['checkout_errors'] ?? [];
$old = $_SESSION['checkout_old'] ?? null;
unset($_SESSION['checkout_errors'], $_SESSION['checkout_old']);

$form = $old ?? [
    'customer_name'    => $profile['full_name'],
    'customer_phone'   => (string) $profile['phone'],
    'shipping_address' => (string) $profile['address'],
    'note'             => '',
];

$page_title  = 'Đặt hàng';
$active_menu = 'cart';
$extra_css   = ['assets/css/shop.css', 'assets/css/cart.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h1 class="page-title">Thông tin đặt hàng</h1>

    <div class="checkout-layout">

        <form class="checkout-form" method="post" action="<?= BASE_URL ?>/checkout/place_order.php" novalidate>
            <?= csrf_field() ?>
            <h2>Thông tin nhận hàng</h2>

            <div class="form-group">
                <label for="customer_name">Họ và tên người nhận</label>
                <input type="text" id="customer_name" name="customer_name" value="<?= e($form['customer_name']) ?>" maxlength="100" required>
                <?= field_error($errors, 'customer_name') ?>
            </div>

            <div class="form-group">
                <label for="customer_phone">Số điện thoại</label>
                <input type="tel" id="customer_phone" name="customer_phone" value="<?= e($form['customer_phone']) ?>" maxlength="10" required>
                <?= field_error($errors, 'customer_phone') ?>
            </div>

            <div class="form-group">
                <label for="shipping_address">Địa chỉ giao hàng</label>
                <input type="text" id="shipping_address" name="shipping_address" value="<?= e($form['shipping_address']) ?>" maxlength="255" required>
                <?= field_error($errors, 'shipping_address') ?>
            </div>

            <div class="form-group">
                <label for="note">Ghi chú (không bắt buộc)</label>
                <textarea id="note" name="note" rows="3" maxlength="255"><?= e($form['note']) ?></textarea>
                <?= field_error($errors, 'note') ?>
            </div>

            <h2>Hình thức thanh toán</h2>
            <p class="payment-box">💵 Thanh toán khi nhận hàng (COD)</p>

            <button type="submit" class="btn btn-primary btn-lg">Xác nhận đặt hàng</button>
        </form>

        <aside class="order-summary">
            <h2>Đơn hàng của bạn</h2>
            <ul class="order-items">
                <?php foreach ($cart_data['items'] as $item): ?>
                    <li>
                        <span><?= e($item['name']) ?> <small>× <?= (int) $item['quantity'] ?></small></span>
                        <span><?= format_price($item['subtotal']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="summary-row summary-total">
                <span>Tổng cộng</span>
                <span><?= format_price($cart_data['total']) ?></span>
            </div>
            <a class="continue-link" href="<?= BASE_URL ?>/cart/index.php">&larr; Quay lại giỏ hàng</a>
        </aside>

    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
