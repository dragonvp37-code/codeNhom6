<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT a.* FROM attachments a INNER JOIN tasks t ON t.id = a.task_id INNER JOIN projects p ON p.id = t.project_id INNER JOIN workspace_members wm ON wm.workspace_id = p.workspace_id WHERE a.id = ? AND wm.user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$file = $stmt->fetch();
if (!$file) { http_response_code(404); exit('Không tìm thấy tệp.'); }
$path = __DIR__ . '/uploads/' . $file['stored_name'];
if (!is_file($path)) { http_response_code(404); exit('Tệp không còn tồn tại.'); }
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . rawurlencode($file['original_name']) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
