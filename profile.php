<?php
declare(strict_types=1);
require __DIR__.'/includes/db.php'; require __DIR__.'/includes/auth.php';
require_role(['Student','Parent','Administrator','Super-admin','Data Science Student']);
$me=current_user_id(); $errors=[]; $success='';
$accountRole=strtolower((string)(auth_user()['role_name']??''));
$hasFamily=in_array($accountRole,['student','parent'],true);
if($hasFamily){
 require_once __DIR__.'/includes/family.php';
 $uid=$me;$role=$accountRole;
 ob_start();require __DIR__.'/includes/family_profile_section.php';
 $familySection=ob_get_clean();
}

$q=$pdo->prepare('SELECT email FROM users WHERE user_id=?');$q->execute([$me]);$email=(string)$q->fetchColumn();
if($_SERVER['REQUEST_METHOD']==='POST' && !in_array((string)($_POST['action']??''), ['family_save','family_delete'], true)){
 if(!csrf_token_is_valid($_POST['csrf_token']??null)) $errors[]='Session expired. Refresh and try again.';
 else {
  $action=(string)($_POST['action']??'');
  try {
   if($action==='email'){
    $new=trim((string)($_POST['email']??''));
    if(!filter_var($new,FILTER_VALIDATE_EMAIL)||strlen($new)>255)throw new RuntimeException('Enter a valid email address.');
    $password=(string)($_POST['current_password']??'');
    $q=$pdo->prepare('SELECT password_hash FROM users WHERE user_id=?');$q->execute([$me]);
    if(!password_verify($password,(string)$q->fetchColumn()))throw new RuntimeException('Current password is incorrect.');
    $q=$pdo->prepare('UPDATE users SET email=? WHERE user_id=?');$q->execute([$new,$me]);$email=$new;
    $success='Email updated.';
   }elseif($action==='password'){
    $current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');
    if(strlen($new)<12)throw new RuntimeException('New password must be at least 12 characters.');
    if($new!==(string)($_POST['confirm_password']??''))throw new RuntimeException('New passwords do not match.');
    $q=$pdo->prepare('SELECT password_hash FROM users WHERE user_id=?');$q->execute([$me]);
    if(!password_verify($current,(string)$q->fetchColumn()))throw new RuntimeException('Current password is incorrect.');
    $q=$pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?');$q->execute([password_hash($new,PASSWORD_DEFAULT),$me]);
    session_regenerate_id(true);$success='Password changed successfully.';
   }else throw new RuntimeException('Unknown request.');
   $q=$pdo->prepare('INSERT INTO audit_log (user_id,action,table_name,record_id,details) VALUES (?,?,?,?,?)');
   $q->execute([$me,$action==='email'?'profile_email_changed':'profile_password_changed','users',$me,'Self-service account update']);
  }catch(PDOException $e){$errors[]='Could not save changes. The email address may already be registered.';}
   catch(RuntimeException $e){$errors[]=$e->getMessage();}
 }
}
require __DIR__.'/includes/header.php';require __DIR__.'/includes/nav.php';
?>
<main class="container py-5" style="max-width:860px"><h1>My profile</h1><p class="text-muted">Manage your Next Scholar account and student information.</p>
<?php foreach($errors as $error):?><div class="alert alert-danger"><?=h($error)?></div><?php endforeach;?>
<?php if($success):?><div class="alert alert-success"><?=h($success)?></div><?php endif;?>
<div class="row g-4"><section class="col-md-6"><div class="card p-4 h-100"><h2 class="h5">Update email</h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="email"><label class="form-label w-100">Email<input type="email" class="form-control" name="email" maxlength="255" required value="<?=h($email)?>"></label><label class="form-label w-100">Current password<input type="password" class="form-control" name="current_password" required autocomplete="current-password"></label><button class="btn btn-primary">Save email</button></form></div></section>
<section class="col-md-6"><div class="card p-4 h-100"><h2 class="h5">Change password</h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="password"><label class="form-label w-100">Current password<input type="password" class="form-control" name="current_password" required autocomplete="current-password"></label><label class="form-label w-100">New password (12+ characters)<input type="password" class="form-control" name="new_password" minlength="12" required autocomplete="new-password"></label><label class="form-label w-100">Confirm new password<input type="password" class="form-control" name="confirm_password" minlength="12" required autocomplete="new-password"></label><button class="btn btn-primary">Change password</button></form></div></section></div><?php if($hasFamily)echo $familySection; ?></main>
<?php require __DIR__.'/includes/footer.php'; ?>
