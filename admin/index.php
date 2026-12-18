<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

// ---- Thống kê đơn hàng theo trạng thái ----
$status_counts = array_fill_keys(array_keys(order_statuses()), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM orders GROUP BY status')->fetchAll() as $row) {
    $status_counts[$row['status']] = (int) $row['c'];
}

$revenue         = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn();
$total_products  = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$out_of_stock    = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock = 0')->fetchColumn();
$total_cats      = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$total_customers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$recent_orders = $pdo->query(
    'SELECT id, customer_name, total_amount, status, created_at
     FROM orders ORDER BY created_at DESC, id DESC LIMIT 5'
)->fetchAll();

$page_title   = 'Tổng quan';
$admin_active = 'dashboard';
require_once __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="admin-title">Tổng quan</h1>

<div class="stat-grid">
    <?php foreach (order_statuses() as $status_key => $status_label): ?>
        <a class="stat-card stat-<?= e($status_key) ?>" href="<?= BASE_URL ?>/admin/orders/index.php?status=<?= e($status_key) ?>">
            <span class="stat-label">Đơn <?= e(mb_strtolower($status_label)) ?></span>
            <span class="stat-value"><?= $status_counts[$status_key] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="stat-grid">
    <div class="stat-card stat-money">
        <span class="stat-label">Doanh thu (đơn hoàn thành)</span>
        <span class="stat-value"><?= format_price($revenue) ?></span>
    </div>
    <a class="stat-card" href="<?= BASE_URL ?>/admin/products/index.php">
        <span class="stat-label">Sản phẩm</span>
        <span class="stat-value"><?= $total_products ?></span>
    </a>
    <a class="stat-card stat-warn" href="<?= BASE_URL ?>/admin/products/index.php">
        <span class="stat-label">Sản phẩm hết hàng</span>
        <span class="stat-value"><?= $out_of_stock ?></span>
    </a>
    <a class="stat-card" href="<?= BASE_URL ?>/admin/categories/index.php">
        <span class="stat-label">Danh mục</span>
        <span class="stat-value"><?= $total_cats ?></span>
    </a>
    <a class="stat-card" href="<?= BASE_URL ?>/admin/users/index.php">
        <span class="stat-label">Khách hàng</span>
        <span class="stat-value"><?= $total_customers ?></span>
    </a>
</div>

<h2 class="admin-subtitle">5 đơn hàng mới nhất</h2>
<?php if ($recent_orders): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày đặt</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($recent_orders as $order): ?>
                    <tr>
                        <td><strong>#<?= (int) $order['id'] ?></strong></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= format_price($order['total_amount']) ?></td>
                        <td><?= order_status_badge($order['status']) ?></td>
                        <td><?= e(format_datetime($order['created_at'])) ?></td>
                        <td><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/orders/detail.php?id=<?= (int) $order['id'] ?>">Xem</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="text-muted">Chưa có đơn hàng nào.</p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
