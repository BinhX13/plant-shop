<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$order_id = input_id('id');
$order = null;
if ($order_id > 0) {
    $stmt = $pdo->prepare(
        'SELECT o.*, u.username
         FROM orders o LEFT JOIN users u ON u.id = o.user_id
         WHERE o.id = ?'
    );
    $stmt->execute([$order_id]);
    $order = $stmt->fetch() ?: null;
}
if (!$order) {
    set_flash('error', 'Đơn hàng không tồn tại.');
    redirect('admin/orders/index.php');
}

$stmt = $pdo->prepare(
    'SELECT d.product_id, d.quantity, d.price, p.name, p.image
     FROM order_details d JOIN products p ON p.id = d.product_id
     WHERE d.order_id = ?
     ORDER BY d.id ASC'
);
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();

// Các nút chuyển trạng thái hợp lệ
$next_statuses = order_allowed_transitions($order['status']);
$action_labels = [
    'shipping'  => 'Xác nhận & chuyển sang Đang giao',
    'completed' => 'Đánh dấu Hoàn thành',
    'cancelled' => 'Hủy đơn (hoàn lại tồn kho)',
];

$page_title   = 'Đơn hàng #' . $order['id'];
$admin_active = 'orders';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<div class="admin-head">
    <h1 class="admin-title">Đơn hàng #<?= (int) $order['id'] ?> <?= order_status_badge($order['status']) ?></h1>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/orders/index.php">&larr; Danh sách đơn</a>
</div>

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
        <p>Tài khoản đặt: <?= $order['username'] ? e($order['username']) : '<span class="text-muted">(khách vãng lai)</span>' ?></p>
        <p>Ngày đặt: <?= e(format_datetime($order['created_at'])) ?></p>
        <p>Thanh toán: <?= e($order['payment_method'] === 'COD' ? 'Thanh toán khi nhận hàng (COD)' : $order['payment_method']) ?></p>
        <p>Trạng thái: <?= order_status_badge($order['status']) ?></p>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Sản phẩm</th><th>Đơn giá (lúc mua)</th><th>Số lượng</th><th>Thành tiền</th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <div class="cart-product">
                            <img class="thumb" src="<?= e(product_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                            <span><?= e($item['name']) ?></span>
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

<div class="status-panel">
    <h2>Cập nhật trạng thái</h2>
    <?php if ($next_statuses): ?>
        <form method="post" action="<?= BASE_URL ?>/admin/orders/update_status.php" class="status-form">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
            <?php foreach ($next_statuses as $to): ?>
                <button type="submit" name="status" value="<?= e($to) ?>"
                        class="btn <?= $to === 'cancelled' ? 'btn-danger' : 'btn-primary' ?>"
                        <?= $to === 'cancelled' ? 'data-confirm="Bạn có chắc muốn hủy đơn này? Tồn kho sẽ được hoàn lại."' : '' ?>>
                    <?= e($action_labels[$to] ?? order_status_label($to)) ?>
                </button>
            <?php endforeach; ?>
        </form>
    <?php else: ?>
        <p class="text-muted">Đơn hàng ở trạng thái «<?= e(order_status_label($order['status'])) ?>» nên không thể thay đổi thêm.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
