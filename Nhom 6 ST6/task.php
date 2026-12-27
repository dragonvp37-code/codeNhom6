<?php
require_once __DIR__ . '/includes/functions.php';
$taskId = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT t.*, p.name AS project_name, p.id AS project_id, p.workspace_id, w.name AS workspace_name FROM tasks t INNER JOIN projects p ON p.id = t.project_id INNER JOIN workspaces w ON w.id = p.workspace_id INNER JOIN workspace_members wm ON wm.workspace_id = w.id WHERE t.id = ? AND wm.user_id = ?');
$stmt->execute([$taskId, $_SESSION['user_id'] ?? 0]);
$task = $stmt->fetch();
if (!$task) { http_response_code(404); exit('Không tìm thấy công việc hoặc bạn không có quyền truy cập.'); }
$user = current_user();
$membersStmt = db()->prepare('SELECT u.id, u.full_name FROM users u INNER JOIN workspace_members wm ON wm.user_id = u.id WHERE wm.workspace_id = ? ORDER BY u.full_name');
$membersStmt->execute([$task['workspace_id']]);
$members = $membersStmt->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update_task') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $assigneeId = (int)($_POST['assignee_id'] ?? 0);
        $deadline = $_POST['deadline'] ?: null;
        $priority = $_POST['priority'] ?? 'medium';
        $status = $_POST['status'] ?? 'todo';
        $valid = ['low', 'medium', 'high', 'urgent'];
        $validStatus = ['todo', 'in_progress', 'review', 'completed'];
        $memberCheck = db()->prepare('SELECT id FROM workspace_members WHERE workspace_id = ? AND user_id = ?');
        $memberCheck->execute([$task['workspace_id'], $assigneeId]);
        if ($title === '' || ($assigneeId && !$memberCheck->fetch())) set_flash('danger', 'Thông tin công việc không hợp lệ.');
        else {
            if (!in_array($priority, $valid, true)) $priority = 'medium';
            if (!in_array($status, $validStatus, true)) $status = 'todo';
            db()->prepare('UPDATE tasks SET title=?, description=?, assignee_id=?, deadline=?, priority=?, status=?, updated_at=NOW() WHERE id=?')->execute([$title, $description, $assigneeId ?: null, $deadline, $priority, $status, $taskId]);
            if ($assigneeId && $assigneeId !== (int)$task['assignee_id']) add_notification($assigneeId, $taskId, 'Bạn được giao công việc: ' . $title);
            set_flash('success', 'Đã cập nhật công việc.');
        }
    } elseif ($action === 'add_comment') {
        $content = trim($_POST['content'] ?? '');
        if ($content !== '') {
            db()->prepare('INSERT INTO comments (task_id, user_id, content) VALUES (?, ?, ?)')->execute([$taskId, $user['id'], $content]);
            $notify = db()->prepare('SELECT DISTINCT user_id FROM workspace_members WHERE workspace_id = ? AND user_id <> ?');
            $notify->execute([$task['workspace_id'], $user['id']]);
            foreach ($notify->fetchAll(PDO::FETCH_COLUMN) as $memberId) add_notification((int)$memberId, $taskId, $user['full_name'] . ' đã bình luận trong công việc: ' . $task['title']);
            set_flash('success', 'Đã gửi bình luận.');
        }
    } elseif ($action === 'upload_file') {
        if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['attachment'];
            $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'txt', 'zip'];
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $allowed, true) || $file['size'] > 5 * 1024 * 1024) {
                set_flash('danger', 'File không đúng định dạng cho phép hoặc vượt quá 5MB.');
            } else {
                $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
                $target = __DIR__ . '/uploads/' . $storedName;
                if (move_uploaded_file($file['tmp_name'], $target)) {
                    db()->prepare('INSERT INTO attachments (task_id, user_id, original_name, stored_name, file_size) VALUES (?, ?, ?, ?, ?)')->execute([$taskId, $user['id'], basename($file['name']), $storedName, (int)$file['size']]);
                    set_flash('success', 'Đã tải tệp đính kèm lên.');
                } else set_flash('danger', 'Không thể lưu tệp. Kiểm tra quyền thư mục uploads.');
            }
        } else set_flash('danger', 'Vui lòng chọn tệp hợp lệ để tải lên.');
    }
    redirect('task.php?id=' . $taskId);
}
$taskStmt = db()->prepare('SELECT t.*, u.full_name AS assignee_name, p.name AS project_name, p.id AS project_id, p.workspace_id, w.name AS workspace_name FROM tasks t INNER JOIN projects p ON p.id = t.project_id INNER JOIN workspaces w ON w.id = p.workspace_id LEFT JOIN users u ON u.id = t.assignee_id WHERE t.id = ?');
$taskStmt->execute([$taskId]);
$task = $taskStmt->fetch();
$commentsStmt = db()->prepare('SELECT c.*, u.full_name FROM comments c INNER JOIN users u ON u.id = c.user_id WHERE c.task_id = ? ORDER BY c.created_at DESC');
$commentsStmt->execute([$taskId]);
$comments = $commentsStmt->fetchAll();
$filesStmt = db()->prepare('SELECT a.*, u.full_name FROM attachments a INNER JOIN users u ON u.id = a.user_id WHERE a.task_id = ? ORDER BY a.created_at DESC');
$filesStmt->execute([$taskId]);
$files = $filesStmt->fetchAll();
$pageTitle = $task['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="breadcrumbs"><a href="dashboard.php">Tổng quan</a> / <a href="workspace.php?id=<?= (int)$task['workspace_id'] ?>"><?= e($task['workspace_name']) ?></a> / <a href="project.php?id=<?= (int)$task['project_id'] ?>"><?= e($task['project_name']) ?></a> / Chi tiết công việc</div>
<div class="page-heading"><div><p class="eyebrow">CHI TIẾT CÔNG VIỆC</p><h1><?= e($task['title']) ?></h1><p class="muted">Cập nhật thông tin, trao đổi và đính kèm tài liệu.</p></div></div>
<div class="two-column task-detail-layout">
    <section class="panel"><h2>Thông tin công việc</h2><form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="update_task">
        <label>Tên công việc<input name="title" required maxlength="180" value="<?= e($task['title']) ?>"></label>
        <label>Mô tả<textarea name="description" rows="5"><?= e($task['description']) ?></textarea></label>
        <div class="form-grid">
            <label>Người phụ trách<select name="assignee_id"><option value="0">Chưa phân công</option><?php foreach ($members as $member): ?><option value="<?= (int)$member['id'] ?>" <?= (int)$member['id'] === (int)$task['assignee_id'] ? 'selected' : '' ?>><?= e($member['full_name']) ?></option><?php endforeach; ?></select></label>
            <label>Hạn chót<input type="date" name="deadline" value="<?= e($task['deadline']) ?>"></label>
            <label>Ưu tiên<select name="priority"><?php foreach (['low'=>'Thấp','medium'=>'Trung bình','high'=>'Cao','urgent'=>'Khẩn cấp'] as $key=>$value): ?><option value="<?= e($key) ?>" <?= $task['priority']===$key?'selected':'' ?>><?= e($value) ?></option><?php endforeach; ?></select></label>
            <label>Trạng thái<select name="status"><?php foreach (['todo'=>'Cần làm','in_progress'=>'Đang thực hiện','review'=>'Chờ kiểm tra','completed'=>'Hoàn thành'] as $key=>$value): ?><option value="<?= e($key) ?>" <?= $task['status']===$key?'selected':'' ?>><?= e($value) ?></option><?php endforeach; ?></select></label>
        </div><button class="btn btn-primary">Lưu thay đổi</button>
    </form>
    <hr><h2>Tệp đính kèm</h2><form method="post" enctype="multipart/form-data" class="upload-form">
        <?= csrf_field() ?><input type="hidden" name="action" value="upload_file"><input type="file" name="attachment" required><button class="btn btn-outline">Tải tệp lên</button><small class="muted">PDF, Word, Excel, ảnh, TXT hoặc ZIP · tối đa 5MB.</small>
    </form>
    <div class="file-list"><?php foreach ($files as $file): ?><div class="file-row"><span>📎</span><div><a href="download.php?id=<?= (int)$file['id'] ?>"><?= e($file['original_name']) ?></a><small><?= e($file['full_name']) ?> · <?= number_format($file['file_size']/1024, 1) ?> KB</small></div></div><?php endforeach; ?><?php if (!$files): ?><p class="muted small">Chưa có tệp đính kèm.</p><?php endif; ?></div>
    </section>
    <aside class="panel"><h2>Bình luận & trao đổi</h2><form method="post" class="comment-form">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_comment"><textarea name="content" rows="3" required placeholder="Viết bình luận hoặc cập nhật cho nhóm..."></textarea><button class="btn btn-primary">Gửi bình luận</button>
    </form>
    <div class="comment-list"><?php foreach ($comments as $comment): ?><article class="comment"><div class="comment-header"><strong><?= e($comment['full_name']) ?></strong><small><?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?></small></div><p><?= nl2br(e($comment['content'])) ?></p></article><?php endforeach; ?><?php if (!$comments): ?><div class="empty-state">Chưa có bình luận nào.</div><?php endif; ?></div>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
