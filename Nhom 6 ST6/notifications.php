<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
if (isset($_GET['read_all'])) {
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
    redirect('notifications.php');
}
$stmt = db()->prepare('SELECT n.*, t.title AS task_title, t.id AS task_id FROM notifications n LEFT JOIN tasks t ON t.id = n.task_id WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT 100');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();
$pageTitle = 'Thông báo';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">ACTIVITY</p><h1>Thông báo</h1><p class="muted">Cập nhật khi có người giao việc, thay đổi trạng thái hoặc bình luận.</p></div><a class="btn btn-outline" href="notifications.php?read_all=1">Đánh dấu đã đọc tất cả</a></div>
<section class="panel notification-list">
<?php foreach ($notifications as $notification): ?><div class="notification-item <?= $notification['is_read'] ? '' : 'unread' ?>"><span class="notification-dot"></span><div><p><?= e($notification['message']) ?></p><small class="muted"><?= date('d/m/Y H:i', strtotime($notification['created_at'])) ?></small><?php if ($notification['task_id']): ?> · <a href="task.php?id=<?= (int)$notification['task_id'] ?>">Mở công việc</a><?php endif; ?></div></div><?php endforeach; ?>
<?php if (!$notifications): ?><div class="empty-state">Bạn chưa có thông báo nào.</div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
