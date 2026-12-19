<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$id = (int)($_GET['id'] ?? $_POST['user_id'] ?? 0);
$stmt = $pdo->prepare("SELECT user_id, full_name, username, email, role FROM users WHERE user_id = :id");
$stmt->execute([':id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) { http_response_code(404); exit('User account not found.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please reload the page.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? '';
        $allowedRoles = ['admin', 'headteacher', 'class_teacher'];

        if ($fullName === '' || $username === '' || !in_array($role, $allowedRoles, true) ||
            ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $error = 'Please provide valid account details.';
        } elseif ($id === (int)($_SESSION['user_id'] ?? 0) && $role !== 'admin') {
            $error = 'You cannot remove your own administrator role.';
        } else {
            try {
                $update = $pdo->prepare(
                    "UPDATE users SET full_name = :full_name, username = :username,
                     email = :email, role = :role WHERE user_id = :id"
                );
                $update->execute([
                    ':full_name' => $fullName, ':username' => $username,
                    ':email' => $email !== '' ? $email : null,
                    ':role' => $role, ':id' => $id
                ]);
                header('Location: manage_users.php?updated=1');
                exit;
            } catch (PDOException $e) {
                $error = 'Could not update account. The username or email may already be in use.';
            }
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit User - KASHWA</title><style>
body{font-family:Arial,sans-serif;background:#f5f7f4;margin:24px;color:#243024}main{max-width:650px;margin:auto;background:white;padding:24px;border-radius:10px}
h1{color:#355b2b}label{display:block;font-weight:bold;margin:14px 0 5px}input,select{width:100%;box-sizing:border-box;padding:10px;border:1px solid #bbb;border-radius:5px}
button{margin-top:18px;background:#426b35;color:white;border:0;padding:11px 16px;border-radius:5px;cursor:pointer}.error{background:#fde8e7;color:#8b1e18;padding:10px}
</style></head><body><main>
<h1>Edit User Account</h1><?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="user_id" value="<?= $id ?>">
<label>Full name</label><input name="full_name" maxlength="150" required value="<?= h($_POST['full_name'] ?? $user['full_name']) ?>">
<label>Username</label><input name="username" maxlength="80" required value="<?= h($_POST['username'] ?? $user['username']) ?>">
<label>Email address (optional)</label><input type="email" name="email" maxlength="150" value="<?= h($_POST['email'] ?? $user['email']) ?>">
<label>System role</label><select name="role" required>
<?php foreach (['admin'=>'Administrator','headteacher'=>'Headteacher','class_teacher'=>'Class Teacher'] as $value=>$label): ?>
<option value="<?= h($value) ?>" <?= (($_POST['role'] ?? $user['role']) === $value) ? 'selected' : '' ?>><?= h($label) ?></option>
<?php endforeach; ?>
</select><button type="submit">Save Changes</button>
</form><p><a href="manage_users.php">Back to user management</a></p>
</main></body></html>
