<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$redirect_to = sanitize_redirect(
    input_str('redirect', 'POST') !== '' ? input_str('redirect', 'POST') : input_str('redirect', 'GET'),
    ''
);

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $username = input_str('username');
        $password = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';

        $stmt = $pdo->prepare('SELECT id, username, password, full_name, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $account = $stmt->fetch();

        if ($account && password_verify($password, $account['password'])) {
            login_user($account);
            set_flash('success', 'Xin chào ' . $account['full_name'] . '! Đăng nhập thành công.');
            if ($redirect_to !== '') {
                redirect($redirect_to);
            }
            redirect($account['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        }
        // Thông báo chung, không tiết lộ username có tồn tại hay không
        $error = 'Sai tên đăng nhập hoặc mật khẩu.';
    }
}

$page_title = 'Đăng nhập';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="auth-card">
        <h1>Đăng nhập</h1>
        <p class="text-muted">Chào mừng bạn quay trở lại Plant &amp; Garden.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= e($redirect_to) ?>">

            <div class="form-group">
                <label for="username">Tên đăng nhập</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
        </form>

        <p class="auth-switch">Chưa có tài khoản? <a href="<?= BASE_URL ?>/auth/register.php">Đăng ký ngay</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
