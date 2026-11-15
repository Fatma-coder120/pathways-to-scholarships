<?php
declare(strict_types=1);
require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/auth.php';require_role(['Super-admin']);
$tables=['states'=>['state_id','name','abbreviation'],'grade_levels'=>['grade_id','grade_number'],'categories'=>['category_id','category_name'],'fields_of_study'=>['field_id','field_name'],'national_themes'=>['national_theme_id','theme_name']];
$table=(string)($_GET['table']??$_POST['table']??'categories');if(!isset($tables[$table]))$table='categories';
$cols=$tables[$table];$errors=[];$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_token_is_valid($_POST['csrf_token']??null))$errors[]='Invalid CSRF token.';
 else{
  $action=(string)($_POST['action']??'');$id=(int)($_POST['id']??0);
  try{
   if(!in_array($action,['add','update'],true))throw new RuntimeException('Unsupported action.');
   $values=[];foreach(array_slice($cols,1) as $col){$v=trim((string)($_POST[$col]??''));if($v===''||strlen($v)>150)throw new RuntimeException('All fields are required (maximum 150 characters).');if($col==='grade_number'&&(!ctype_digit($v)||(int)$v<6||(int)$v>12))throw new RuntimeException('Grade must be 6–12.');$values[]=$v;}
   $pdo->beginTransaction();
   if($action==='add'){$sql='INSERT INTO `'.$table.'` (`'.implode('`,`',array_slice($cols,1)).'`) VALUES ('.implode(',',array_fill(0,count($values),'?')).')';$q=$pdo->prepare($sql);$q->execute($values);$id=(int)$pdo->lastInsertId();}
   else{if($id<=0)throw new RuntimeException('Invalid record.');$set=implode(',',array_map(fn($c)=>'`'.$c.'`=?',array_slice($cols,1)));$q=$pdo->prepare('UPDATE `'.$table.'` SET '.$set.' WHERE `'.$cols[0].'`=?');$q->execute([...$values,$id]);}
   $q=$pdo->prepare('INSERT INTO audit_log (user_id,action,table_name,record_id,details) VALUES (?,?,?,?,?)');$q->execute([current_user_id(),'reference_'.$action,$table,$id,json_encode(array_combine(array_slice($cols,1),$values))]);
   $pdo->commit();$success='Reference record saved.';
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$e instanceof PDOException?'Could not save: duplicate value or database constraint.':$e->getMessage();}
 }
}
$rows=$pdo->query('SELECT * FROM `'.$table.'` ORDER BY `'.$cols[0].'` DESC LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/nav.php';?>
<main class="container py-5"><h1>Reference data management</h1><p>Super-admin only. Edit states, grades, categories, fields and themes. Deletion is intentionally disabled to protect existing scholarship relationships.</p><nav class="d-flex gap-2 flex-wrap mb-4"><?php foreach($tables as $name=>$fields):?><a class="btn btn-sm <?= $table===$name?'btn-primary':'btn-outline-primary'?>" href="?table=<?=h($name)?>"><?=h(ucwords(str_replace('_',' ',$name)))?></a><?php endforeach;?></nav>
<?php foreach($errors as $e):?><div class="alert alert-danger"><?=h($e)?></div><?php endforeach;?><?php if($success):?><div class="alert alert-success"><?=h($success)?></div><?php endif;?>
<section class="card p-3 mb-4"><h2 class="h5">Add <?=h(str_replace('_',' ',$table))?></h2><form method="post" class="row g-2 align-items-end"><?=csrf_field()?><input type="hidden" name="table" value="<?=h($table)?>"><input type="hidden" name="action" value="add"><?php foreach(array_slice($cols,1) as $c):?><div class="col-md-4"><label class="form-label"><?=h(str_replace('_',' ',$c))?><input class="form-control" name="<?=h($c)?>" required maxlength="150"></label></div><?php endforeach;?><div class="col-auto"><button class="btn btn-primary">Add record</button></div></form></section>
<div class="table-responsive"><table class="table table-striped"><thead><tr><?php foreach($cols as $c):?><th><?=h(str_replace('_',' ',$c))?></th><?php endforeach;?><th>Action</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r[$cols[0]])?></td><td colspan="<?=count($cols)?>"><form method="post" class="d-flex gap-2 flex-wrap align-items-center"><?=csrf_field()?><input type="hidden" name="table" value="<?=h($table)?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$r[$cols[0]]?>"><?php foreach(array_slice($cols,1) as $c):?><label class="visually-hidden" for="ref-<?=h($c)?>-<?= (int)$r[$cols[0]]?>"><?=h($c)?></label><input id="ref-<?=h($c)?>-<?= (int)$r[$cols[0]]?>" class="form-control" style="width:220px" name="<?=h($c)?>" value="<?=h($r[$c])?>" required><?php endforeach;?><button class="btn btn-sm btn-outline-primary">Save</button></form></td></tr><?php endforeach;?></tbody></table></div></main><?php require __DIR__.'/../includes/footer.php';?>
