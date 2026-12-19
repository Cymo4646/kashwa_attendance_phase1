<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$error = '';
$class_name = '';
$description = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'The form session expired. Please try again.';
    } else {
        $class_name = strtoupper(trim($_POST['class_name'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        if ($class_name === '') {
            $error = 'Enter a class name.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO classes (class_name, description) VALUES (?, ?)');
                $stmt->execute([$class_name, $description !== '' ? $description : null]);
                header('Location: manage_classes.php?added=1');
                exit;
            } catch (PDOException $ex) {
                $error = 'The class could not be added. Check that the class name is not already in use.';
                error_log($ex->getMessage());
            }
        }
    }
}
$page_title = 'Add Class';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-shell"><aside class="sidebar"><div class="sidebar-brand">KASHWA<small>Attendance System</small></div><a href="dashboard.php">Dashboard</a><a href="manage_students.php">Students</a><a href="manage_teachers.php">Teachers</a><a href="assign_teacher.php">Teacher assignments</a><a class="active" href="manage_classes.php">Classes</a><a href="../logout.php">Logout</a></aside>
<main class="main-content"><div class="topbar"><h1 class="h3">Add Class</h1><a class="btn btn-outline-secondary" href="manage_classes.php">Back to Classes</a></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="content-panel"><form method="post" class="row g-3">
  <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
  <div class="col-md-6"><label class="form-label" for="class_name">Class name</label><input class="form-control" id="class_name" name="class_name" maxlength="20" required value="<?= e($class_name) ?>" placeholder="For example, S1"></div>
  <div class="col-md-8"><label class="form-label" for="description">Description (optional)</label><input class="form-control" id="description" name="description" maxlength="120" value="<?= e($description) ?>" placeholder="For example, Senior One"></div>
  <div class="col-12"><button class="btn btn-school" type="submit">Save Class</button></div>
</form></div></main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
