<?php
/**
 * includes/bootstrap.php
 * Nạp mọi thứ cần thiết cho một trang: kết nối DB, session, hàm tiện ích, xác thực, giỏ hàng.
 * Mỗi trang PHP chỉ cần: require_once __DIR__ . '/../includes/bootstrap.php';
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/product_card.php';
