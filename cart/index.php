<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$cart_data = cart_load_items($pdo);
if ($cart_data['notes']) {
    set_flash('warning', implode(' ', $cart_data['notes']));
}

$page_title  = 'Giỏ hàng';
$active_menu = 'cart';
$extra_css   = ['assets/css/shop.css', 'assets/css/cart.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h1 class="page-title">Giỏ hàng của bạn</h1>

    <?php if (!$cart_data['items']): ?>
        <div class="empty-state">
            <p>Giỏ hàng đang trống.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/shop/index.php">Tiếp tục mua sắm</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= BASE_URL ?>/cart/update.php">
            <?= csrf_field() ?>
            <div class="cart-layout">

                <div class="table-wrap">
                    <table class="table cart-table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Thành tiền</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_data['items'] as $item): ?>
                                <tr>
                                    <td>
                                        <div class="cart-product">
                                            <img src="<?= e(product_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                                            <a href="<?= BASE_URL ?>/product/detail.php?id=<?= (int) $item['id'] ?>"><?= e($item['name']) ?></a>
                                        </div>
                                    </td>
                                    <td><?= format_price($item['price']) ?></td>
                                    <td>
                                        <input type="number" class="qty-input"
                                               name="quantities[<?= (int) $item['id'] ?>]"
                                               value="<?= (int) $item['quantity'] ?>"
                                               min="0" max="<?= (int) $item['stock'] ?>"
                                               aria-label="Số lượng <?= e($item['name']) ?>">
                                        <div class="text-muted small">Còn <?= (int) $item['stock'] ?></div>
                                    </td>
                                    <td><strong><?= format_price($item['subtotal']) ?></strong></td>
                                    <td>
                                        <button type="submit" class="link-danger"
                                                formaction="<?= BASE_URL ?>/cart/remove.php"
                                                name="product_id" value="<?= (int) $item['id'] ?>">Xóa</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <aside class="cart-summary">
                    <h2>Tóm tắt đơn hàng</h2>
                    <div class="summary-row">
                        <span>Tạm tính</span>
                        <span><?= format_price($cart_data['total']) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Phí vận chuyển</span>
                        <span>Thỏa thuận khi xác nhận</span>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Tổng cộng</span>
                        <span><?= format_price($cart_data['total']) ?></span>
                    </div>
                    <button type="submit" class="btn btn-outline btn-block">Cập nhật giỏ hàng</button>
                    <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/checkout/index.php">Tiến hành đặt hàng</a>
                    <a class="continue-link" href="<?= BASE_URL ?>/shop/index.php">&larr; Tiếp tục mua sắm</a>
                </aside>

            </div>
        </form>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
