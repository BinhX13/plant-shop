<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$categories = $pdo->query(
    'SELECT c.id, c.name, c.description, COUNT(p.id) AS product_count
     FROM categories c LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name, c.description
     ORDER BY c.id ASC'
)->fetchAll();

$page_title   = 'Quản lý danh mục';
$admin_active = 'categories';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<div class="admin-head">
    <h1 class="admin-title">Quản lý danh mục</h1>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/categories/create.php">+ Thêm danh mục</a>
</div>

<?php if ($categories): ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>ID</th><th>Tên danh mục</th><th>Mô tả</th><th>Số sản phẩm</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= (int) $cat['id'] ?></td>
                        <td><strong><?= e($cat['name']) ?></strong></td>
                        <td class="cell-desc"><?= e(mb_strimwidth((string) $cat['description'], 0, 90, '…', 'UTF-8')) ?></td>
                        <td><?= (int) $cat['product_count'] ?></td>
                        <td class="cell-actions">
                            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/categories/edit.php?id=<?= (int) $cat['id'] ?>">Sửa</a>
                            <form method="post" action="<?= BASE_URL ?>/admin/categories/delete.php" class="inline-form"
                                  data-confirm="Bạn có chắc muốn xóa danh mục «<?= e($cat['name']) ?>»?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state"><p>Chưa có danh mục nào.</p></div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
