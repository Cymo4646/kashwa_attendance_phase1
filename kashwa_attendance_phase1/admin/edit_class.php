<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$id = (int)($_GET['id'] ?? $_POST['class_id'] ?? 0);
$stmt = $pdo->prepare('SELECT class_id, class_name, description FROM classes WHERE class_id = ?');
$stmt->execute([$id]);
$class = $stmt->fetch();
if (!$class) { http_response_code(404); exit('Class not found.'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'The form session expired. Please try again.';
    } else {
        $name = strtoupper(trim($_POST['class_name'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        if ($name === '') { $error = 'Enter a class name.'; }
        else {
            try {
                $update = $pdo->prepare('UPDATE classes SET class_name = ?, description = ? WHERE class_id = ?');
                $update->execute([$name, $description !== '' ? $description : null, $id]);
                header('Location: manage_classes.php?updated=1');
                exit;
            } catch (PDOException $ex) {
                $error = 'The class could not be updated. The class name may already exist.';
                error_log($ex->getMessage());
            }
        }
        $class['class_name'] = $name;
        $class['description'] = $description;
    }
}
$page_title = 'Edit Class';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-shell"><aside class="sidebar"><div class="sidebar-brand">KASHWA<small>Attendance System</small></div><a href="dashboard.php">Dashboard</a><a href="manage_students.php">Students</a><a href="manage_teachers.php">Teachers</a><a href="assign_teacher.php">Teacher assignments</a><a class="active" href="manage_classes.php">Classes</a><a href="../logout.php">Logout</a></aside>
<main class="main-content"><div class="topbar"><h1 class="h3">Edit Class</h1><a class="btn btn-outline-secondary" href="manage_classes.php">Back to Classes</a></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="content-panel"><form method="post" class="row g-3">
  <input type="hidden" name="class_id" value="<?= (int)$class['class_id'] ?>"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
  <div class="col-md-6"><label class="form-label" for="class_name">Class name</label><input class="form-control" id="class_name" name="class_name" maxlength="20" required value="<?= e($class['class_name']) ?>"></div>
  <div class="col-md-8"><label class="form-label" for="description">Description</label><input class="form-control" id="description" name="description" maxlength="120" value="<?= e($class['description']) ?>"></div>
  <div class="col-12"><button class="btn btn-school" type="submit">Update Class</button></div>
</form></div></main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
