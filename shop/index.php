<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// ---- Đọc tham số ----
$category_id = input_id('category');
$search_q    = input_str('q', 'GET');

$sort_options = [
    'newest'     => 'Mới nhất',
    'price_asc'  => 'Giá tăng dần',
    'price_desc' => 'Giá giảm dần',
    'name_asc'   => 'Tên A → Z',
];
$order_map = [
    'newest'     => 'p.created_at DESC, p.id DESC',
    'price_asc'  => 'p.price ASC, p.id ASC',
    'price_desc' => 'p.price DESC, p.id ASC',
    'name_asc'   => 'p.name ASC, p.id ASC',
];
$sort = input_str('sort', 'GET');
if (!isset($sort_options[$sort])) {
    $sort = 'newest';
}
$page = max(1, input_id('page'));

// ---- Xây dựng câu truy vấn (tham số luôn qua prepared statement; ORDER BY lấy từ whitelist) ----
$where  = [];
$params = [];
if ($category_id > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $category_id;
}
if ($search_q !== '') {
    $where[]  = 'p.name LIKE ?';
    $params[] = '%' . addcslashes($search_q, '%_\\') . '%';
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where_sql");
$count_stmt->execute($params);
$total = (int) $count_stmt->fetchColumn();

$pg = paginate($total, 12, $page);

$list_sql = "SELECT p.*, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             $where_sql
             ORDER BY {$order_map[$sort]}
             LIMIT {$pg['per_page']} OFFSET {$pg['offset']}";
$list_stmt = $pdo->prepare($list_sql);
$list_stmt->execute($params);
$products = $list_stmt->fetchAll();

// ---- Danh mục cho thanh bên ----
$categories = $pdo->query(
    'SELECT c.id, c.name, COUNT(p.id) AS product_count
     FROM categories c LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name ORDER BY c.id ASC'
)->fetchAll();

$current_category = null;
foreach ($categories as $cat) {
    if ((int) $cat['id'] === $category_id) {
        $current_category = $cat;
    }
}

$heading = $current_category ? $current_category['name'] : 'Tất cả sản phẩm';

$page_title  = $current_category ? $current_category['name'] : 'Sản phẩm';
$active_menu = 'shop';
$extra_css   = ['assets/css/shop.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">

    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a> / <span>Sản phẩm</span>
        <?php if ($current_category): ?> / <span><?= e($current_category['name']) ?></span><?php endif; ?>
    </nav>

    <div class="shop-layout">

        <aside class="shop-sidebar">
            <h2 class="sidebar-title">Danh mục</h2>
            <ul class="category-list">
                <li>
                    <a class="<?= $category_id === 0 ? 'active' : '' ?>" href="<?= e(query_with(['category' => null, 'page' => null])) ?>">Tất cả</a>
                </li>
                <?php foreach ($categories as $cat): ?>
                    <li>
                        <a class="<?= (int) $cat['id'] === $category_id ? 'active' : '' ?>"
                           href="<?= e(query_with(['category' => (int) $cat['id'], 'page' => null])) ?>">
                            <?= e($cat['name']) ?> <span class="count">(<?= (int) $cat['product_count'] ?>)</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <section class="shop-content">
            <h1 class="page-title"><?= e($heading) ?></h1>

            <form class="shop-toolbar" method="get" action="">
                <?php if ($category_id > 0): ?>
                    <input type="hidden" name="category" value="<?= $category_id ?>">
                <?php endif; ?>
                <input type="search" name="q" value="<?= e($search_q) ?>" placeholder="Nhập tên cây hoặc dụng cụ..." aria-label="Từ khóa tìm kiếm">
                <select name="sort" data-autosubmit aria-label="Sắp xếp theo">
                    <?php foreach ($sort_options as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Lọc</button>
            </form>

            <p class="results-info">
                Tìm thấy <strong><?= $total ?></strong> sản phẩm
                <?php if ($search_q !== ''): ?>cho từ khóa «<strong><?= e($search_q) ?></strong>»<?php endif; ?>.
            </p>

            <?php if ($products): ?>
                <div class="product-grid product-grid-3">
                    <?php foreach ($products as $p) { render_product_card($p); } ?>
                </div>
                <?php render_pagination($pg); ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Không tìm thấy sản phẩm phù hợp.</p>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/shop/index.php">Xem tất cả sản phẩm</a>
                </div>
            <?php endif; ?>
        </section>

    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
