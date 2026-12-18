<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login();

$session_user = current_user();
$order_id = input_id('id');
$order = null;
if ($order_id > 0) {
    // Điều kiện user_id ngăn khách xem đơn của người khác
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
    $stmt->execute([$order_id, $session_user['id']]);
    $order = $stmt->fetch() ?: null;
}
if (!$order) {
    abort_404('Không tìm thấy đơn hàng.');
}

$stmt = $pdo->prepare(
    'SELECT d.product_id, d.quantity, d.price, p.name, p.image
     FROM order_details d JOIN products p ON p.id = d.product_id
     WHERE d.order_id = ?
     ORDER BY d.id ASC'
);
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();

$page_title  = 'Đơn hàng #' . $order['id'];
$active_menu = 'orders';
$extra_css   = ['assets/css/shop.css', 'assets/css/cart.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="<?= BASE_URL ?>/orders/index.php">Đơn hàng của tôi</a> / <span>Đơn #<?= (int) $order['id'] ?></span>
    </nav>

    <h1 class="page-title">Đơn hàng #<?= (int) $order['id'] ?> <?= order_status_badge($order['status']) ?></h1>

    <div class="info-grid">
        <div class="info-card">
            <h2>Thông tin nhận hàng</h2>
            <p><strong><?= e($order['customer_name']) ?></strong></p>
            <p>📞 <?= e($order['customer_phone']) ?></p>
            <p>📍 <?= e($order['shipping_address']) ?></p>
            <?php if (trim((string) $order['note']) !== ''): ?>
                <p>📝 <?= e($order['note']) ?></p>
            <?php endif; ?>
        </div>
        <div class="info-card">
            <h2>Thông tin đơn hàng</h2>
            <p>Ngày đặt: <?= e(format_datetime($order['created_at'])) ?></p>
            <p>Thanh toán: <?= e($order['payment_method'] === 'COD' ? 'Thanh toán khi nhận hàng (COD)' : $order['payment_method']) ?></p>
            <p>Trạng thái: <?= order_status_badge($order['status']) ?></p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div class="cart-product">
                                <img src="<?= e(product_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                                <a href="<?= BASE_URL ?>/product/detail.php?id=<?= (int) $item['product_id'] ?>"><?= e($item['name']) ?></a>
                            </div>
                        </td>
                        <td><?= format_price($item['price']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= format_price((int) $item['price'] * (int) $item['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right"><strong>Tổng cộng</strong></td>
                    <td><strong><?= format_price($order['total_amount']) ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <p><a class="btn btn-outline" href="<?= BASE_URL ?>/orders/index.php">&larr; Quay lại danh sách</a></p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
