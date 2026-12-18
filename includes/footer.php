<?php
/**
 * includes/footer.php
 * Phần cuối trang dùng chung cho giao diện KHÁCH HÀNG.
 * Đóng thẻ <main> đã mở trong header.php, hiển thị chân trang và nạp JavaScript.
 *
 * Biến tùy chọn của trang (khai báo TRƯỚC khi include footer):
 *   $extra_js = ['assets/js/shop.js'];   // file JS riêng của trang (đường dẫn tính từ gốc website)
 *
 * LƯU Ý: jQuery chỉ được nạp ở cuối trang. Nếu cần viết script riêng cho trang,
 * hãy đặt vào $extra_js hoặc viết <script> SAU dòng include footer.php.
 *
 * Danh sách danh mục ở chân trang lấy từ DB nếu biến $pdo có sẵn (từ config/db.php).
 */

// BASE_URL được định nghĩa trong header.php, nên footer phải luôn được include SAU header.
$extra_js = $extra_js ?? [];

// Lấy danh mục cho chân trang (nếu có kết nối DB); lỗi thì bỏ qua, không làm hỏng trang
$footer_categories = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $footer_categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
    } catch (PDOException $ex) {
        $footer_categories = [];
    }
}
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">

        <section class="footer-col">
            <h3 class="footer-title">🌿 Plant &amp; Garden</h3>
            <p>Cửa hàng cây cảnh và dụng cụ làm vườn. Mang không gian xanh đến ngôi nhà của bạn với những loại cây dễ trồng, chậu đẹp và phụ kiện chăm sóc đầy đủ.</p>
        </section>

        <section class="footer-col">
            <h3 class="footer-title">Danh mục</h3>
            <ul class="footer-links">
                <?php if ($footer_categories): ?>
                    <?php foreach ($footer_categories as $cat): ?>
                        <li>
                            <a href="<?= BASE_URL ?>/shop/index.php?category=<?= (int) $cat['id'] ?>">
                                <?= e($cat['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li><a href="<?= BASE_URL ?>/shop/index.php">Tất cả sản phẩm</a></li>
                <?php endif; ?>
            </ul>
        </section>

        <section class="footer-col">
            <h3 class="footer-title">Hỗ trợ khách hàng</h3>
            <ul class="footer-links">
                <li><a href="<?= BASE_URL ?>/cart/index.php">Giỏ hàng</a></li>
                <li><a href="<?= BASE_URL ?>/orders/index.php">Tra cứu đơn hàng</a></li>
                <li><a href="<?= BASE_URL ?>/auth/login.php">Đăng nhập</a></li>
                <li><a href="<?= BASE_URL ?>/auth/register.php">Đăng ký tài khoản</a></li>
            </ul>
        </section>

        <section class="footer-col">
            <h3 class="footer-title">Liên hệ</h3>
            <ul class="footer-contact">
                <li>📍 1 Võ Văn Ngân, TP. Thủ Đức, TP.HCM</li>
                <li>📞 0900 000 001</li>
                <li>✉️ plantgarden@example.com</li>
                <li>🕗 8:00 – 21:00 (Thứ 2 – Chủ nhật)</li>
            </ul>
        </section>

    </div>

    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?= date('Y') ?> Plant &amp; Garden Shop. Đồ án môn Thiết kế ứng dụng Web.</p>
        </div>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php foreach ($extra_js as $js): ?>
    <script src="<?= BASE_URL ?>/<?= e(ltrim($js, '/')) ?>"></script>
<?php endforeach; ?>
</body>
</html>
