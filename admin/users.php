<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/auth.php';
require_role(['super-admin']);
$me=current_user_id(); $errors=[]; $success='';
$roles=$pdo->query('SELECT role_id,role_name FROM roles ORDER BY role_name')->fetchAll(PDO::FETCH_ASSOC);
$roleIds=array_map('intval',array_column($roles,'role_id'));
function active_super_count(PDO $db): int {return (int)$db->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_name='super-admin' AND u.is_active=1")->fetchColumn();}
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!csrf_token_is_valid($_POST['csrf_token']??null)) $errors[]='Invalid CSRF token. Refresh and retry.';
 else {
  $action=(string)($_POST['action']??'');$id=(int)($_POST['user_id']??0);$email=trim((string)($_POST['email']??''));$role=(int)($_POST['role_id']??0);$password=(string)($_POST['password']??'');
  try {
   $pdo->beginTransaction();
   if ($action==='create') {
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255) throw new RuntimeException('Enter a valid email.');
    if (!in_array($role,$roleIds,true)) throw new RuntimeException('Choose a valid role.');
    if (strlen($password)<12) throw new RuntimeException('Password must be at least 12 characters.');
    $q=$pdo->prepare('INSERT INTO users (email,role_id,password_hash,is_active) VALUES (?,?,?,1)');$q->execute([$email,$role,password_hash($password,PASSWORD_DEFAULT)]);
    $id=(int)$pdo->lastInsertId();
   } else {
    $q=$pdo->prepare('SELECT u.user_id,u.role_id,u.is_active,r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=? FOR UPDATE');$q->execute([$id]);$target=$q->fetch(PDO::FETCH_ASSOC);
    if (!$target) throw new RuntimeException('User not found.');
    if ($action==='role') {
     if (!in_array($role,$roleIds,true)) throw new RuntimeException('Choose a valid role.');
     $newRole=array_values(array_filter($roles,fn($r)=>(int)$r['role_id']===$role))[0]['role_name'];
     if ($target['role_name']==='super-admin' && $newRole!=='super-admin' && (int)$target['is_active']===1 && active_super_count($pdo)<=1) throw new RuntimeException('Cannot demote the last active super-admin.');
     if ($id===$me && $newRole!=='super-admin') throw new RuntimeException('You cannot demote your own account.');
     $q=$pdo->prepare('UPDATE users SET role_id=? WHERE user_id=?');$q->execute([$role,$id]);
    } elseif ($action==='toggle') {
     $newActive=(int)$target['is_active']===1?0:1;
     if ($id===$me && !$newActive) throw new RuntimeException('You cannot deactivate your own account.');
     if ($target['role_name']==='super-admin' && !$newActive && active_super_count($pdo)<=1) throw new RuntimeException('Cannot deactivate the last active super-admin.');
     $q=$pdo->prepare('UPDATE users SET is_active=? WHERE user_id=?');$q->execute([$newActive,$id]);
    } elseif ($action==='reset') {
     if (strlen($password)<12) throw new RuntimeException('Password must be at least 12 characters.');
     $q=$pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?');$q->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
    } else throw new RuntimeException('Unknown action.');
   }
   $detail=json_encode(['target_user_id'=>$id,'action'=>$action],JSON_THROW_ON_ERROR);
   $q=$pdo->prepare('INSERT INTO audit_log (user_id,action,table_name,record_id,details) VALUES (?,?,?,?,?)');$q->execute([$me,'user_'.$action,'users',$id,$detail]);
   $pdo->commit();$success='Account change saved.';
  } catch (Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();$errors[]=($e instanceof PDOException?'Database operation failed (check for duplicate email).':$e->getMessage());}
 }
}
$users=$pdo->query('SELECT u.user_id,u.email,u.is_active,u.created_at,r.role_name,u.role_id FROM users u JOIN roles r ON r.role_id=u.role_id ORDER BY u.user_id DESC')->fetchAll(PDO::FETCH_ASSOC);
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/nav.php';
?>
<main class="container py-5"><h1>super-admin · User management</h1><p>Only super-admin accounts can access this page.</p>
<?php foreach($errors as $err):?><div class="alert alert-danger"><?=h($err)?></div><?php endforeach;?>
<?php if($success):?><div class="alert alert-success"><?=h($success)?></div><?php endif;?>
<section class="card p-4 mb-4"><h2 class="h4">Create account</h2><form method="post" class="row g-2 align-items-end"><?=csrf_field()?><input type="hidden" name="action" value="create"><div class="col-md-4"><label class="form-label">Email<input class="form-control" type="email" name="email" required maxlength="255"></label></div><div class="col-md-3"><label class="form-label">Role<select class="form-select" name="role_id" required><?php foreach($roles as $r):?><option value="<?= (int)$r['role_id']?>"><?=h($r['role_name'])?></option><?php endforeach;?></select></label></div><div class="col-md-3"><label class="form-label">Temporary password (12+ characters)<input class="form-control" type="password" name="password" required minlength="12" autocomplete="new-password"></label></div><div class="col-md-2"><button class="btn btn-primary">Create</button></div></form></section>
<h2 class="h4">Accounts</h2><div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>ID</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($users as $u):?><tr><td><?= (int)$u['user_id']?></td><td><?=h($u['email'])?></td><td><?=h($u['role_name'])?></td><td><?= $u['is_active']?'Active':'Inactive'?></td><td>
<form method="post" class="d-inline-flex gap-1 mb-2"><?=csrf_field()?><input type="hidden" name="action" value="role"><input type="hidden" name="user_id" value="<?= (int)$u['user_id']?>"><select name="role_id" class="form-select form-select-sm" aria-label="Role for <?=h($u['email'])?>"><?php foreach($roles as $r):?><option value="<?= (int)$r['role_id']?>" <?= (int)$u['role_id']===(int)$r['role_id']?'selected':''?>><?=h($r['role_name'])?></option><?php endforeach;?></select><button class="btn btn-sm btn-outline-primary">Update role</button></form>
<form method="post" class="d-inline"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int)$u['user_id']?>"><button class="btn btn-sm btn-outline-secondary"><?= $u['is_active']?'Deactivate':'Activate'?></button></form>
<form method="post" class="d-inline-flex gap-1 mt-1"><?=csrf_field()?><input type="hidden" name="action" value="reset"><input type="hidden" name="user_id" value="<?= (int)$u['user_id']?>"><input class="form-control form-control-sm" name="password" type="password" minlength="12" required autocomplete="new-password" placeholder="New password (12+)"><button class="btn btn-sm btn-outline-danger">Reset password</button></form>
</td></tr><?php endforeach;?></tbody></table></div></main>
<?php require __DIR__.'/../includes/footer.php'; ?>
