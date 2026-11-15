<?php
declare(strict_types=1);
require_once __DIR__ . '/security.php';
function auth_base(): string {
    $dir = str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    if (basename($dir)==='admin') $dir=dirname($dir);
    return rtrim($dir==='/'?'':$dir,'/');
}
function auth_session(): void {
    start_app_session();
    if (isset($_SESSION['user_id'])) {
        if (time()-(int)($_SESSION['last_activity']??0)>1800) {
            $_SESSION=[]; session_regenerate_id(true);
        } else $_SESSION['last_activity']=time();
    }
}
function auth_user(): ?array {
    global $pdo;
    auth_session();
    if (empty($_SESSION['user_id'])) return null;
    if (!isset($pdo) || !$pdo instanceof PDO) require __DIR__ . '/db.php';
    $q=$pdo->prepare('SELECT u.user_id,u.email,r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=? AND u.is_active=1');
    $q->execute([(int)$_SESSION['user_id']]);
    $u=$q->fetch(PDO::FETCH_ASSOC);
    if (!$u) {unset($_SESSION['user_id'], $_SESSION['last_activity']);return null;}
    return $u;
}
function current_user_id(): ?int { $u=auth_user(); return $u?(int)$u['user_id']:null; }
function require_role(array $allowedRoles): void {
    $u=auth_user();
    if (!$u) {header('Location: '.auth_base().'/login.php?next='.rawurlencode($_SERVER['REQUEST_URI']??''));exit;}
    if (!in_array(strtolower((string)$u['role_name']), array_map('strtolower', $allowedRoles), true)) {http_response_code(403);exit('Access denied.');}
}
