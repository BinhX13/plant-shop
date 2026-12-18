<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

$category_id = input_id('id');
$category = null;
if ($category_id > 0) {
    $stmt = $pdo->prepare('SELECT id, name, description FROM categories WHERE id = ?');
    $stmt->execute([$category_id]);
    $category = $stmt->fetch() ?: null;
}
if (!$category) {
    set_flash('error', 'Danh mục không tồn tại.');
    redirect('admin/categories/index.php');
}

$errors = [];
$form = ['name' => $category['name'], 'description' => (string) $category['description']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['form'] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $form['name'] = input_str('name');
        $form['description'] = input_str('description');

        $len = mb_strlen($form['name']);
        if ($len < 2 || $len > 100) {
            $errors['name'] = 'Tên danh mục phải từ 2 đến 100 ký tự.';
        }
        if (mb_strlen($form['description']) > 1000) {
            $errors['description'] = 'Mô tả tối đa 1000 ký tự.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND id <> ?');
            $stmt->execute([$form['name'], $category['id']]);
            if ($stmt->fetch()) {
                $errors['name'] = 'Tên danh mục đã tồn tại.';
            }
        }
        if (!$errors) {
            try {
                $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
                $stmt->execute([$form['name'], $form['description'] !== '' ? $form['description'] : null, $category['id']]);
                set_flash('success', 'Đã cập nhật danh mục «' . $form['name'] . '».');
                redirect('admin/categories/index.php');
            } catch (PDOException $ex) {
                $errors['name'] = ($ex->getCode() === '23000') ? 'Tên danh mục đã tồn tại.' : 'Không thể lưu danh mục, vui lòng thử lại.';
            }
        }
    }
}

$page_title   = 'Sửa danh mục';
$admin_active = 'categories';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<h1 class="admin-title">Sửa danh mục #<?= (int) $category['id'] ?></h1>

<form method="post" action="" class="admin-form" novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
    <?php endif; ?>

    <div class="form-group">
        <label for="name">Tên danh mục *</label>
        <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" maxlength="100" required>
        <?= field_error($errors, 'name') ?>
    </div>
    <div class="form-group">
        <label for="description">Mô tả</label>
        <textarea id="description" name="description" rows="4" maxlength="1000"><?= e($form['description']) ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Cập nhật</button>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/categories/index.php">Hủy</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
