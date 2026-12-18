<?php
/**
 * includes/product_card.php
 * Hàm hiển thị một thẻ sản phẩm (dùng ở trang chủ, trang sản phẩm, sản phẩm liên quan).
 * $p cần có: id, name, price, stock, image; tùy chọn: category_name, is_featured.
 */
function render_product_card(array $p): void
{
    $url = BASE_URL . '/product/detail.php?id=' . (int) $p['id'];
    $stock = (int) $p['stock'];
    ?>
    <article class="product-card">
        <a class="product-thumb" href="<?= $url ?>">
            <img src="<?= e(product_image_url($p['image'] ?? '')) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            <?php if (!empty($p['is_featured'])): ?>
                <span class="ribbon">Nổi bật</span>
            <?php endif; ?>
            <?php if ($stock <= 0): ?>
                <span class="ribbon ribbon-out">Hết hàng</span>
            <?php endif; ?>
        </a>
        <div class="product-info">
            <?php if (!empty($p['category_name'])): ?>
                <span class="product-cat"><?= e($p['category_name']) ?></span>
            <?php endif; ?>
            <h3 class="product-name"><a href="<?= $url ?>"><?= e($p['name']) ?></a></h3>
            <div class="product-price"><?= format_price($p['price']) ?></div>
            <div class="product-stock <?= $stock > 0 ? 'in' : 'out' ?>">
                <?= $stock > 0 ? 'Còn ' . $stock . ' sản phẩm' : 'Tạm hết hàng' ?>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= $url ?>">Xem chi tiết</a>
        </div>
    </article>
    <?php
}
