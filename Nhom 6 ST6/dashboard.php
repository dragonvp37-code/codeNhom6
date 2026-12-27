<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($name === '') {
        set_flash('danger', 'Tên không gian làm việc không được để trống.');
    } else {
        db()->beginTransaction();
        $stmt = db()->prepare('INSERT INTO workspaces (name, description, owner_id) VALUES (?, ?, ?)');
        $stmt->execute([$name, $description, $user['id']]);
        $workspaceId = (int)db()->lastInsertId();
        $member = db()->prepare("INSERT INTO workspace_members (workspace_id, user_id, role) VALUES (?, ?, 'owner')");
        $member->execute([$workspaceId, $user['id']]);
        db()->commit();
        set_flash('success', 'Đã tạo không gian làm việc mới.');
    }
    redirect('dashboard.php');
}
$stmt = db()->prepare('SELECT w.*, wm.role, (SELECT COUNT(*) FROM projects p WHERE p.workspace_id = w.id) AS project_count FROM workspaces w INNER JOIN workspace_members wm ON wm.workspace_id = w.id WHERE wm.user_id = ? ORDER BY w.created_at DESC');
$stmt->execute([$user['id']]);
$workspaces = $stmt->fetchAll();
$pageTitle = 'Tổng quan';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">WORKSPACE</p><h1>Xin chào, <?= e($user['full_name']) ?>!</h1><p class="muted">Quản lý nhóm, dự án và công việc tại một nơi.</p></div></div>
<div class="two-column">
    <section class="panel">
        <div class="section-heading"><h2>Không gian làm việc của bạn</h2><span class="pill"><?= count($workspaces) ?> workspace</span></div>
        <?php if (!$workspaces): ?><div class="empty-state">Bạn chưa có workspace. Hãy tạo workspace đầu tiên.</div><?php endif; ?>
        <div class="workspace-grid">
            <?php foreach ($workspaces as $workspace): ?>
                <a class="workspace-card" href="workspace.php?id=<?= (int)$workspace['id'] ?>">
                    <span class="workspace-icon">▦</span><h3><?= e($workspace['name']) ?></h3>
                    <p><?= e($workspace['description'] ?: 'Chưa có mô tả') ?></p>
                    <span class="muted small"><?= (int)$workspace['project_count'] ?> dự án · <?= e($workspace['role']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <aside class="panel">
        <h2>Tạo workspace mới</h2>
        <form method="post">
            <?= csrf_field() ?>
            <label>Tên workspace<input name="name" maxlength="120" required placeholder="Ví dụ: Nhóm phát triển phần mềm"></label>
            <label>Mô tả<textarea name="description" rows="4" placeholder="Mục tiêu hoặc thông tin nhóm..."></textarea></label>
            <button class="btn btn-primary">+ Tạo workspace</button>
        </form>
        <div class="tip"><strong>Mẹo:</strong> Mời thành viên bằng email ở trang workspace. Tài khoản thành viên cần được đăng ký trước.</div>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
