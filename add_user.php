<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please reload the page.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';
        $allowedRoles = ['admin', 'headteacher', 'class_teacher'];

        if ($fullName === '' || $username === '' || !in_array($role, $allowedRoles, true) ||
            strlen($password) < 10 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $error = 'Enter a full name, username, valid role and email (if supplied). Password must have at least 10 characters.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, username, email, password_hash, role, is_active)
                     VALUES (:full_name, :username, :email, :password_hash, :role, 1)"
                );
                $stmt->execute([
                    ':full_name' => $fullName,
                    ':username' => $username,
                    ':email' => $email !== '' ? $email : null,
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':role' => $role
                ]);
                header('Location: manage_users.php?created=1');
                exit;
            } catch (PDOException $e) {
                $error = 'Could not create the account. The username or email may already be in use; check your database constraints.';
            }
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Add User - KASHWA</title><style>
body{font-family:Arial,sans-serif;background:#f5f7f4;margin:24px;color:#243024}main{max-width:650px;margin:auto;background:white;padding:24px;border-radius:10px}
h1{color:#355b2b}label{display:block;font-weight:bold;margin:14px 0 5px}input,select{width:100%;box-sizing:border-box;padding:10px;border:1px solid #bbb;border-radius:5px}
button{margin-top:18px;background:#426b35;color:white;border:0;padding:11px 16px;border-radius:5px;cursor:pointer}.error{background:#fde8e7;color:#8b1e18;padding:10px}
</style></head><body><main>
<h1>Register New User</h1>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<label>Full name</label><input name="full_name" maxlength="150" required value="<?= h($_POST['full_name'] ?? '') ?>">
<label>Username</label><input name="username" maxlength="80" required value="<?= h($_POST['username'] ?? '') ?>">
<label>Email address (optional)</label><input type="email" name="email" maxlength="150" value="<?= h($_POST['email'] ?? '') ?>">
<label>System role</label><select name="role" required>
<option value="">Select role</option>
<option value="admin">Administrator</option>
<option value="headteacher">Headteacher</option>
<option value="class_teacher">Class Teacher</option>
</select>
<label>Temporary password (minimum 10 characters)</label><input type="password" name="password" minlength="10" autocomplete="new-password" required>
<button type="submit">Create User</button>
</form><p><a href="manage_users.php">Back to user management</a></p>
</main></body></html>
