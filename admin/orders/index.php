<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$status = input_str('status', 'GET');
if (!isset(order_statuses()[$status])) {
    $status = '';
}
$page = max(1, input_id('page'));

$where_sql = '';
$params = [];
if ($status !== '') {
    $where_sql = 'WHERE status = ?';
    $params[] = $status;
}

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders $where_sql");
$count_stmt->execute($params);
$pg = paginate((int) $count_stmt->fetchColumn(), 10, $page);

$stmt = $pdo->prepare(
    "SELECT id, customer_name, customer_phone, total_amount, status, created_at
     FROM orders $where_sql
     ORDER BY created_at DESC, id DESC
     LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$page_title   = 'Quản lý đơn hàng';
$admin_active = 'orders';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="admin-title">Quản lý đơn hàng</h1>

<div class="status-tabs">
    <a class="<?= $status === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/orders/index.php">Tất cả</a>
    <?php foreach (order_statuses() as $key => $label): ?>
        <a class="<?= $status === $key ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/orders/index.php?status=<?= e($key) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<p class="results-info">Có <strong><?= $pg['total'] ?></strong> đơn hàng.</p>

<?php if ($orders): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Mã đơn</th><th>Khách hàng</th><th>Điện thoại</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày đặt</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><strong>#<?= (int) $order['id'] ?></strong></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e($order['customer_phone']) ?></td>
                        <td><?= format_price($order['total_amount']) ?></td>
                        <td><?= order_status_badge($order['status']) ?></td>
                        <td><?= e(format_datetime($order['created_at'])) ?></td>
                        <td><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/orders/detail.php?id=<?= (int) $order['id'] ?>">Xem chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
<?php else: ?>
    <div class="empty-state"><p>Không có đơn hàng nào.</p></div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
