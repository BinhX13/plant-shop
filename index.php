<?php
require_once __DIR__ . '/includes/bootstrap.php';

$categories = $pdo->query(
    'SELECT c.id, c.name, c.description, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name, c.description
     ORDER BY c.id ASC'
)->fetchAll();

$featured = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.is_featured = 1
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 4'
)->fetchAll();

$newest = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM products p JOIN categories c ON c.id = p.category_id
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 8'
)->fetchAll();

$category_icons = ['🪴', '🌵', '🏺', '🛠️', '🌱', '🌿'];

$page_title  = 'Trang chủ';
$active_menu = 'home';
$extra_css   = ['assets/css/shop.css'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <h1>Mang thiên nhiên vào ngôi nhà của bạn</h1>
        <p>Cây cảnh, sen đá, chậu đẹp và dụng cụ làm vườn chọn lọc, giao tận nơi, thanh toán khi nhận hàng.</p>
        <a class="btn btn-accent" href="<?= BASE_URL ?>/shop/index.php">Xem tất cả sản phẩm</a>
    </div>
</section>

<div class="container">

    <section class="section">
        <div class="section-head">
            <h2 class="section-title">Danh mục nổi bật</h2>
        </div>
        <?php if ($categories): ?>
            <div class="category-grid">
                <?php foreach ($categories as $i => $cat): ?>
                    <a class="category-card" href="<?= BASE_URL ?>/shop/index.php?category=<?= (int) $cat['id'] ?>">
                        <span class="category-icon" aria-hidden="true"><?= $category_icons[$i % count($category_icons)] ?></span>
                        <span class="category-name"><?= e($cat['name']) ?></span>
                        <span class="category-count"><?= (int) $cat['product_count'] ?> sản phẩm</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted">Chưa có danh mục nào.</p>
        <?php endif; ?>
    </section>

    <?php if ($featured): ?>
    <section class="section">
        <div class="section-head">
            <h2 class="section-title">Sản phẩm nổi bật</h2>
            <a href="<?= BASE_URL ?>/shop/index.php">Xem tất cả &rarr;</a>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $p) { render_product_card($p); } ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="section">
        <div class="section-head">
            <h2 class="section-title">Sản phẩm mới</h2>
            <a href="<?= BASE_URL ?>/shop/index.php">Xem tất cả &rarr;</a>
        </div>
        <?php if ($newest): ?>
            <div class="product-grid">
                <?php foreach ($newest as $p) { render_product_card($p); } ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>Cửa hàng chưa có sản phẩm nào. Hãy quay lại sau nhé!</p>
            </div>
        <?php endif; ?>
    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
