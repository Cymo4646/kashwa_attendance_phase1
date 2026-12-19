<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$id = (int)($_GET['id'] ?? $_POST['user_id'] ?? 0);
$stmt = $pdo->prepare("SELECT user_id, full_name, username FROM users WHERE user_id = :id");
$stmt->execute([':id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) { http_response_code(404); exit('User account not found.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please reload the page.';
    } else {
        $password = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (strlen($password) < 10) {
            $error = 'The new password must contain at least 10 characters.';
        } elseif ($password !== $confirm) {
            $error = 'The passwords do not match.';
        } else {
            $update = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE user_id = :id");
            $update->execute([
                ':hash' => password_hash($password, PASSWORD_DEFAULT),
                ':id' => $id
            ]);
            header('Location: manage_users.php?password_reset=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset User Password - KASHWA</title><style>
body{font-family:Arial,sans-serif;background:#f5f7f4;margin:24px;color:#243024}main{max-width:600px;margin:auto;background:white;padding:24px;border-radius:10px}
h1{color:#355b2b}label{display:block;font-weight:bold;margin:14px 0 5px}input{width:100%;box-sizing:border-box;padding:10px;border:1px solid #bbb;border-radius:5px}
button{margin-top:18px;background:#426b35;color:white;border:0;padding:11px 16px;border-radius:5px;cursor:pointer}.error{background:#fde8e7;color:#8b1e18;padding:10px}
</style></head><body><main>
<h1>Reset Password</h1><p>Account: <strong><?= h($user['full_name']) ?></strong> (<?= h($user['username']) ?>)</p>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="user_id" value="<?= $id ?>">
<label>New password (minimum 10 characters)</label><input type="password" name="new_password" minlength="10" autocomplete="new-password" required>
<label>Confirm new password</label><input type="password" name="confirm_password" minlength="10" autocomplete="new-password" required>
<button type="submit">Reset Password</button>
</form><p><a href="manage_users.php">Back to user management</a></p>
</main></body></html>
