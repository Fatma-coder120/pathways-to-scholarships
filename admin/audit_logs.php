<?php
declare(strict_types=1);
require __DIR__.'/../includes/db.php';require __DIR__.'/../includes/auth.php';require_role(['Super-admin']);
$action=trim((string)($_GET['action']??''));$table=trim((string)($_GET['table']??''));$user=trim((string)($_GET['user_id']??''));$where=[];$params=[];
if($action!==''){$where[]='a.action LIKE ?';$params[]='%'.$action.'%';}
if($table!==''){$where[]='a.table_name LIKE ?';$params[]='%'.$table.'%';}
if($user!==''&&ctype_digit($user)){$where[]='a.user_id=?';$params[]=(int)$user;}
$page=max(1,min(10000,(int)($_GET['page']??1)));$limit=50;$offset=($page-1)*$limit;
$sql='FROM audit_log a LEFT JOIN users u ON u.user_id=a.user_id'.($where?' WHERE '.implode(' AND ',$where):'');
$q=$pdo->prepare('SELECT COUNT(*) '.$sql);$q->execute($params);$total=(int)$q->fetchColumn();
$q=$pdo->prepare('SELECT a.audit_id,a.created_at,a.user_id,u.email,a.action,a.table_name,a.record_id,a.details '.$sql.' ORDER BY a.audit_id DESC LIMIT '.$limit.' OFFSET '.$offset);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/nav.php';?>
<main class="container py-5"><h1>Audit log</h1><p class="text-muted">Super-admin only. Filter recorded actions. <?=number_format($total)?> matching events.</p><form method="get" class="row g-2 mb-4"><div class="col-md-3"><label class="form-label">Action<input class="form-control" name="action" value="<?=h($action)?>"></label></div><div class="col-md-3"><label class="form-label">Table<input class="form-control" name="table" value="<?=h($table)?>"></label></div><div class="col-md-3"><label class="form-label">User ID<input class="form-control" type="number" min="1" name="user_id" value="<?=h($user)?>"></label></div><div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Filter</button><a href="audit_logs.php" class="btn btn-outline-secondary">Clear</a></div></form>
<div class="table-responsive"><table class="table table-striped table-sm"><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Table</th><th>Record</th><th>Details</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['created_at'])?></td><td><?=h($r['email']??('ID '.$r['user_id']))?></td><td><?=h($r['action'])?></td><td><?=h($r['table_name'])?></td><td><?=h($r['record_id'])?></td><td><code><?=h(mb_strimwidth((string)$r['details'],0,250,'…'))?></code></td></tr><?php endforeach;?></tbody></table></div>
<nav class="d-flex gap-2"><?php $query=['action'=>$action,'table'=>$table,'user_id'=>$user];if($page>1):?><a class="btn btn-outline-primary" href="?<?=h(http_build_query([...$query,'page'=>$page-1]))?>">Previous</a><?php endif;?><?php if($page*$limit<$total):?><a class="btn btn-outline-primary" href="?<?=h(http_build_query([...$query,'page'=>$page+1]))?>">Next</a><?php endif;?></nav></main><?php require __DIR__.'/../includes/footer.php';?>
