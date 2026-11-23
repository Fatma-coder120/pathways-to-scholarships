<?php
require __DIR__.'/includes/db.php';require __DIR__.'/includes/family.php';header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['error'=>'Method not allowed']);exit;}
$u=auth_user();if(!$u){http_response_code(401);echo json_encode(['error'=>'Please sign in']);exit;}
if(!in_array(strtolower($u['role_name']),['student','parent'],true)){http_response_code(403);echo json_encode(['error'=>'Access denied']);exit;}
if(!csrf_token_is_valid($_POST['csrf_token']??null)){http_response_code(403);echo json_encode(['error'=>'Invalid token']);exit;}
$uid=(int)$u['user_id'];$profile=filter_input(INPUT_POST,'profile_id',FILTER_VALIDATE_INT);$scholarship=filter_input(INPUT_POST,'scholarship_id',FILTER_VALIDATE_INT);
if(!$profile||!family_profile($pdo,$uid,$profile)){http_response_code(403);echo json_encode(['error'=>'Profile access denied']);exit;}
if(!$scholarship||!family_active_scholarship($pdo,$scholarship)){http_response_code(404);echo json_encode(['error'=>'Scholarship not found']);exit;}
try{$pdo->beginTransaction();$q=$pdo->prepare('SELECT saved_id FROM saved_scholarships WHERE profile_id=? AND scholarship_id=? FOR UPDATE');$q->execute([$profile,$scholarship]);$existing=$q->fetchColumn();
if($existing){$pdo->prepare('DELETE FROM saved_scholarships WHERE saved_id=?')->execute([$existing]);$saved=false;}
else {$pdo->prepare("INSERT INTO saved_scholarships(profile_id,scholarship_id,application_status) VALUES (?,?,'Interested')")->execute([$profile,$scholarship]);$saved=true;}
$pdo->commit();echo json_encode(['saved'=>$saved]);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();http_response_code(500);echo json_encode(['error'=>'Unable to update saved scholarship']);}
