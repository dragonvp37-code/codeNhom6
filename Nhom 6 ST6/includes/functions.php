<?php
require_once __DIR__ . '/../config/config.php';

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
    }
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function check_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Phiên làm việc không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
}

function current_user(): ?array
{
    static $user = null;
    if (empty($_SESSION['user_id'])) return null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT id, full_name, email FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function require_workspace_access(int $workspaceId): array
{
    require_login();
    $stmt = db()->prepare('SELECT w.* FROM workspaces w INNER JOIN workspace_members wm ON wm.workspace_id = w.id WHERE w.id = ? AND wm.user_id = ?');
    $stmt->execute([$workspaceId, $_SESSION['user_id']]);
    $workspace = $stmt->fetch();
    if (!$workspace) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập không gian làm việc này.');
    }
    return $workspace;
}

function require_project_access(int $projectId): array
{
    require_login();
    $stmt = db()->prepare('SELECT p.*, w.name AS workspace_name, w.id AS workspace_id FROM projects p INNER JOIN workspaces w ON w.id = p.workspace_id INNER JOIN workspace_members wm ON wm.workspace_id = w.id WHERE p.id = ? AND wm.user_id = ?');
    $stmt->execute([$projectId, $_SESSION['user_id']]);
    $project = $stmt->fetch();
    if (!$project) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập dự án này.');
    }
    return $project;
}

function add_notification(int $userId, ?int $taskId, string $message): void
{
    if ($userId === (int)($_SESSION['user_id'] ?? 0)) return;
    $stmt = db()->prepare('INSERT INTO notifications (user_id, task_id, message) VALUES (?, ?, ?)');
    $stmt->execute([$userId, $taskId, $message]);
}

function project_progress(int $projectId): array
{
    $stmt = db()->prepare("SELECT COUNT(*) AS total, SUM(status = 'completed') AS completed FROM tasks WHERE project_id = ?");
    $stmt->execute([$projectId]);
    $row = $stmt->fetch();
    $total = (int)($row['total'] ?? 0);
    $completed = (int)($row['completed'] ?? 0);
    return ['total' => $total, 'completed' => $completed, 'percent' => $total > 0 ? (int)round($completed * 100 / $total) : 0];
}

function status_label(string $status): string
{
    return [
        'todo' => 'Cần làm',
        'in_progress' => 'Đang thực hiện',
        'review' => 'Chờ kiểm tra',
        'completed' => 'Hoàn thành',
    ][$status] ?? $status;
}

function priority_label(string $priority): string
{
    return ['low' => 'Thấp', 'medium' => 'Trung bình', 'high' => 'Cao', 'urgent' => 'Khẩn cấp'][$priority] ?? $priority;
}
