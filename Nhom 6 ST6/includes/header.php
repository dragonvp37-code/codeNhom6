<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$unreadCount = 0;
if ($user) {
    $countStmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $countStmt->execute([$user['id']]);
    $unreadCount = (int)$countStmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | TaskFlow</title>
    <link rel="stylesheet" href="assets/css/style.css?v=20261126">
    <link rel="stylesheet" href="assets/css/taskflow-enhancements.css?v=20261126">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= $user ? 'dashboard.php' : 'login.php' ?>">✓ TaskFlow</a>
    <?php if ($user): ?>
        <nav class="nav-links">
            <a href="dashboard.php">Tổng quan</a>
            <a href="reports.php">Báo cáo</a>
            <a href="notifications.php" class="notification-link">Thông báo <span id="notification-count" class="counter" <?= $unreadCount ? '' : 'hidden' ?>><?= $unreadCount ?></span></a>
            <span class="nav-user"><?= e($user['full_name']) ?></span>
            <a href="logout.php">Đăng xuất</a>
        </nav>
    <?php endif; ?>
</header>
<main class="container">
    <?php show_flash(); ?>
