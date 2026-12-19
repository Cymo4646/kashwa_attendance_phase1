<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(['admin', 'headteacher', 'class_teacher']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$role = $_SESSION['role'] ?? '';
$userId = (int)($_SESSION['user_id'] ?? 0);
$message = '';
$error = '';

function teacherCanAccessClass(PDO $pdo, int $userId, int $classId): bool {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM teacher_classes tc
         INNER JOIN teachers t ON t.teacher_id = tc.teacher_id
         WHERE t.user_id = :user_id AND tc.class_id = :class_id"
    );
    $stmt->execute([':user_id' => $userId, ':class_id' => $classId]);
    return (int)$stmt->fetchColumn() > 0;
}

$classes = [];
if ($role === 'class_teacher') {
    $stmt = $pdo->prepare(
        "SELECT DISTINCT c.class_id, c.class_name
         FROM classes c
         INNER JOIN teacher_classes tc ON tc.class_id = c.class_id
         INNER JOIN teachers t ON t.teacher_id = tc.teacher_id
         WHERE t.user_id = :user_id
         ORDER BY c.class_name"
    );
    $stmt->execute([':user_id' => $userId]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $classes = $pdo->query(
        "SELECT class_id, class_name FROM classes ORDER BY class_name"
    )->fetchAll(PDO::FETCH_ASSOC);
}

$selectedClass = (int)($_POST['class_id'] ?? $_GET['class_id'] ?? 0);
$attendanceDate = $_POST['attendance_date'] ?? $_GET['attendance_date'] ?? date('Y-m-d');

if ($selectedClass && $role === 'class_teacher' &&
    !teacherCanAccessClass($pdo, $userId, $selectedClass)) {
    $error = 'You are not assigned to the selected class.';
    $selectedClass = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    if (!$selectedClass) {
        $error = 'Please select a class.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
        $error = 'Please provide a valid attendance date.';
    } elseif (!isset($_POST['status']) || !is_array($_POST['status'])) {
        $error = 'No student attendance entries were submitted.';
    } else {
        try {
            $pdo->beginTransaction();

            $studentCheck = $pdo->prepare(
                "SELECT student_id FROM students
                 WHERE student_id = :student_id AND class_id = :class_id"
            );
            $save = $pdo->prepare(
                "INSERT INTO attendance_records
                    (student_id, class_id, attendance_date, status, marked_by, remarks)
                 VALUES
                    (:student_id, :class_id, :attendance_date, :status, :marked_by, :remarks)
                 ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    marked_by = VALUES(marked_by),
                    remarks = VALUES(remarks),
                    updated_at = CURRENT_TIMESTAMP"
            );

            foreach ($_POST['status'] as $studentId => $status) {
                $studentId = (int)$studentId;
                if (!in_array($status, ['Present', 'Absent', 'Late', 'Excused'], true)) {
                    continue;
                }

                $studentCheck->execute([
                    ':student_id' => $studentId,
                    ':class_id' => $selectedClass
                ]);

                if (!$studentCheck->fetchColumn()) {
                    continue;
                }

                $remarks = trim($_POST['remarks'][$studentId] ?? '');
                $save->execute([
                    ':student_id' => $studentId,
                    ':class_id' => $selectedClass,
                    ':attendance_date' => $attendanceDate,
                    ':status' => $status,
                    ':marked_by' => $userId ?: null,
                    ':remarks' => $remarks !== '' ? $remarks : null
                ]);
            }

            $pdo->commit();
            $message = 'Attendance saved successfully.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Attendance could not be saved. Check that the Phase 4 database table has been created and that your database connection is working.';
        }
    }
}

$students = [];
if ($selectedClass) {
    $stmt = $pdo->prepare(
        "SELECT s.student_id, s.admission_number, s.first_name, s.last_name,
                ar.status AS saved_status, ar.remarks AS saved_remarks
         FROM students s
         LEFT JOIN attendance_records ar
           ON ar.student_id = s.student_id
          AND ar.class_id = s.class_id
          AND ar.attendance_date = :attendance_date
         WHERE s.class_id = :class_id
           AND (s.status = 'Active' OR s.status IS NULL)
         ORDER BY s.first_name, s.last_name"
    );
    $stmt->execute([
        ':attendance_date' => $attendanceDate,
        ':class_id' => $selectedClass
    ]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Take Attendance - KASHWA</title>
<style>
body{font-family:Arial,sans-serif;margin:24px;background:#f5f7f4;color:#243024}
main{max-width:1100px;margin:auto;background:#fff;padding:24px;border-radius:10px}
h1{color:#355b2b}.toolbar{display:flex;gap:12px;flex-wrap:wrap;align-items:end;margin:18px 0}
label{display:block;font-weight:bold;margin-bottom:6px}select,input,button{padding:9px;border:1px solid #bbb;border-radius:5px}
button{background:#426b35;color:#fff;border:0;cursor:pointer}.notice{padding:10px;margin:12px 0;background:#e5f4e2}.error{padding:10px;margin:12px 0;background:#fde8e7;color:#8b1e18}
table{width:100%;border-collapse:collapse;margin-top:16px}th,td{padding:10px;border-bottom:1px solid #ddd;text-align:left}th{background:#edf2e9}
td select{min-width:115px}.actions{margin-top:18px}
@media(max-width:650px){main{padding:12px;margin:0}table{font-size:13px}td,th{padding:6px}}
</style>
</head>
<body><main>
<h1>Record Daily Attendance</h1>
<p>Select a class and date, then record each student's attendance.</p>
<?php if ($message): ?><div class="notice"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>

<form method="get" class="toolbar">
<div><label for="class_id">Class</label>
<select name="class_id" id="class_id" required>
<option value="">Select class</option>
<?php foreach ($classes as $class): ?>
<option value="<?= (int)$class['class_id'] ?>" <?= $selectedClass === (int)$class['class_id'] ? 'selected' : '' ?>>
<?= h($class['class_name']) ?>
</option>
<?php endforeach; ?>
</select></div>
<div><label for="attendance_date">Attendance date</label>
<input type="date" id="attendance_date" name="attendance_date" value="<?= h($attendanceDate) ?>" required></div>
<button type="submit">Load Students</button>
</form>

<?php if ($selectedClass): ?>
<form method="post">
<input type="hidden" name="class_id" value="<?= $selectedClass ?>">
<input type="hidden" name="attendance_date" value="<?= h($attendanceDate) ?>">
<?php if (!$students): ?>
<p>No active students were found in this class.</p>
<?php else: ?>
<table>
<thead><tr><th>No.</th><th>Admission No.</th><th>Student Name</th><th>Attendance Status</th><th>Remarks</th></tr></thead>
<tbody>
<?php foreach ($students as $i => $student):
$current = $student['saved_status'] ?: 'Present'; ?>
<tr>
<td><?= $i + 1 ?></td>
<td><?= h($student['admission_number']) ?></td>
<td><?= h($student['first_name'] . ' ' . $student['last_name']) ?></td>
<td><select name="status[<?= (int)$student['student_id'] ?>]" required>
<?php foreach (['Present','Absent','Late','Excused'] as $status): ?>
<option value="<?= $status ?>" <?= $current === $status ? 'selected' : '' ?>><?= $status ?></option>
<?php endforeach; ?>
</select></td>
<td><input type="text" name="remarks[<?= (int)$student['student_id'] ?>]" value="<?= h($student['saved_remarks'] ?? '') ?>" maxlength="255" placeholder="Optional"></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<div class="actions"><button type="submit" name="save_attendance" value="1">Save Attendance</button></div>
<?php endif; ?>
</form>
<?php endif; ?>
<p><a href="attendance_records.php">View attendance records</a> | <a href="attendance_report.php">Attendance report</a></p>
</main></body></html>
