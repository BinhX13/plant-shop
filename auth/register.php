<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$errors = [];
$old = ['username' => '', 'full_name' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['form'] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $username  = input_str('username');
        $password  = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';
        $confirm   = (isset($_POST['password_confirm']) && is_string($_POST['password_confirm'])) ? $_POST['password_confirm'] : '';
        $full_name = input_str('full_name');
        $phone     = input_str('phone');
        $address   = input_str('address');

        $old = ['username' => $username, 'full_name' => $full_name, 'phone' => $phone, 'address' => $address];

        if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $username)) {
            $errors['username'] = 'Tên đăng nhập gồm 4–30 ký tự: chữ không dấu, số hoặc dấu gạch dưới.';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Mật khẩu tối đa 72 ký tự.';
        }
        if ($confirm !== $password) {
            $errors['password_confirm'] = 'Mật khẩu nhập lại không khớp.';
        }
        $name_len = mb_strlen($full_name);
        if ($name_len < 2 || $name_len > 100) {
            $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }
        if (!is_valid_phone($phone)) {
            $errors['phone'] = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.';
        }
        $addr_len = mb_strlen($address);
        if ($addr_len < 5 || $addr_len > 255) {
            $errors['address'] = 'Địa chỉ phải từ 5 đến 255 ký tự.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors['username'] = 'Tên đăng nhập đã tồn tại, vui lòng chọn tên khác.';
            }
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, password, full_name, phone, address, role) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $full_name,
                    $phone,
                    $address,
                    'customer',
                ]);
                set_flash('success', 'Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.');
                redirect('auth/login.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errors['username'] = 'Tên đăng nhập đã tồn tại, vui lòng chọn tên khác.';
                } else {
                    $errors['form'] = 'Có lỗi xảy ra khi tạo tài khoản, vui lòng thử lại sau.';
                }
            }
        }
    }
}

$page_title = 'Đăng ký';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="auth-card">
        <h1>Đăng ký tài khoản</h1>
        <p class="text-muted">Tạo tài khoản để đặt hàng và theo dõi đơn hàng của bạn.</p>

        <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error" role="alert"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="username">Tên đăng nhập</label>
                <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" maxlength="30" autocomplete="username" required>
                <?= field_error($errors, 'username') ?>
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required>
                <?= field_error($errors, 'password') ?>
            </div>

            <div class="form-group">
                <label for="password_confirm">Nhập lại mật khẩu</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                <?= field_error($errors, 'password_confirm') ?>
            </div>

            <div class="form-group">
                <label for="full_name">Họ và tên</label>
                <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" maxlength="100" autocomplete="name" required>
                <?= field_error($errors, 'full_name') ?>
            </div>

            <div class="form-group">
                <label for="phone">Số điện thoại</label>
                <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="10" autocomplete="tel" required>
                <?= field_error($errors, 'phone') ?>
            </div>

            <div class="form-group">
                <label for="address">Địa chỉ</label>
                <input type="text" id="address" name="address" value="<?= e($old['address']) ?>" maxlength="255" autocomplete="street-address" required>
                <?= field_error($errors, 'address') ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Đăng ký</button>
        </form>

        <p class="auth-switch">Đã có tài khoản? <a href="<?= BASE_URL ?>/auth/login.php">Đăng nhập</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
