<?php
// CLI only. Usage: php scripts/seed_superadmin.php admin@example.com
// Prompts for password without storing it in source control or command-line arguments.
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
require __DIR__.'/../includes/db.php';
$email=$argv[1]??'';
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) {fwrite(STDERR,"Usage: php scripts/seed_superadmin.php admin@example.com\n");exit(1);}
fwrite(STDOUT,"Enter a new password (12+ chars): ");
$pw=trim((string)fgets(STDIN),"\r\n");
if(strlen($pw)<12){fwrite(STDERR,"Password too short.\n");exit(1);}
$pdo->beginTransaction();
try {
 $q=$pdo->prepare("SELECT role_id FROM roles WHERE role_name='Super-admin'");$q->execute();$role=$q->fetchColumn();
 if(!$role)throw new RuntimeException('Super-admin role is missing from roles table.');
 $q=$pdo->prepare('SELECT user_id FROM users WHERE email=?');$q->execute([$email]);
 if($q->fetchColumn())throw new RuntimeException('Email already exists; use a new email.');
 $q=$pdo->prepare('INSERT INTO users (role_id,email,password_hash,is_active) VALUES (?,?,?,1)');$q->execute([(int)$role,$email,password_hash($pw,PASSWORD_DEFAULT)]);
 $pdo->commit();fwrite(STDOUT,"Super-admin created.\n");
} catch(Throwable $e){$pdo->rollBack();fwrite(STDERR,$e->getMessage()."\n");exit(1);}
