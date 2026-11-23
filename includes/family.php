<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
function family_init(): array {
 require_role(['Student','Parent']);
 $u=auth_user(); return [$u,(int)$u['user_id'],strtolower($u['role_name'])];
}
function family_profiles(PDO $pdo,int $uid): array {
 $q=$pdo->prepare('SELECT p.*,g.grade_number,st.name AS state_name FROM student_profiles p JOIN grade_levels g ON g.grade_id=p.grade_id JOIN states st ON st.state_id=p.state_id WHERE p.user_id=? ORDER BY p.profile_id');$q->execute([$uid]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function family_profile(PDO $pdo,int $uid,int $id): ?array {
 $q=$pdo->prepare('SELECT * FROM student_profiles WHERE user_id=? AND profile_id=?');$q->execute([$uid,$id]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
}
function family_selected(PDO $pdo,int $uid): ?array {
 $id=filter_input(INPUT_GET,'profile_id',FILTER_VALIDATE_INT);
 if(!$id) $id=filter_input(INPUT_POST,'profile_id',FILTER_VALIDATE_INT);
 if($id) { $p=family_profile($pdo,$uid,$id); if(!$p){http_response_code(403);exit('Access denied.');}return $p; }
 $q=$pdo->prepare('SELECT * FROM student_profiles WHERE user_id=? ORDER BY profile_id LIMIT 1');$q->execute([$uid]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
}
function family_active_scholarship(PDO $pdo,int $id): bool {
 $q=$pdo->prepare("SELECT 1 FROM scholarships WHERE scholarship_id=? AND status='active'");$q->execute([$id]);return (bool)$q->fetchColumn();
}
function family_scholarships(PDO $pdo,int $uid,?int $profileId=null): array {
 $sql="SELECT ss.profile_id,ss.scholarship_id,ss.application_status,s.scholarship_name,s.application_deadline,s.rolling_deadline,s.official_url,p.display_name FROM saved_scholarships ss JOIN student_profiles p ON p.profile_id=ss.profile_id JOIN scholarships s ON s.scholarship_id=ss.scholarship_id WHERE p.user_id=? AND s.status='active'";
 $args=[$uid];if($profileId!==null){$sql.=' AND p.profile_id=?';$args[]=$profileId;}
 $sql.=' ORDER BY (s.application_deadline IS NULL),s.application_deadline,s.scholarship_name';$q=$pdo->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function family_due(?string $date): bool {return $date!==null && $date>=date('Y-m-d') && $date<=date('Y-m-d',strtotime('+14 days'));}
function family_choices(PDO $pdo): array {return [$pdo->query('SELECT grade_id,grade_number FROM grade_levels ORDER BY grade_number')->fetchAll(PDO::FETCH_ASSOC),$pdo->query('SELECT state_id,name FROM states ORDER BY name')->fetchAll(PDO::FETCH_ASSOC),$pdo->query('SELECT field_id,field_name FROM fields_of_study ORDER BY field_name')->fetchAll(PDO::FETCH_ASSOC)];}
function family_header(string $title): void {require __DIR__.'/header.php';require __DIR__.'/nav.php';echo '<main class="container py-5"><h1>'.h($title).'</h1>';}
function family_footer(): void {echo '</main>';require __DIR__.'/footer.php';}
function family_picker(array $profiles,?array $selected,string $target): void {
 echo '<form method="get" action="'.h($target).'" class="mb-4"><label class="form-label">Student profile</label><div class="d-flex gap-2"><select name="profile_id" class="form-select" style="max-width:360px">';foreach($profiles as $p)echo '<option value="'.(int)$p['profile_id'].'" '.(($selected && $selected['profile_id']==$p['profile_id'])?'selected':'').'>'.h($p['display_name']?:'Student #'.$p['profile_id']).'</option>';echo '</select><button class="btn btn-primary">View</button></div></form>';
}
