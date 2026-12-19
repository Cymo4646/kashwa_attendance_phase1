<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); exit('Method not allowed.');
}
if (empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    http_response_code(403); exit('Invalid form submission.');
}
$id = (int)($_POST['user_id'] ?? 0);
$action = $_POST['action'] ?? '';
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
if ($id <= 0 || $id === $currentUserId || !in_array($action, ['activate','deactivate'], true)) {
    http_response_code(400); exit('Invalid account action.');
}
$active = $action === 'activate' ? 1 : 0;

if ($active === 0) {
    $check = $pdo->prepare("SELECT role, is_active FROM users WHERE user_id = :id");
    $check->execute([':id' => $id]);
    $target = $check->fetch(PDO::FETCH_ASSOC);
    if (!$target) { http_response_code(404); exit('User not found.'); }

    if ($target['role'] === 'admin' && (int)$target['is_active'] === 1) {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
        if ($count <= 1) exit('The last active administrator account cannot be deactivated.');
    }
}
$stmt = $pdo->prepare("UPDATE users SET is_active = :active WHERE user_id = :id");
$stmt->execute([':active' => $active, ':id' => $id]);
header('Location: manage_users.php?status_changed=1');
exit;
