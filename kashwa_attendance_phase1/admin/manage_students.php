<?php
require_once __DIR__.'/../includes/auth.php'; require_role(['admin','headteacher']);
require_once __DIR__.'/../config/database.php';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['transfer_id'])){
 $id=(int)$_POST['transfer_id']; $u=$pdo->prepare("UPDATE students SET status='Transferred' WHERE student_id=?"); $u->execute([$id]); header('Location: manage_students.php?done=1'); exit;
}
$q=trim($_GET['q']??''); $sql="SELECT s.*,c.class_name FROM students s JOIN classes c ON c.class_id=s.class_id"; $p=[];
if($q!==''){$sql.=" WHERE s.admission_number LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR c.class_name LIKE ?";$v="%$q%";$p=[$v,$v,$v,$v];}
$sql.=" ORDER BY c.class_name,s.last_name LIMIT 500";$st=$pdo->prepare($sql);$st->execute($p);$rows=$st->fetchAll();
$page_title='Manage Students';require_once __DIR__.'/../includes/header.php';
?>
<div class="app-shell"><aside class="sidebar"><div class="sidebar-brand">KASHWA<small>Attendance System</small></div><a href="dashboard.php">Dashboard</a><a class="active" href="manage_students.php">Students</a><a href="manage_teachers.php">Teachers</a><a href="assign_teacher.php">Teacher assignments</a><a href="../logout.php">Logout</a></aside>
<main class="main-content"><div class="topbar"><h1 class="h3">Student Management</h1><a class="btn btn-school" href="add_student.php">+ Register Student</a></div>
<?php if(isset($_GET['done'])):?><div class="alert alert-success">Student status updated.</div><?php endif;?>
<form class="row g-2 mb-3"><div class="col-md-6"><input class="form-control" name="q" value="<?=e($q)?>" placeholder="Search admission number, name or class"></div><div class="col-auto"><button class="btn btn-outline-success">Search</button></div></form>
<div class="content-panel table-responsive"><table class="table table-hover"><thead><tr><th>Admission No.</th><th>Name</th><th>Gender</th><th>Class</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><?=e($r['admission_number'])?></td><td><?=e($r['first_name'].' '.$r['last_name'])?></td><td><?=e($r['gender'])?></td><td><?=e($r['class_name'])?></td><td><?=e($r['status'])?></td><td><?php if($r['status']==='Active'):?><form method="post" onsubmit="return confirm('Mark this student as transferred?')"><input type="hidden" name="transfer_id" value="<?=$r['student_id']?>"><button class="btn btn-sm btn-outline-danger">Mark transferred</button></form><?php endif;?></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="6" class="text-center text-muted">No students found.</td></tr><?php endif;?></tbody></table></div></main></div>
<?php require_once __DIR__.'/../includes/footer.php';?>
