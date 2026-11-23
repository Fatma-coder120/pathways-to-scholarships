<?php
$familyErrors=[];$familyMessage='';
[$grades,$states,$fields]=family_choices($pdo);
if($_SERVER['REQUEST_METHOD']==='POST' && in_array((string)($_POST['action']??''),['family_save','family_delete'],true)){
 if(!csrf_token_is_valid($_POST['csrf_token']??null))$familyErrors[]='Invalid security token.';
 else try {
  $action=(string)($_POST['action']??'family_save');$id=(int)($_POST['profile_id']??0);
  if($id && !family_profile($pdo,$uid,$id)){http_response_code(403);exit('Access denied.');}
  if($action==='family_delete'){
   if(!$id)throw new RuntimeException('Profile not found.');
   $pdo->beginTransaction();$pdo->prepare('DELETE FROM saved_scholarships WHERE profile_id=?')->execute([$id]);$pdo->prepare('DELETE FROM profile_interests WHERE profile_id=?')->execute([$id]);$pdo->prepare('DELETE FROM student_profiles WHERE profile_id=? AND user_id=?')->execute([$id,$uid]);$pdo->commit();$familyMessage='Profile deleted.';
  }else{
   $name=trim((string)($_POST['display_name']??''));$grade=(int)($_POST['grade_id']??0);$state=(int)($_POST['state_id']??0);$interests=array_values(array_unique(array_map('intval',(array)($_POST['interests']??[]))));
   if(!$name||mb_strlen($name)>120)throw new RuntimeException('Enter a name (up to 120 characters).');
   if(!in_array($grade,array_map(fn($x)=>(int)$x['grade_id'],$grades),true)||!in_array($state,array_map(fn($x)=>(int)$x['state_id'],$states),true))throw new RuntimeException('Select a valid grade and state.');
   $valid=array_map(fn($x)=>(int)$x['field_id'],$fields);foreach($interests as $interest)if(!in_array($interest,$valid,true))throw new RuntimeException('Invalid interest.');
   if($role==='student'&&!$id&&family_profiles($pdo,$uid))throw new RuntimeException('Student accounts may have only one profile.');
   $pdo->beginTransaction();
   if($id){$pdo->prepare('UPDATE student_profiles SET display_name=?,grade_id=?,state_id=? WHERE profile_id=? AND user_id=?')->execute([$name,$grade,$state,$id,$uid]);}
   else {$pdo->prepare('INSERT INTO student_profiles(user_id,grade_id,state_id,display_name) VALUES (?,?,?,?)')->execute([$uid,$grade,$state,$name]);$id=(int)$pdo->lastInsertId();}
   $pdo->prepare('DELETE FROM profile_interests WHERE profile_id=?')->execute([$id]);$q=$pdo->prepare('INSERT INTO profile_interests(profile_id,field_id) VALUES (?,?)');foreach($interests as $interest)$q->execute([$id,$interest]);$pdo->commit();$familyMessage='Profile saved.';
  }
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$familyErrors[]=$e instanceof RuntimeException?$e->getMessage():'Unable to save profile.';}
}
$profiles=family_profiles($pdo,$uid);$edit=(int)($_GET['edit']??0);if($edit&&!family_profile($pdo,$uid,$edit)){http_response_code(403);exit('Access denied.');}
$selected=null;foreach($profiles as $item)if((int)$item['profile_id']===$edit)$selected=$item;
$interestIds=[];if($selected){$q=$pdo->prepare('SELECT field_id FROM profile_interests WHERE profile_id=?');$q->execute([$edit]);$interestIds=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));}
?>
<section class="mt-4" id="student-information"><h2 class="h4"><?= $role==='parent'?'Children’s Profiles':'Student Information' ?></h2><p class="text-muted"><?= $role==='parent'?'Manage each child’s grade, state and interests.':'Keep your grade, state and interests up to date for better matches.' ?></p><?php foreach($familyErrors as $e): ?><div class="alert alert-danger"><?=h($e)?></div><?php endforeach; ?><?php if($familyMessage): ?><div class="alert alert-success"><?=h($familyMessage)?></div><?php endif; ?>
<div class="row g-4"><section class="col-lg-5"><div class="card p-4"><h2 class="h5"><?= $selected?'Edit profile':'Add profile' ?></h2>
<?php if($role==='parent'||!$profiles||$selected): ?>
<form method="post"><?=csrf_field()?><input type="hidden" name="profile_id" value="<?= (int)($selected['profile_id']??0) ?>"><input type="hidden" name="action" value="family_save">
<label class="form-label w-100">Student name<input class="form-control" name="display_name" maxlength="120" required value="<?=h($selected['display_name']??'')?>"></label>
<label class="form-label w-100">Grade<select class="form-select" name="grade_id" required><option value="">Choose grade</option><?php foreach($grades as $g):?><option value="<?=$g['grade_id']?>" <?=($selected['grade_id']??0)==$g['grade_id']?'selected':''?>><?=h($g['grade_number'])?></option><?php endforeach;?></select></label>
<label class="form-label w-100">State<select class="form-select" name="state_id" required><option value="">Choose state</option><?php foreach($states as $s):?><option value="<?=$s['state_id']?>" <?=($selected['state_id']??0)==$s['state_id']?'selected':''?>><?=h($s['name'])?></option><?php endforeach;?></select></label>
<fieldset><legend class="h6">Interests / fields of study</legend><div style="max-height:220px;overflow:auto"><?php foreach($fields as $f):?><label class="d-block"><input type="checkbox" name="interests[]" value="<?=$f['field_id']?>" <?=in_array((int)$f['field_id'],$interestIds,true)?'checked':''?>> <?=h($f['field_name'])?></label><?php endforeach;?></div></fieldset><button class="btn btn-primary mt-3">Save profile</button></form>
<?php else: ?><p>Edit your existing profile to update it.</p><?php endif;?></div></section><section class="col-lg-7"><h2 class="h5">Your profiles</h2>
<?php if(!$profiles):?><p>Create a profile to get scholarship matches.</p><?php endif;?>
<?php foreach($profiles as $p):?><div class="card p-3 mb-3"><h3 class="h6"><?=h($p['display_name']?:'Student #'.$p['profile_id'])?></h3><p>Grade <?=h($p['grade_number'])?> · <?=h($p['state_name'])?></p><div class="d-flex gap-2 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="profile.php?edit=<?=$p['profile_id']?>">Edit</a><a class="btn btn-sm btn-outline-primary" href="my_matches.php?profile_id=<?=$p['profile_id']?>">My Matches</a><a class="btn btn-sm btn-outline-primary" href="saved_scholarships.php?profile_id=<?=$p['profile_id']?>">Saved</a><?php if($role==='parent'):?><form method="post" onsubmit="return confirm('Delete this profile and its saved scholarships?')"><?=csrf_field()?><input type="hidden" name="action" value="family_delete"><input type="hidden" name="profile_id" value="<?=$p['profile_id']?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif;?></div></div><?php endforeach;?></section></div>
</section>
