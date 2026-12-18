<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();
require_post('admin/categories/index.php');

$category_id = input_id('id', 'POST');
if ($category_id === 0) {
    set_flash('error', 'Danh mục không hợp lệ.');
    redirect('admin/categories/index.php');
}

$stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = ?');
$stmt->execute([$category_id]);
$category = $stmt->fetch();
if (!$category) {
    set_flash('error', 'Danh mục không tồn tại.');
    redirect('admin/categories/index.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
$stmt->execute([$category_id]);
$product_count = (int) $stmt->fetchColumn();

if ($product_count > 0) {
    set_flash('error', 'Không thể xóa danh mục «' . $category['name'] . '» vì còn ' . $product_count . ' sản phẩm thuộc danh mục này.');
    redirect('admin/categories/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$category_id]);
    set_flash('success', 'Đã xóa danh mục «' . $category['name'] . '».');
} catch (PDOException $ex) {
    set_flash('error', 'Không thể xóa danh mục này.');
}
redirect('admin/categories/index.php');
