<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    header('Location: manage_classes.php?error=' . urlencode('Invalid form session. Please try again.'));
    exit;
}
$id = (int)($_POST['class_id'] ?? 0);
if ($id < 1) { header('Location: manage_classes.php?error=' . urlencode('Invalid class selected.')); exit; }
try {
    $check = $pdo->prepare('SELECT
        (SELECT COUNT(*) FROM students WHERE class_id = ?) AS students_count,
        (SELECT COUNT(*) FROM teacher_classes WHERE class_id = ?) AS teachers_count,
        (SELECT COUNT(*) FROM attendance WHERE class_id = ?) AS attendance_count');
    $check->execute([$id, $id, $id]);
    $counts = $check->fetch();
    if (!$counts) { throw new RuntimeException('Unable to check class records.'); }
    if ((int)$counts['students_count'] > 0 || (int)$counts['teachers_count'] > 0 || (int)$counts['attendance_count'] > 0) {
        header('Location: manage_classes.php?error=' . urlencode('This class has linked student, teacher or attendance records. It cannot be deleted.'));
        exit;
    }
    $delete = $pdo->prepare('DELETE FROM classes WHERE class_id = ?');
    $delete->execute([$id]);
    header('Location: manage_classes.php?deleted=1');
    exit;
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    header('Location: manage_classes.php?error=' . urlencode('The class could not be deleted.'));
    exit;
}
