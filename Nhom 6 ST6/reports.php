<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
$stmt = db()->prepare('SELECT p.*, w.name AS workspace_name FROM projects p INNER JOIN workspaces w ON w.id = p.workspace_id INNER JOIN workspace_members wm ON wm.workspace_id = w.id WHERE wm.user_id = ? ORDER BY p.created_at DESC');
$stmt->execute([$user['id']]);
$projects = $stmt->fetchAll();
$summaryStmt = db()->prepare("SELECT COUNT(*) AS total, SUM(t.status = 'completed') AS completed, SUM(t.status = 'in_progress') AS in_progress, SUM(t.status = 'todo') AS todo, SUM(t.status = 'review') AS review FROM tasks t INNER JOIN projects p ON p.id=t.project_id INNER JOIN workspace_members wm ON wm.workspace_id=p.workspace_id WHERE wm.user_id=?");
$summaryStmt->execute([$user['id']]);
$summary = $summaryStmt->fetch();
$pageTitle = 'Báo cáo tiến độ';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">REPORTS</p><h1>Báo cáo tiến độ</h1><p class="muted">Theo dõi tỷ lệ hoàn thành công việc trong các dự án bạn tham gia.</p></div></div>
<div class="stats-grid">
    <div class="stat-card"><span>Tổng công việc</span><strong><?= (int)$summary['total'] ?></strong></div>
    <div class="stat-card"><span>Hoàn thành</span><strong><?= (int)$summary['completed'] ?></strong></div>
    <div class="stat-card"><span>Đang thực hiện</span><strong><?= (int)$summary['in_progress'] ?></strong></div>
    <div class="stat-card"><span>Chưa bắt đầu</span><strong><?= (int)$summary['todo'] ?></strong></div>
</div>
<section class="panel"><h2>Tiến độ theo dự án</h2>
<?php foreach ($projects as $project): $progress = project_progress((int)$project['id']); ?>
    <div class="report-row"><div class="report-row-title"><div><strong><?= e($project['name']) ?></strong><small><?= e($project['workspace_name']) ?></small></div><strong><?= $progress['percent'] ?>%</strong></div><div class="progress-track"><span style="width:<?= $progress['percent'] ?>%"></span></div><small class="muted"><?= $progress['completed'] ?> / <?= $progress['total'] ?> công việc hoàn thành</small></div>
<?php endforeach; ?>
<?php if (!$projects): ?><div class="empty-state">Chưa có dự án để thống kê.</div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
