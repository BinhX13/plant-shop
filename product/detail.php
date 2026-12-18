<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$product_id = input_id('id');
$product = null;
if ($product_id > 0) {
    $stmt = $pdo->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.id = ?'
    );
    $stmt->execute([$product_id]);
    $product = $stmt->fetch() ?: null;
}
if (!$product) {
    abort_404('Sản phẩm không tồn tại hoặc đã bị xóa.');
}

$stock = (int) $product['stock'];
$in_stock = $stock > 0;

// Sản phẩm cùng danh mục
$rel_stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id <> ?
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 4'
);
$rel_stmt->execute([$product['category_id'], $product['id']]);
$related = $rel_stmt->fetchAll();

$page_title  = $product['name'];
$active_menu = 'shop';
$extra_css   = ['assets/css/shop.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">

    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a> /
        <a href="<?= BASE_URL ?>/shop/index.php">Sản phẩm</a> /
        <a href="<?= BASE_URL ?>/shop/index.php?category=<?= (int) $product['category_id'] ?>"><?= e($product['category_name']) ?></a> /
        <span><?= e($product['name']) ?></span>
    </nav>

    <div class="product-detail">
        <div class="pd-gallery">
            <img src="<?= e(product_image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
        </div>

        <div class="pd-info">
            <span class="product-cat"><?= e($product['category_name']) ?></span>
            <h1><?= e($product['name']) ?></h1>
            <div class="pd-price"><?= format_price($product['price']) ?></div>

            <p class="pd-stock <?= $in_stock ? 'in' : 'out' ?>">
                <?= $in_stock ? 'Còn hàng: ' . $stock . ' sản phẩm' : 'Tạm hết hàng' ?>
            </p>

            <form method="post" action="<?= BASE_URL ?>/cart/add.php" class="add-to-cart">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <input type="hidden" name="redirect" value="<?= e(BASE_URL . '/product/detail.php?id=' . (int) $product['id']) ?>">

                <label for="quantity">Số lượng</label>
                <input type="number" id="quantity" name="quantity" class="qty-input" value="1" min="1" max="<?= max(1, $stock) ?>" <?= $in_stock ? '' : 'disabled' ?>>
                <button type="submit" class="btn btn-primary" <?= $in_stock ? '' : 'disabled' ?>>Thêm vào giỏ hàng</button>
            </form>

            <?php if (!$in_stock): ?>
                <p class="text-muted">Sản phẩm này hiện đã hết hàng, bạn vui lòng quay lại sau.</p>
            <?php endif; ?>

            <div class="pd-desc">
                <h2>Mô tả chi tiết</h2>
                <?php if (trim((string) $product['description']) !== ''): ?>
                    <p><?= nl2br(e($product['description'])) ?></p>
                <?php else: ?>
                    <p class="text-muted">Chưa có mô tả cho sản phẩm này.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($related): ?>
        <section class="section">
            <div class="section-head">
                <h2 class="section-title">Sản phẩm cùng danh mục</h2>
            </div>
            <div class="product-grid">
                <?php foreach ($related as $p) { render_product_card($p); } ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
