<?php
require_once __DIR__ . '/includes/functions.php';
if (!empty($_SESSION['user_id'])) redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT id, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        redirect('dashboard.php');
    }
    $error = 'Email hoặc mật khẩu không chính xác.';
}
$pageTitle = 'Đăng nhập';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-card">
    <h1>Đăng nhập TaskFlow</h1>
    <p class="muted">Không gian làm việc nhóm của bạn.</p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Mật khẩu<input type="password" name="password" required></label>
        <button class="btn btn-primary full-width">Đăng nhập</button>
    </form>
    <p class="auth-bottom">Chưa có tài khoản? <a href="register.php">Đăng ký miễn phí</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
