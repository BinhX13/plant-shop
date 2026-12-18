<?php
require_once __DIR__ . '/../includes/bootstrap.php';

logout_user();
set_flash('success', 'Bạn đã đăng xuất.');
redirect('index.php');
