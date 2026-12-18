<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();
require_post('admin/orders/index.php');

$order_id   = input_id('order_id', 'POST');
$new_status = input_str('status');

if ($order_id === 0 || !isset(order_statuses()[$new_status])) {
    set_flash('error', 'Dữ liệu không hợp lệ.');
    redirect('admin/orders/index.php');
}

try {
    $pdo->beginTransaction();

    // Khóa dòng đơn hàng để tránh hai admin cùng đổi trạng thái (gây hoàn kho hai lần)
    $stmt = $pdo->prepare('SELECT id, status FROM orders WHERE id = ? FOR UPDATE');
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException('Đơn hàng không tồn tại.');
    }
    if (!in_array($new_status, order_allowed_transitions($order['status']), true)) {
        throw new RuntimeException(
            'Không thể chuyển đơn từ «' . order_status_label($order['status']) . '» sang «' . order_status_label($new_status) . '».'
        );
    }

    // Hủy đơn: hoàn lại tồn kho cho từng sản phẩm (chỉ xảy ra một lần vì đơn đã hủy không đổi được nữa)
    if ($new_status === 'cancelled') {
        $stmt = $pdo->prepare('SELECT product_id, quantity FROM order_details WHERE order_id = ?');
        $stmt->execute([$order_id]);
        $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        foreach ($stmt->fetchAll() as $line) {
            $restock->execute([(int) $line['quantity'], (int) $line['product_id']]);
        }
    }

    $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$new_status, $order_id]);

    $pdo->commit();

    $msg = 'Đã cập nhật đơn #' . $order_id . ' sang «' . order_status_label($new_status) . '».';
    if ($new_status === 'cancelled') {
        $msg .= ' Tồn kho đã được hoàn lại.';
    }
    set_flash('success', $msg);

} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $ex->getMessage());
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Có lỗi xảy ra khi cập nhật trạng thái, vui lòng thử lại.');
}

redirect('admin/orders/detail.php?id=' . $order_id);
