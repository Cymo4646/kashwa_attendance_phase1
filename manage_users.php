<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

if (session_status() === PHP_SESSION_NONE) session_start();
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$q = trim($_GET['q'] ?? '');
$sql = "SELECT user_id, full_name, username, email, role, is_active
        FROM users";
$params = [];
if ($q !== '') {
    $sql .= " WHERE full_name LIKE :q1 OR username LIKE :q2 OR email LIKE :q3";
    $like = '%' . $q . '%';
    $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
}
$sql .= " ORDER BY full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>User Management - KASHWA</title>
<style>
body{font-family:Arial,sans-serif;background:#f5f7f4;margin:24px;color:#243024}
main{max-width:1100px;margin:auto;background:#fff;padding:24px;border-radius:10px}
h1{color:#355b2b}.toolbar{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0}
input,button{padding:9px;border:1px solid #bbb;border-radius:5px}button,.btn{background:#426b35;color:#fff;border:0;padding:9px 12px;border-radius:5px;text-decoration:none;cursor:pointer}
table{width:100%;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid #ddd;text-align:left}th{background:#edf2e9}
.active{color:#26732b;font-weight:bold}.inactive{color:#a12626;font-weight:bold}
.inline{display:inline} .action{margin-right:6px}
</style></head><body><main>
<h1>User Management</h1>
<p>Manage administrator, headteacher and class teacher accounts.</p>
<div class="toolbar">
<a class="btn" href="add_user.php">Add New User</a>
<form method="get"><input name="q" value="<?= h($q) ?>" placeholder="Search name, username or email">
<button type="submit">Search</button> <a href="manage_users.php">Clear</a></form>
</div>
<table><thead><tr><th>Full name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($users as $u): ?>
<tr>
<td><?= h($u['full_name']) ?></td><td><?= h($u['username']) ?></td>
<td><?= h($u['email']) ?></td><td><?= h(ucwords(str_replace('_',' ',$u['role']))) ?></td>
<td class="<?= $u['is_active'] ? 'active' : 'inactive' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></td>
<td>
<a class="action" href="edit_user.php?id=<?= (int)$u['user_id'] ?>">Edit</a>
<a class="action" href="reset_user_password.php?id=<?= (int)$u['user_id'] ?>">Reset password</a>
<?php if ((int)$u['user_id'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
<form class="inline" method="post" action="toggle_user.php" onsubmit="return confirm('Change this user account status?');">
<input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token'] ?? '') ?>">
<input type="hidden" name="action" value="<?= $u['is_active'] ? 'deactivate' : 'activate' ?>">
<button type="submit"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
</form>
<?php else: ?><span>Current account</span><?php endif; ?>
</td></tr>
<?php endforeach; ?>
<?php if (!$users): ?><tr><td colspan="6">No users found.</td></tr><?php endif; ?>
</tbody></table>
</main></body></html>
