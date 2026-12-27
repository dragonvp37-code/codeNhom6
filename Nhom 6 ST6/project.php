<?php
require_once __DIR__ . '/includes/functions.php';
$projectId = (int)($_GET['id'] ?? 0);
$project = require_project_access($projectId);
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create_task') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $assigneeId = (int)($_POST['assignee_id'] ?? 0);
        $deadline = $_POST['deadline'] ?: null;
        $priority = $_POST['priority'] ?? 'medium';
        $validPriorities = ['low', 'medium', 'high', 'urgent'];
        $memberCheck = db()->prepare('SELECT u.id FROM users u INNER JOIN workspace_members wm ON wm.user_id = u.id WHERE wm.workspace_id = ? AND u.id = ?');
        $memberCheck->execute([$project['workspace_id'], $assigneeId]);
        if ($title === '') set_flash('danger', 'Tên công việc không được để trống.');
        elseif (!$memberCheck->fetch()) set_flash('danger', 'Người được giao phải là thành viên workspace.');
        else {
            if (!in_array($priority, $validPriorities, true)) $priority = 'medium';
            $stmt = db()->prepare('INSERT INTO tasks (project_id, title, description, assignee_id, created_by, deadline, priority) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$projectId, $title, $description, $assigneeId ?: null, $user['id'], $deadline, $priority]);
            $taskId = (int)db()->lastInsertId();
            if ($assigneeId) add_notification($assigneeId, $taskId, 'Bạn được giao công việc mới: ' . $title);
            set_flash('success', 'Đã tạo công việc mới.');
        }
    } elseif ($action === 'change_status') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $status = $_POST['status'] ?? 'todo';
        $validStatuses = ['todo', 'in_progress', 'review', 'completed'];
        if (in_array($status, $validStatuses, true)) {
            $taskStmt = db()->prepare('SELECT title, assignee_id FROM tasks WHERE id = ? AND project_id = ?');
            $taskStmt->execute([$taskId, $projectId]);
            $task = $taskStmt->fetch();
            if ($task) {
                db()->prepare('UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $taskId]);
                if ($task['assignee_id']) add_notification((int)$task['assignee_id'], $taskId, 'Trạng thái công việc "' . $task['title'] . '" đã đổi thành ' . status_label($status));
                set_flash('success', 'Đã cập nhật trạng thái công việc.');
            }
        }
    }
    redirect('project.php?id=' . $projectId);
}
$membersStmt = db()->prepare('SELECT u.id, u.full_name FROM users u INNER JOIN workspace_members wm ON wm.user_id = u.id WHERE wm.workspace_id = ? ORDER BY u.full_name');
$membersStmt->execute([$project['workspace_id']]);
$members = $membersStmt->fetchAll();
$tasksStmt = db()->prepare('SELECT t.*, a.full_name AS assignee_name FROM tasks t LEFT JOIN users a ON a.id = t.assignee_id WHERE t.project_id = ? ORDER BY FIELD(t.priority, \'urgent\', \'high\', \'medium\', \'low\'), t.deadline IS NULL, t.deadline ASC, t.created_at DESC');
$tasksStmt->execute([$projectId]);
$tasks = $tasksStmt->fetchAll();
$progress = project_progress($projectId);
$statuses = ['todo', 'in_progress', 'review', 'completed'];
$pageTitle = $project['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="breadcrumbs"><a href="dashboard.php">Tổng quan</a> / <a href="workspace.php?id=<?= (int)$project['workspace_id'] ?>"><?= e($project['workspace_name']) ?></a> / <?= e($project['name']) ?></div>
<div class="page-heading"><div><p class="eyebrow">DỰ ÁN</p><h1><?= e($project['name']) ?></h1><p class="muted"><?= e($project['description']) ?></p></div><div class="progress-summary"><strong><?= $progress['percent'] ?>%</strong><span>hoàn thành</span></div></div>
<section class="panel progress-panel"><div class="progress-track large"><span style="width:<?= $progress['percent'] ?>%"></span></div><div class="muted small"><?= $progress['completed'] ?>/<?= $progress['total'] ?> công việc đã hoàn thành</div></section>
<section class="panel task-create-panel"><h2>Thêm công việc</h2><form method="post" class="task-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="create_task">
    <label class="task-title-field">Tên công việc<input name="title" required maxlength="180" placeholder="Nhập tên công việc..."></label>
    <label>Người phụ trách<select name="assignee_id"><option value="0">Chưa phân công</option><?php foreach ($members as $member): ?><option value="<?= (int)$member['id'] ?>" <?= (int)$member['id'] === (int)$user['id'] ? 'selected' : '' ?>><?= e($member['full_name']) ?></option><?php endforeach; ?></select></label>
    <label>Hạn chót<input type="date" name="deadline"></label>
    <label>Ưu tiên<select name="priority"><option value="low">Thấp</option><option value="medium" selected>Trung bình</option><option value="high">Cao</option><option value="urgent">Khẩn cấp</option></select></label>
    <label class="task-description-field">Mô tả<textarea name="description" rows="2"></textarea></label>
    <button class="btn btn-primary">+ Tạo công việc</button>
</form></section>
<div class="view-toolbar"><h2>Công việc <span class="pill"><?= count($tasks) ?></span></h2><div class="view-switch"><button type="button" class="btn btn-small btn-primary" data-view="board">Kanban</button><button type="button" class="btn btn-small btn-outline" data-view="list">Danh sách</button></div></div>
<section id="board-view" class="kanban-board">
<?php foreach ($statuses as $status): $columnTasks = array_filter($tasks, fn($task) => $task['status'] === $status); ?>
    <div class="kanban-column"><div class="kanban-heading"><h3><?= e(status_label($status)) ?></h3><span class="pill"><?= count($columnTasks) ?></span></div>
        <?php foreach ($columnTasks as $task): ?>
            <article class="task-card"><div class="task-card-top"><span class="priority priority-<?= e($task['priority']) ?>"><?= e(priority_label($task['priority'])) ?></span><span class="muted small">#<?= (int)$task['id'] ?></span></div><a class="task-title" href="task.php?id=<?= (int)$task['id'] ?>"><?= e($task['title']) ?></a><p class="muted small task-desc"><?= e(mb_strimwidth($task['description'] ?? '', 0, 100, '...')) ?></p><div class="task-meta"><span>👤 <?= e($task['assignee_name'] ?: 'Chưa giao') ?></span><span>📅 <?= e($task['deadline'] ?: 'Chưa có hạn') ?></span></div>
                <form method="post" class="status-form"><?= csrf_field() ?><input type="hidden" name="action" value="change_status"><input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>"><select name="status" aria-label="Đổi trạng thái" onchange="this.form.submit()"><?php foreach ($statuses as $option): ?><option value="<?= e($option) ?>" <?= $option === $status ? 'selected' : '' ?>><?= e(status_label($option)) ?></option><?php endforeach; ?></select></form>
            </article>
        <?php endforeach; ?>
        <?php if (!$columnTasks): ?><div class="column-empty">Chưa có công việc</div><?php endif; ?>
    </div>
<?php endforeach; ?>
</section>
<section id="list-view" class="panel table-wrap" hidden><table><thead><tr><th>Công việc</th><th>Phụ trách</th><th>Hạn chót</th><th>Ưu tiên</th><th>Trạng thái</th></tr></thead><tbody>
<?php foreach ($tasks as $task): ?><tr><td><a href="task.php?id=<?= (int)$task['id'] ?>"><?= e($task['title']) ?></a></td><td><?= e($task['assignee_name'] ?: 'Chưa giao') ?></td><td><?= e($task['deadline'] ?: '—') ?></td><td><span class="priority priority-<?= e($task['priority']) ?>"><?= e(priority_label($task['priority'])) ?></span></td><td><?= e(status_label($task['status'])) ?></td></tr><?php endforeach; ?>
<?php if (!$tasks): ?><tr><td colspan="5" class="muted">Chưa có công việc.</td></tr><?php endif; ?>
</tbody></table></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
