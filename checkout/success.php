<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login();

$session_user = current_user();
$order_id = input_id('id');
$order = null;
if ($order_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
    $stmt->execute([$order_id, $session_user['id']]);
    $order = $stmt->fetch() ?: null;
}
if (!$order) {
    abort_404('Không tìm thấy đơn hàng.');
}

$page_title  = 'Đặt hàng thành công';
$active_menu = 'cart';
$extra_css   = ['assets/css/shop.css', 'assets/css/cart.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="success-box">
        <div class="success-icon" aria-hidden="true">✅</div>
        <h1>Đặt hàng thành công!</h1>
        <p>Cảm ơn bạn đã mua sắm. Đơn hàng của bạn đã được ghi nhận, chúng tôi sẽ liên hệ xác nhận trong thời gian sớm nhất.</p>

        <dl class="success-info">
            <dt>Mã đơn hàng</dt><dd>#<?= (int) $order['id'] ?></dd>
            <dt>Người nhận</dt><dd><?= e($order['customer_name']) ?> – <?= e($order['customer_phone']) ?></dd>
            <dt>Địa chỉ giao</dt><dd><?= e($order['shipping_address']) ?></dd>
            <dt>Thanh toán</dt><dd>Thanh toán khi nhận hàng (COD)</dd>
            <dt>Tổng tiền</dt><dd><strong><?= format_price($order['total_amount']) ?></strong></dd>
            <dt>Trạng thái</dt><dd><?= order_status_badge($order['status']) ?></dd>
        </dl>

        <div class="success-actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/orders/detail.php?id=<?= (int) $order['id'] ?>">Xem chi tiết đơn</a>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/shop/index.php">Tiếp tục mua sắm</a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
