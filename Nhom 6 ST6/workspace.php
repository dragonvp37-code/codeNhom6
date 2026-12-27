<?php
require_once __DIR__ . '/includes/functions.php';
$workspaceId = (int)($_GET['id'] ?? 0);
$workspace = require_workspace_access($workspaceId);
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create_project') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($name === '') set_flash('danger', 'Tên dự án không được để trống.');
        else {
            $stmt = db()->prepare('INSERT INTO projects (workspace_id, name, description, created_by) VALUES (?, ?, ?, ?)');
            $stmt->execute([$workspaceId, $name, $description, $user['id']]);
            set_flash('success', 'Đã tạo dự án.');
        }
    } elseif ($action === 'add_member') {
        if ($workspace['owner_id'] != $user['id']) {
            set_flash('danger', 'Chỉ chủ workspace mới có quyền thêm thành viên.');
        } else {
            $email = strtolower(trim($_POST['email'] ?? ''));
            $find = db()->prepare('SELECT id FROM users WHERE email = ?');
            $find->execute([$email]);
            $memberUser = $find->fetch();
            if (!$memberUser) set_flash('danger', 'Không tìm thấy tài khoản. Thành viên cần đăng ký trước.');
            else {
                $exists = db()->prepare('SELECT id FROM workspace_members WHERE workspace_id = ? AND user_id = ?');
                $exists->execute([$workspaceId, $memberUser['id']]);
                if ($exists->fetch()) set_flash('warning', 'Người này đã ở trong workspace.');
                else {
                    $add = db()->prepare("INSERT INTO workspace_members (workspace_id, user_id, role) VALUES (?, ?, 'member')");
                    $add->execute([$workspaceId, $memberUser['id']]);
                    add_notification((int)$memberUser['id'], null, 'Bạn đã được thêm vào workspace: ' . $workspace['name']);
                    set_flash('success', 'Đã thêm thành viên vào workspace.');
                }
            }
        }
    }
    redirect('workspace.php?id=' . $workspaceId);
}
$projectsStmt = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS task_count FROM projects p WHERE p.workspace_id = ? ORDER BY p.created_at DESC");
$projectsStmt->execute([$workspaceId]);
$projects = $projectsStmt->fetchAll();
$membersStmt = db()->prepare('SELECT u.id, u.full_name, u.email, wm.role FROM workspace_members wm INNER JOIN users u ON u.id = wm.user_id WHERE wm.workspace_id = ? ORDER BY wm.role, u.full_name');
$membersStmt->execute([$workspaceId]);
$members = $membersStmt->fetchAll();
$pageTitle = $workspace['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="breadcrumbs"><a href="dashboard.php">Tổng quan</a> / <?= e($workspace['name']) ?></div>
<div class="page-heading"><div><p class="eyebrow">WORKSPACE</p><h1><?= e($workspace['name']) ?></h1><p class="muted"><?= e($workspace['description']) ?></p></div><span class="pill"><?= count($members) ?> thành viên</span></div>
<div class="two-column">
    <section class="panel">
        <div class="section-heading"><h2>Dự án</h2><span class="pill"><?= count($projects) ?> dự án</span></div>
        <?php if (!$projects): ?><div class="empty-state">Chưa có dự án. Tạo dự án đầu tiên ở biểu mẫu bên cạnh.</div><?php endif; ?>
        <div class="project-list">
        <?php foreach ($projects as $project): $progress = project_progress((int)$project['id']); ?>
            <a class="project-row" href="project.php?id=<?= (int)$project['id'] ?>">
                <div><h3><?= e($project['name']) ?></h3><p class="muted small"><?= e($project['description'] ?: 'Chưa có mô tả') ?></p><div class="progress-track"><span style="width:<?= $progress['percent'] ?>%"></span></div><small class="muted"><?= $progress['percent'] ?>% hoàn thành · <?= (int)$project['task_count'] ?> công việc</small></div><span class="arrow">→</span>
            </a>
        <?php endforeach; ?>
        </div>
    </section>
    <aside class="stack">
        <section class="panel"><h2>Tạo dự án</h2><form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="create_project">
            <label>Tên dự án<input name="name" required maxlength="150" placeholder="Ví dụ: Xây dựng website bán hàng"></label>
            <label>Mô tả<textarea name="description" rows="3"></textarea></label>
            <button class="btn btn-primary">+ Tạo dự án</button>
        </form></section>
        <section class="panel"><h2>Thành viên</h2><div class="member-list">
            <?php foreach ($members as $member): ?><div class="member-row"><span class="avatar"><?= e(mb_strtoupper(mb_substr($member['full_name'], 0, 1))) ?></span><div><strong><?= e($member['full_name']) ?></strong><small><?= e($member['email']) ?> · <?= e($member['role']) ?></small></div></div><?php endforeach; ?>
        </div>
        <?php if ((int)$workspace['owner_id'] === (int)$user['id']): ?><form method="post" class="add-member-form">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_member"><label>Thêm thành viên bằng email<input type="email" name="email" required placeholder="thanhvien@email.com"></label><button class="btn btn-outline">Thêm thành viên</button>
        </form><?php endif; ?></section>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
