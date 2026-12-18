<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$search_q = input_str('q', 'GET');
$page = max(1, input_id('page'));

$where = '';
$params = [];
if ($search_q !== '') {
    $where = 'WHERE username LIKE ? OR full_name LIKE ?';
    $like = '%' . addcslashes($search_q, '%_\\') . '%';
    $params = [$like, $like];
}

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$count_stmt->execute($params);
$pg = paginate((int) $count_stmt->fetchColumn(), 10, $page);

$stmt = $pdo->prepare(
    "SELECT id, username, full_name, phone, address, role, created_at
     FROM users $where
     ORDER BY id ASC
     LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$page_title   = 'Quản lý người dùng';
$admin_active = 'users';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="admin-title">Danh sách người dùng</h1>

<form class="admin-toolbar" method="get" action="">
    <input type="search" name="q" value="<?= e($search_q) ?>" placeholder="Tìm theo tên đăng nhập hoặc họ tên...">
    <button type="submit" class="btn btn-primary">Tìm kiếm</button>
    <?php if ($search_q !== ''): ?>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/users/index.php">Xóa lọc</a>
    <?php endif; ?>
</form>

<p class="results-info">Tổng cộng <strong><?= $pg['total'] ?></strong> tài khoản.</p>

<?php if ($users): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th><th>Tên đăng nhập</th><th>Họ tên</th><th>Điện thoại</th>
                    <th>Địa chỉ</th><th>Vai trò</th><th>Ngày tạo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $account): ?>
                    <tr>
                        <td><?= (int) $account['id'] ?></td>
                        <td><?= e($account['username']) ?></td>
                        <td><?= e($account['full_name']) ?></td>
                        <td><?= e($account['phone']) ?></td>
                        <td><?= e($account['address']) ?></td>
                        <td>
                            <span class="badge <?= $account['role'] === 'admin' ? 'badge-shipping' : 'badge-completed' ?>">
                                <?= $account['role'] === 'admin' ? 'Quản trị viên' : 'Khách hàng' ?>
                            </span>
                        </td>
                        <td><?= e(format_datetime($account['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
<?php else: ?>
    <div class="empty-state"><p>Không tìm thấy người dùng phù hợp.</p></div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
