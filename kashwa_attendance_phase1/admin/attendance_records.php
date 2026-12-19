<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'headteacher', 'class_teacher']);
if (session_status() === PHP_SESSION_NONE) session_start();

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$role = $_SESSION['role'] ?? '';
$userId = (int)($_SESSION['user_id'] ?? 0);

$sql = "SELECT ar.attendance_date, ar.status, ar.remarks,
               s.admission_number, s.first_name, s.last_name,
               c.class_name
        FROM attendance_records ar
        INNER JOIN students s ON s.student_id = ar.student_id
        INNER JOIN classes c ON c.class_id = ar.class_id";
$params = [];
if ($role === 'class_teacher') {
    $sql .= " INNER JOIN teacher_classes tc ON tc.class_id = ar.class_id
              INNER JOIN teachers t ON t.teacher_id = tc.teacher_id";
}
$sql .= " WHERE 1=1";
if ($role === 'class_teacher') {
    $sql .= " AND t.user_id = :user_id";
    $params[':user_id'] = $userId;
}
if (!empty($_GET['class_id'])) {
    $sql .= " AND ar.class_id = :class_id";
    $params[':class_id'] = (int)$_GET['class_id'];
}
if (!empty($_GET['attendance_date'])) {
    $sql .= " AND ar.attendance_date = :attendance_date";
    $params[':attendance_date'] = $_GET['attendance_date'];
}
$sql .= " ORDER BY ar.attendance_date DESC, c.class_name, s.first_name, s.last_name LIMIT 1000";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
$classes = $pdo->query("SELECT class_id, class_name FROM classes ORDER BY class_name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Attendance Records - KASHWA</title>
<style>
body{font-family:Arial,sans-serif;background:#f5f7f4;margin:24px;color:#243024}main{max-width:1100px;margin:auto;background:#fff;padding:24px;border-radius:10px}h1{color:#355b2b}
form{display:flex;gap:12px;flex-wrap:wrap;align-items:end;margin:18px 0}label{display:block;font-weight:bold;margin-bottom:6px}input,select,button{padding:9px;border:1px solid #bbb;border-radius:5px}button{background:#426b35;color:white;border:0}
table{width:100%;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid #ddd;text-align:left}th{background:#edf2e9}
</style></head><body><main>
<h1>Attendance Records</h1>
<form method="get">
<div><label>Class</label><select name="class_id"><option value="">All available classes</option>
<?php foreach($classes as $c): ?><option value="<?= (int)$c['class_id'] ?>" <?= (($_GET['class_id'] ?? '') == $c['class_id'])?'selected':'' ?>><?= h($c['class_name']) ?></option><?php endforeach; ?>
</select></div>
<div><label>Date</label><input type="date" name="attendance_date" value="<?= h($_GET['attendance_date'] ?? '') ?>"></div>
<button type="submit">Filter Records</button></form>
<table><thead><tr><th>Date</th><th>Class</th><th>Admission No.</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
<?php foreach($records as $r): ?><tr>
<td><?= h($r['attendance_date']) ?></td><td><?= h($r['class_name']) ?></td>
<td><?= h($r['admission_number']) ?></td><td><?= h($r['first_name'].' '.$r['last_name']) ?></td>
<td><?= h($r['status']) ?></td><td><?= h($r['remarks']) ?></td></tr><?php endforeach; ?>
<?php if(!$records): ?><tr><td colspan="6">No attendance records found for the selected filters.</td></tr><?php endif; ?>
</tbody></table>
<p><a href="take_attendance.php">Record attendance</a> | <a href="attendance_report.php">View summary report</a></p>
</main></body></html>
