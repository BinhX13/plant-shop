<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$search_q    = input_str('q', 'GET');
$category_id = input_id('category');
$page        = max(1, input_id('page'));

$where = [];
$params = [];
if ($category_id > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $category_id;
}
if ($search_q !== '') {
    $where[] = 'p.name LIKE ?';
    $params[] = '%' . addcslashes($search_q, '%_\\') . '%';
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where_sql");
$count_stmt->execute($params);
$pg = paginate((int) $count_stmt->fetchColumn(), 10, $page);

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name
     FROM products p JOIN categories c ON c.id = p.category_id
     $where_sql
     ORDER BY p.id DESC
     LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$page_title   = 'Quản lý sản phẩm';
$admin_active = 'products';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<div class="admin-head">
    <h1 class="admin-title">Quản lý sản phẩm</h1>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/products/create.php">+ Thêm sản phẩm</a>
</div>

<form class="admin-toolbar" method="get" action="">
    <input type="search" name="q" value="<?= e($search_q) ?>" placeholder="Tìm theo tên sản phẩm...">
    <select name="category" data-autosubmit aria-label="Lọc theo danh mục">
        <option value="">Tất cả danh mục</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $category_id === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Lọc</button>
    <?php if ($search_q !== '' || $category_id > 0): ?>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/products/index.php">Xóa lọc</a>
    <?php endif; ?>
</form>

<p class="results-info">Tổng cộng <strong><?= $pg['total'] ?></strong> sản phẩm.</p>

<?php if ($products): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Ảnh</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá</th>
                    <th>Tồn kho</th><th>Nổi bật</th><th>Ngày tạo</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><img class="thumb" src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>"></td>
                        <td><strong><?= e($p['name']) ?></strong></td>
                        <td><?= e($p['category_name']) ?></td>
                        <td><?= format_price($p['price']) ?></td>
                        <td>
                            <?php if ((int) $p['stock'] === 0): ?>
                                <span class="badge badge-cancelled">Hết hàng</span>
                            <?php else: ?>
                                <?= (int) $p['stock'] ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $p['is_featured'] ? '⭐' : '' ?></td>
                        <td><?= e(format_datetime($p['created_at'])) ?></td>
                        <td class="cell-actions">
                            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/products/edit.php?id=<?= (int) $p['id'] ?>">Sửa</a>
                            <form method="post" action="<?= BASE_URL ?>/admin/products/delete.php" class="inline-form"
                                  data-confirm="Bạn có chắc muốn xóa sản phẩm «<?= e($p['name']) ?>»?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination($pg); ?>
<?php else: ?>
    <div class="empty-state"><p>Không có sản phẩm nào phù hợp.</p></div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
