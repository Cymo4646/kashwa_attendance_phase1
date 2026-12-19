<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';

$role = $_SESSION['role'] ?? '';
$page_title = 'Dashboard | KASHWA Attendance System';

$total_students = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")->fetchColumn();
$total_teachers = (int)$pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$total_classes = (int)$pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();

$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT
    SUM(status = 'Present') AS present_count,
    SUM(status = 'Absent') AS absent_count,
    SUM(status = 'Late') AS late_count,
    SUM(status = 'Excused') AS excused_count
    FROM attendance WHERE attendance_date = ?");
$stmt->execute([$today]);
$today_stats = $stmt->fetch() ?: [];

require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">KASHWA <small>Attendance System</small></div>
        <a class="active" href="dashboard.php">Dashboard</a>
        <?php if (in_array($role, ['admin', 'headteacher'], true)): ?>
            <a href="add_student.php">Student Management</a>
            <a href="add_teacher.php">Teacher Management</a>
            <a href="add_class.php">Class Management</a>
            <a href="take_attendance.php">Attendance Reports</a>
        <?php endif; ?>
        <?php if ($role === 'class_teacher'): ?>
            <a href="#">Record Attendance</a>
            <a href="#">View Class Attendance</a>
        <?php endif; ?>
        <?php if ($role === 'admin'): ?>
            <a href="manage_users.php">User Management</a>
        <?php endif; ?>
        <a href="../logout.php">Logout</a>
    </aside>

    <main class="main-content">
        <div class="topbar">
            <div>
                <h1 class="h3 mb-1">Dashboard</h1>
                <p class="text-muted mb-0">School attendance overview</p>
            </div>
            <div class="text-end">
                <strong><?= e($_SESSION['full_name'] ?? 'User') ?></strong><br>
                <span class="small text-muted"><?= e(ucwords(str_replace('_', ' ', $role))) ?></span>
            </div>
        </div>

        <div class="alert alert-light border">
            Welcome to the KASHWA Senior Secondary School Online Attendance Management System.
            Today: <strong><?= date('d M Y') ?></strong>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3"><div class="stat-card"><span>Active Students</span><strong><?= $total_students ?></strong></div></div>
            <div class="col-sm-6 col-xl-3"><div class="stat-card"><span>Teachers</span><strong><?= $total_teachers ?></strong></div></div>
            <div class="col-sm-6 col-xl-3"><div class="stat-card"><span>Classes</span><strong><?= $total_classes ?></strong></div></div>
            <div class="col-sm-6 col-xl-3"><div class="stat-card"><span>Present Today</span><strong><?= (int)($today_stats['present_count'] ?? 0) ?></strong></div></div>
        </div>

        <section class="content-panel">
            <h2 class="h5 mb-3">Today's attendance summary</h2>
            <div class="row g-3">
                <div class="col-6 col-md-3"><div class="summary-item"><span>Present</span><strong><?= (int)($today_stats['present_count'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-3"><div class="summary-item"><span>Absent</span><strong><?= (int)($today_stats['absent_count'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-3"><div class="summary-item"><span>Late</span><strong><?= (int)($today_stats['late_count'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-3"><div class="summary-item"><span>Excused</span><strong><?= (int)($today_stats['excused_count'] ?? 0) ?></strong></div></div>
            </div>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
