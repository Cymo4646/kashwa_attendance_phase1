<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'headteacher', 'class_teacher']);
require_once __DIR__ . '/../config/database.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT class_id, class_name, description FROM classes WHERE class_id = ?');
$stmt->execute([$id]);
$class = $stmt->fetch();
if (!$class) { http_response_code(404); exit('Class not found.'); }
if (($_SESSION['role'] ?? '') === 'class_teacher') {
    $access = $pdo->prepare('SELECT COUNT(*) FROM teacher_classes tc JOIN teachers t ON t.teacher_id = tc.teacher_id WHERE t.user_id = ? AND tc.class_id = ?');
    $access->execute([(int)$_SESSION['user_id'], $id]);
    if ((int)$access->fetchColumn() < 1) { http_response_code(403); exit('Access denied. You are not assigned to this class.'); }
}
$studentsStmt = $pdo->prepare("SELECT admission_number, first_name, last_name, gender, status FROM students WHERE class_id = ? ORDER BY last_name, first_name");
$studentsStmt->execute([$id]);
$students = $studentsStmt->fetchAll();
$teachersStmt = $pdo->prepare("SELECT u.full_name, t.staff_number, t.phone FROM teacher_classes tc JOIN teachers t ON t.teacher_id = tc.teacher_id JOIN users u ON u.user_id = t.user_id WHERE tc.class_id = ? ORDER BY u.full_name");
$teachersStmt->execute([$id]);
$teachers = $teachersStmt->fetchAll();
$page_title = 'View Class';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-shell"><aside class="sidebar"><div class="sidebar-brand">KASHWA<small>Attendance System</small></div><a href="dashboard.php">Dashboard</a><a href="manage_students.php">Students</a><a href="manage_teachers.php">Teachers</a><a href="assign_teacher.php">Teacher assignments</a><a class="active" href="manage_classes.php">Classes</a><a href="../logout.php">Logout</a></aside>
<main class="main-content"><div class="topbar"><div><h1 class="h3"><?= e($class['class_name']) ?></h1><p class="text-muted mb-0"><?= e($class['description']) ?></p></div><a class="btn btn-outline-secondary" href="manage_classes.php">Back to Classes</a></div>
<div class="content-panel mb-4"><h2 class="h5">Class Teachers</h2><div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Staff number</th><th>Phone</th></tr></thead><tbody><?php foreach ($teachers as $teacher): ?><tr><td><?= e($teacher['full_name']) ?></td><td><?= e($teacher['staff_number']) ?></td><td><?= e($teacher['phone']) ?></td></tr><?php endforeach; ?><?php if (!$teachers): ?><tr><td colspan="3" class="text-muted text-center">No teacher has been assigned to this class.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="content-panel"><h2 class="h5">Students (<?= count($students) ?>)</h2><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Admission number</th><th>Student name</th><th>Gender</th><th>Status</th></tr></thead><tbody><?php foreach ($students as $student): ?><tr><td><?= e($student['admission_number']) ?></td><td><?= e($student['first_name'] . ' ' . $student['last_name']) ?></td><td><?= e($student['gender']) ?></td><td><?= e($student['status']) ?></td></tr><?php endforeach; ?><?php if (!$students): ?><tr><td colspan="4" class="text-muted text-center">No students are registered in this class.</td></tr><?php endif; ?></tbody></table></div></div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
