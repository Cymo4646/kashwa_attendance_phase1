<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'headteacher']);
require_once __DIR__ . '/../config/database.php';

$rows = $pdo->query("SELECT c.class_id, c.class_name, c.description,
    (SELECT COUNT(*) FROM students s WHERE s.class_id = c.class_id AND s.status = 'Active') AS active_students,
    (SELECT COUNT(*) FROM teacher_classes tc WHERE tc.class_id = c.class_id) AS assigned_teachers
    FROM classes c ORDER BY c.class_name")->fetchAll();
$page_title = 'Class Management';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">
  <aside class="sidebar">
    <div class="sidebar-brand">KASHWA<small>Attendance System</small></div>
    <a href="dashboard.php">Dashboard</a>
    <a href="manage_students.php">Students</a>
    <a href="manage_teachers.php">Teachers</a>
    <a href="assign_teacher.php">Teacher assignments</a>
    <a class="active" href="manage_classes.php">Classes</a>
    <a href="../logout.php">Logout</a>
  </aside>
  <main class="main-content">
    <div class="topbar">
      <h1 class="h3">Class Management</h1>
      <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <a class="btn btn-school" href="add_class.php">+ Add Class</a>
      <?php endif; ?>
    </div>
    <?php if (isset($_GET['added'])): ?><div class="alert alert-success">Class added successfully.</div><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><div class="alert alert-success">Class details updated successfully.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Class deleted successfully.</div><?php endif; ?>
    <?php if (isset($_GET['error'])): ?><div class="alert alert-danger"><?= e($_GET['error']) ?></div><?php endif; ?>
    <div class="content-panel table-responsive">
      <table class="table table-hover align-middle">
        <thead><tr><th>Class</th><th>Description</th><th>Active students</th><th>Teacher assignments</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><strong><?= e($row['class_name']) ?></strong></td>
            <td><?= e($row['description']) ?></td>
            <td><?= (int)$row['active_students'] ?></td>
            <td><?= (int)$row['assigned_teachers'] ?></td>
            <td class="text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="view_class.php?id=<?= (int)$row['class_id'] ?>">View</a>
              <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a class="btn btn-sm btn-outline-success" href="edit_class.php?id=<?= (int)$row['class_id'] ?>">Edit</a>
                <form method="post" action="delete_class.php" class="d-inline" onsubmit="return confirm('Delete this class? This is allowed only when it has no linked records.');">
                  <input type="hidden" name="class_id" value="<?= (int)$row['class_id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted">No classes have been registered.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
