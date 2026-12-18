<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_login();

$session_user = current_user();
$page = max(1, input_id('page'));

// Luôn lọc theo user_id lấy từ session, không lấy từ URL
$count_stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
$count_stmt->execute([$session_user['id']]);
$pg = paginate((int) $count_stmt->fetchColumn(), 10, $page);

$stmt = $pdo->prepare(
    "SELECT o.id, o.total_amount, o.status, o.created_at,
            (SELECT COALESCE(SUM(d.quantity), 0) FROM order_details d WHERE d.order_id = o.id) AS item_count
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
);
$stmt->execute([$session_user['id']]);
$orders = $stmt->fetchAll();

$page_title  = 'Đơn hàng của tôi';
$active_menu = 'orders';
$extra_css   = ['assets/css/shop.css', 'assets/css/cart.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h1 class="page-title">Lịch sử đơn hàng</h1>

    <?php if (!$orders): ?>
        <div class="empty-state">
            <p>Bạn chưa có đơn hàng nào.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/shop/index.php">Mua sắm ngay</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Số sản phẩm</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong>#<?= (int) $order['id'] ?></strong></td>
                            <td><?= e(format_datetime($order['created_at'])) ?></td>
                            <td><?= (int) $order['item_count'] ?></td>
                            <td><?= format_price($order['total_amount']) ?></td>
                            <td><?= order_status_badge($order['status']) ?></td>
                            <td><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/orders/detail.php?id=<?= (int) $order['id'] ?>">Xem chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php render_pagination($pg); ?>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
