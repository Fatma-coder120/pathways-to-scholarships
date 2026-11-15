<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/import_template.php';
require_role(['Administrator', 'Super-admin']);
// No filters means a full export (including archived records). All specified filters are ANDed.
$where=[]; $params=[];
foreach (['state'=>'s.state_id','theme'=>'s.national_theme_id','batch'=>'s.import_batch_id'] as $key=>$col) {
    if (isset($_GET[$key]) && $_GET[$key] !== '') {
        $id=filter_var($_GET[$key],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if ($id===false) { http_response_code(400); exit('Invalid filter: '.$key); }
        $where[]="$col = :$key"; $params[":$key"]=$id;
    }
}
if (isset($_GET['status']) && $_GET['status'] !== '') { $where[]='s.status=:status'; $params[':status']=substr((string)$_GET['status'],0,20); }
if (isset($_GET['scope']) && $_GET['scope'] !== '') {
    if (!in_array($_GET['scope'],['national','state/local'],true)) { http_response_code(400); exit('Invalid scope'); }
    $where[]='s.scope=:scope'; $params[':scope']=$_GET['scope'];
}
if (isset($_GET['grade']) && $_GET['grade'] !== '') {
    $id=filter_var($_GET['grade'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if ($id===false) { http_response_code(400); exit('Invalid grade'); }
    $where[]='EXISTS (SELECT 1 FROM scholarship_grades x WHERE x.scholarship_id=s.scholarship_id AND x.grade_id=:grade)'; $params[':grade']=$id;
}
if (isset($_GET['field']) && $_GET['field'] !== '') {
    $id=filter_var($_GET['field'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if ($id===false) { http_response_code(400); exit('Invalid field'); }
    $where[]='EXISTS (SELECT 1 FROM scholarship_fields x WHERE x.scholarship_id=s.scholarship_id AND x.field_id=:field)'; $params[':field']=$id;
}
if (isset($_GET['category']) && $_GET['category'] !== '') {
    $id=filter_var($_GET['category'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if ($id===false) { http_response_code(400); exit('Invalid category'); }
    $where[]='EXISTS (SELECT 1 FROM scholarship_categories x WHERE x.scholarship_id=s.scholarship_id AND x.category_id=:category)'; $params[':category']=$id;
}
if (isset($_GET['q']) && trim((string)$_GET['q']) !== '') {
    $where[]='(s.scholarship_name LIKE :q1 OR p.provider_name LIKE :q2 OR s.description LIKE :q3)';
    $term='%'.substr(trim((string)$_GET['q']),0,120).'%';
    foreach ([':q1',':q2',':q3'] as $key) $params[$key]=$term;
}
$sql="SELECT s.*, p.provider_name, p.provider_type AS provider_type_name, st.name AS state_name,
(SELECT GROUP_CONCAT(DISTINCT gl.grade_number ORDER BY gl.grade_number SEPARATOR ', ') FROM scholarship_grades sg JOIN grade_levels gl ON gl.grade_id=sg.grade_id WHERE sg.scholarship_id=s.scholarship_id) AS grades,
(SELECT GROUP_CONCAT(DISTINCT c.category_name ORDER BY c.category_name SEPARATOR ', ') FROM scholarship_categories sc JOIN categories c ON c.category_id=sc.category_id WHERE sc.scholarship_id=s.scholarship_id) AS categories,
(SELECT GROUP_CONCAT(DISTINCT f.field_name ORDER BY f.field_name SEPARATOR ', ') FROM scholarship_fields sf JOIN fields_of_study f ON f.field_id=sf.field_id WHERE sf.scholarship_id=s.scholarship_id) AS fields
FROM scholarships s LEFT JOIN providers p ON p.provider_id=s.provider_id LEFT JOIN states st ON st.state_id=s.state_id";
if ($where) $sql.=' WHERE '.implode(' AND ',$where);
$sql.=' ORDER BY s.scholarship_id ASC';
try { $stmt=$pdo->prepare($sql); $stmt->execute($params); }
catch (PDOException $e) { error_log('CSV export: '.$e->getMessage()); http_response_code(500); exit('CSV export failed; check server log.'); }
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="scholarships_'.date('Y-m-d').'.csv"');
header('Cache-Control: no-store');
$out=fopen('php://output','w');
fputcsv($out,array_keys(scholarshipTemplateColumns()));
function safeCsv($value): string {
    $v=(string)($value ?? '');
    // Prevent formula execution when opened in spreadsheet software.
    if (preg_match('/^[\x00-\x20]*[=+@\-]/u',$v) && !preg_match('/^-?\d+(?:\.\d+)?$/',$v)) return "'".$v;
    return $v;
}
while ($s=$stmt->fetch(PDO::FETCH_ASSOC)) {
    $grades=(string)($s['grades']??'');
    $gradeNums=array_filter(array_map('intval',explode(',',$grades)));
    $schoolLevel=(!$gradeNums)?'':(max($gradeNums)<=8?'Middle school':(min($gradeNums)>=9?'High school':'Both'));
    $amount=($s['award_min']!==null && $s['award_max']!==null && (float)$s['award_min'] !== (float)$s['award_max'])?'':($s['award_min']??$s['award_max']??'');
    $row=[
      'scholarship_name'=>$s['scholarship_name'],'provider_name'=>$s['provider_name'],'provider_type'=>$s['provider_type_name'],
      'official_url'=>$s['official_url'],'discovery_source'=>$s['discovery_source'],'state'=>$s['state_name'],
      'scope'=>$s['scope'],'eligible_grade_levels'=>$grades,'school_level'=>$schoolLevel,'scholarship_category'=>$s['categories'],
      'field_of_study'=>$s['fields'],'award_amount'=>$amount,'number_of_awards'=>$s['number_of_awards'],
      'renewable'=>$s['renewable'],'max_potential_value'=>$s['max_potential_value'],
      'application_open_date'=>$s['application_open_date'],'application_deadline'=>$s['application_deadline'],
      'residency_requirement'=>$s['residency_requirement'],'minimum_gpa'=>$s['minimum_gpa'],
      'financial_need_required'=>$s['financial_need_required'],'essay_required'=>$s['essay_required'],
      'recommendation_required'=>$s['recommendation_required'],'transcript_required'=>$s['transcript_required'],
      'community_service_required'=>$s['community_service_required'],'leadership_required'=>$s['leadership_required'],
      'eligibility_requirements'=>$s['eligibility_requirements'],'application_method'=>$s['application_method'],
      'verification_date'=>$s['verification_date'],
      'notes'=>trim((string)$s['notes'].(($s['award_min']!==null && $s['award_max']!==null && (float)$s['award_min'] !== (float)$s['award_max'])?' Award range: '.$s['award_min'].'–'.$s['award_max'].'.':''))
    ];
    fputcsv($out,array_map('safeCsv',array_values($row)));
}
fclose($out);
