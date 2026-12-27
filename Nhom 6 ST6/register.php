<?php
require_once __DIR__ . '/includes/functions.php';
if (!empty($_SESSION['user_id'])) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Vui lòng nhập đủ thông tin, email hợp lệ và mật khẩu từ 6 ký tự.';
    } else {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'Email này đã được sử dụng.';
        } else {
            $stmt = db()->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
            set_flash('success', 'Tạo tài khoản thành công. Chào mừng bạn đến với TaskFlow!');
            redirect('dashboard.php');
        }
    }
}
$pageTitle = 'Đăng ký';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-card">
    <h1>Tạo tài khoản</h1>
    <p class="muted">Bắt đầu quản lý công việc và dự án của bạn.</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Họ và tên<input name="full_name" required maxlength="120" value="<?= e($_POST['full_name'] ?? '') ?>"></label>
        <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Mật khẩu<input type="password" name="password" required minlength="6"></label>
        <button class="btn btn-primary full-width">Đăng ký</button>
    </form>
    <p class="auth-bottom">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
