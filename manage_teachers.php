<?php
require_once __DIR__.'/../includes/auth.php';require_role(['admin','headteacher']);require_once __DIR__.'/../config/database.php';
$q=trim($_GET['q']??'');$sql="SELECT t.staff_number,t.phone,u.full_name,u.username,u.email,u.is_active FROM teachers t JOIN users u ON u.user_id=t.user_id";$p=[];
if($q!==''){$sql.=" WHERE t.staff_number LIKE ? OR u.full_name LIKE ? OR u.username LIKE ?";$v="%$q%";$p=[$v,$v,$v];}
$sql.=" ORDER BY u.full_name";$st=$pdo->prepare($sql);$st->execute($p);$rows=$st->fetchAll();
$page_title='Manage Teachers';require_once __DIR__.'/../includes/header.php';
?>
<div class="app-shell"><aside class="sidebar"><div class="sidebar-brand">KASHWA<small>Attendance System</small></div><a href="dashboard.php">Dashboard</a><a href="manage_students.php">Students</a><a class="active" href="manage_teachers.php">Teachers</a><a href="assign_teacher.php">Teacher assignments</a><a href="../logout.php">Logout</a></aside>
<main class="main-content"><div class="topbar"><h1 class="h3">Teacher Management</h1><?php if(($_SESSION['role']??'')==='admin'):?><a class="btn btn-school" href="add_teacher.php">+ Register Teacher</a><?php endif;?></div>
<form class="row g-2 mb-3"><div class="col-md-6"><input class="form-control" name="q" value="<?=e($q)?>" placeholder="Search teacher or staff number"></div><div class="col-auto"><button class="btn btn-outline-success">Search</button></div></form>
<div class="content-panel table-responsive"><table class="table"><thead><tr><th>Staff No.</th><th>Teacher</th><th>Username</th><th>Email</th><th>Phone</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['staff_number'])?></td><td><?=e($r['full_name'])?></td><td><?=e($r['username'])?></td><td><?=e($r['email'])?></td><td><?=e($r['phone'])?></td><td><?=((int)$r['is_active']===1)?'Active':'Inactive'?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="6" class="text-center text-muted">No teachers registered.</td></tr><?php endif;?></tbody></table></div></main></div>
<?php require_once __DIR__.'/../includes/footer.php';?>
