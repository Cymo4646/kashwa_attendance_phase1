<?php
require_once __DIR__.'/../includes/auth.php'; require_role(['admin']); require_once __DIR__.'/../config/database.php';
$err='';$ok='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $name=trim($_POST['full_name']??'');$staff=trim($_POST['staff_number']??'');$user=trim($_POST['username']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');$pass=$_POST['password']??'';
 if(!$name||!$staff||!$user||strlen($pass)<10)$err='Name, staff number, username and a password of at least 10 characters are required.';
 elseif($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))$err='Enter a valid email address.';
 else try{$pdo->beginTransaction();$s=$pdo->prepare("INSERT INTO users(full_name,username,email,password_hash,role) VALUES(?,?,?,?,'class_teacher')");$s->execute([$name,$user,$email?:null,password_hash($pass,PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();$t=$pdo->prepare("INSERT INTO teachers(user_id,staff_number,phone) VALUES(?,?,?)");$t->execute([$uid,$staff,$phone?:null]);$pdo->commit();$ok='Teacher account created successfully.';}
 catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();$err=$e->getCode()==='23000'?'Username, email or staff number already exists.':'Could not create teacher.';error_log($e->getMessage());}
}
$page_title='Register Teacher';require_once __DIR__.'/../includes/header.php';
?>
<div class="app-shell"><aside class="sidebar"><div class="sidebar-brand">KASHWA<small>Attendance System</small></div><a href="dashboard.php">Dashboard</a><a href="manage_students.php">Students</a><a class="active" href="manage_teachers.php">Teachers</a><a href="assign_teacher.php">Teacher assignments</a><a href="../logout.php">Logout</a></aside>
<main class="main-content"><div class="topbar"><h1 class="h3">Register Teacher</h1><a class="btn btn-outline-secondary" href="manage_teachers.php">Back</a></div>
<?php if($err):?><div class="alert alert-danger"><?=e($err)?></div><?php endif;?><?php if($ok):?><div class="alert alert-success"><?=e($ok)?></div><?php endif;?>
<div class="content-panel"><form method="post" class="row g-3">
<div class="col-md-6"><label class="form-label">Full name *</label><input class="form-control" name="full_name" required></div><div class="col-md-6"><label class="form-label">Staff number *</label><input class="form-control" name="staff_number" required></div>
<div class="col-md-6"><label class="form-label">Username *</label><input class="form-control" name="username" required></div><div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email"></div>
<div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone"></div><div class="col-md-6"><label class="form-label">Temporary password * (minimum 10 characters)</label><input type="password" class="form-control" name="password" minlength="10" required></div>
<div class="col-12"><button class="btn btn-school">Create Teacher Account</button></div></form></div></main></div>
<?php require_once __DIR__.'/../includes/footer.php';?>
