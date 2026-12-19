<?php
require_once __DIR__.'/../includes/auth.php'; require_role(['admin','headteacher']);
require_once __DIR__.'/../config/database.php';
$classes=$pdo->query("SELECT class_id,class_name FROM classes ORDER BY class_name")->fetchAll();
$msg=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $a=trim($_POST['admission_number']??''); $f=trim($_POST['first_name']??''); $l=trim($_POST['last_name']??'');
 $g=$_POST['gender']??''; $c=(int)($_POST['class_id']??0); $dob=$_POST['date_of_birth']?:null;
 $gn=trim($_POST['guardian_name']??''); $gp=trim($_POST['guardian_phone']??'');
 if(!$a||!$f||!$l||!$c||!in_array($g,['Male','Female','Other'],true)) $err='Complete all required fields correctly.';
 else try{
  $s=$pdo->prepare("INSERT INTO students(admission_number,first_name,last_name,gender,date_of_birth,class_id,guardian_name,guardian_phone) VALUES(?,?,?,?,?,?,?,?)");
  $s->execute([$a,$f,$l,$g,$dob,$c,$gn?:null,$gp?:null]); $msg='Student registered successfully.';
 }catch(PDOException $e){$err=$e->getCode()==='23000'?'Admission number already exists.':'Unable to save student. Check the database and try again.'; error_log($e->getMessage());}
}
$page_title='Register Student'; require_once __DIR__.'/../includes/header.php';
?>
<div class="app-shell"><aside class="sidebar"><div class="sidebar-brand">KASHWA<small>Attendance System</small></div><a href="dashboard.php">Dashboard</a><a class="active" href="manage_students.php">Students</a><a href="manage_teachers.php">Teachers</a><a href="assign_teacher.php">Teacher assignments</a><a href="../logout.php">Logout</a></aside>
<main class="main-content"><div class="topbar"><h1 class="h3">Register Student</h1><a class="btn btn-outline-secondary" href="manage_students.php">Back</a></div>
<?php if($err):?><div class="alert alert-danger"><?=e($err)?></div><?php endif;?><?php if($msg):?><div class="alert alert-success"><?=e($msg)?></div><?php endif;?>
<div class="content-panel"><form method="post" class="row g-3">
<div class="col-md-6"><label class="form-label">Admission number *</label><input class="form-control" name="admission_number" required></div>
<div class="col-md-6"><label class="form-label">Class *</label><select class="form-select" name="class_id" required><option value="">Choose class</option><?php foreach($classes as $c):?><option value="<?=$c['class_id']?>"><?=e($c['class_name'])?></option><?php endforeach;?></select></div>
<div class="col-md-6"><label class="form-label">First name *</label><input class="form-control" name="first_name" required></div>
<div class="col-md-6"><label class="form-label">Last name *</label><input class="form-control" name="last_name" required></div>
<div class="col-md-6"><label class="form-label">Gender *</label><select class="form-select" name="gender" required><option value="">Choose</option><option>Male</option><option>Female</option><option>Other</option></select></div>
<div class="col-md-6"><label class="form-label">Date of birth</label><input type="date" class="form-control" name="date_of_birth"></div>
<div class="col-md-6"><label class="form-label">Parent/guardian name</label><input class="form-control" name="guardian_name"></div>
<div class="col-md-6"><label class="form-label">Parent/guardian phone</label><input class="form-control" name="guardian_phone"></div>
<div class="col-12"><button class="btn btn-school">Save Student</button></div></form></div></main></div>
<?php require_once __DIR__.'/../includes/footer.php';?>
