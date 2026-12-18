<?php
/**
 * includes/cart.php
 * Giỏ hàng lưu trong session: $_SESSION['cart'] = [product_id => quantity]
 */

function cart_get(): array
{
    return (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
}

/** Tổng số lượng sản phẩm trong giỏ (hiển thị trên header). */
function cart_count(): int
{
    $total = 0;
    foreach (cart_get() as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

/** Đặt số lượng cho một sản phẩm; số lượng <= 0 thì xóa khỏi giỏ. */
function cart_set(int $product_id, int $quantity): void
{
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * Đọc giỏ hàng kèm thông tin sản phẩm từ DB (giá luôn lấy từ DB).
 * Tự động loại sản phẩm đã bị xóa/hết hàng và chỉnh số lượng vượt tồn kho.
 * Trả về: ['items' => [...], 'total' => int, 'notes' => [chuỗi thông báo]]
 */
function cart_load_items(PDO $pdo): array
{
    $result = ['items' => [], 'total' => 0, 'notes' => []];
    $cart = cart_get();
    if (!$cart) {
        return $result;
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price, stock, image FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);

    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[(int) $row['id']] = $row;
    }

    foreach ($cart as $product_id => $quantity) {
        $product_id = (int) $product_id;
        $quantity = (int) $quantity;

        if ($quantity <= 0) {
            unset($_SESSION['cart'][$product_id]);
            continue;
        }
        if (!isset($rows[$product_id])) {
            unset($_SESSION['cart'][$product_id]);
            $result['notes'][] = 'Một sản phẩm không còn tồn tại và đã được loại khỏi giỏ hàng.';
            continue;
        }

        $row = $rows[$product_id];
        $stock = (int) $row['stock'];

        if ($stock <= 0) {
            unset($_SESSION['cart'][$product_id]);
            $result['notes'][] = '«' . $row['name'] . '» đã hết hàng và được loại khỏi giỏ.';
            continue;
        }
        if ($quantity > $stock) {
            $quantity = $stock;
            $_SESSION['cart'][$product_id] = $quantity;
            $result['notes'][] = '«' . $row['name'] . '» chỉ còn ' . $stock . ' sản phẩm, số lượng đã được điều chỉnh.';
        }

        $subtotal = (int) $row['price'] * $quantity;
        $result['items'][] = [
            'id'       => $product_id,
            'name'     => $row['name'],
            'price'    => (int) $row['price'],
            'stock'    => $stock,
            'image'    => $row['image'],
            'quantity' => $quantity,
            'subtotal' => $subtotal,
        ];
        $result['total'] += $subtotal;
    }
    return $result;
}
