<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'headteacher', 'class_teacher']);
if (session_status() === PHP_SESSION_NONE) session_start();

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$role = $_SESSION['role'] ?? '';
$userId = (int)($_SESSION['user_id'] ?? 0);
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$sql = "SELECT c.class_id, c.class_name,
        COUNT(ar.attendance_id) AS total_records,
        SUM(ar.status = 'Present') AS present_count,
        SUM(ar.status = 'Absent') AS absent_count,
        SUM(ar.status = 'Late') AS late_count,
        SUM(ar.status = 'Excused') AS excused_count
        FROM classes c
        LEFT JOIN attendance_records ar
          ON ar.class_id = c.class_id
         AND ar.attendance_date BETWEEN :date_from AND :date_to";
$params = [':date_from' => $from, ':date_to' => $to];
if ($role === 'class_teacher') {
    $sql .= " INNER JOIN teacher_classes tc ON tc.class_id = c.class_id
              INNER JOIN teachers t ON t.teacher_id = tc.teacher_id";
}
$sql .= " WHERE 1=1";
if ($role === 'class_teacher') {
    $sql .= " AND t.user_id = :user_id";
    $params[':user_id'] = $userId;
}
$sql .= " GROUP BY c.class_id, c.class_name ORDER BY c.class_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Attendance Summary - KASHWA</title>
<style>
body{font-family:Arial,sans-serif;background:#f5f7f4;margin:24px;color:#243024}main{max-width:1000px;margin:auto;background:white;padding:24px;border-radius:10px}h1{color:#355b2b}
form{display:flex;gap:12px;flex-wrap:wrap;align-items:end;margin:18px 0}label{display:block;font-weight:bold;margin-bottom:6px}input,button{padding:9px;border:1px solid #bbb;border-radius:5px}button{background:#426b35;color:white;border:0}
table{width:100%;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid #ddd;text-align:center}th{background:#edf2e9}td:first-child,th:first-child{text-align:left}
</style></head><body><main>
<h1>Attendance Summary Report</h1>
<form method="get">
<div><label>From date</label><input type="date" name="from" value="<?= h($from) ?>" required></div>
<div><label>To date</label><input type="date" name="to" value="<?= h($to) ?>" required></div>
<button type="submit">Generate Report</button></form>
<table><thead><tr><th>Class</th><th>Recorded Entries</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr>
<td><?= h($r['class_name']) ?></td><td><?= (int)$r['total_records'] ?></td>
<td><?= (int)$r['present_count'] ?></td><td><?= (int)$r['absent_count'] ?></td>
<td><?= (int)$r['late_count'] ?></td><td><?= (int)$r['excused_count'] ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="6">No report data is available.</td></tr><?php endif; ?>
</tbody></table>
<p><a href="take_attendance.php">Record attendance</a> | <a href="attendance_records.php">View detailed records</a></p>
</main></body></html>
