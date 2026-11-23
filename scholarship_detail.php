<?php
require __DIR__ . '/includes/db.php';
function detail_h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$scholarship = null;
$grades = $fields = $categories = [];
$error = false;
if ($id) {
    try {
        $stmt = $pdo->prepare("SELECT s.*, p.provider_name, st.name AS state_name, nt.theme_name
            FROM scholarships s
            LEFT JOIN providers p ON p.provider_id = s.provider_id
            LEFT JOIN states st ON st.state_id = s.state_id
            LEFT JOIN national_themes nt ON nt.national_theme_id = s.national_theme_id
            WHERE s.scholarship_id = :id AND s.status = 'active'");
        $stmt->execute([':id' => $id]);
        $scholarship = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($scholarship) {
            foreach ([
                'grades' => 'SELECT g.grade_number FROM scholarship_grades sg JOIN grade_levels g ON g.grade_id = sg.grade_id WHERE sg.scholarship_id = :id ORDER BY g.grade_number',
                'fields' => 'SELECT f.field_name FROM scholarship_fields sf JOIN fields_of_study f ON f.field_id = sf.field_id WHERE sf.scholarship_id = :id ORDER BY f.field_name',
                'categories' => 'SELECT c.category_name FROM scholarship_categories sc JOIN categories c ON c.category_id = sc.category_id WHERE sc.scholarship_id = :id ORDER BY c.category_name'
            ] as $kind => $sql) {
                $list = $pdo->prepare($sql);
                $list->execute([':id' => $id]);
                $$kind = $list->fetchAll(PDO::FETCH_COLUMN);
            }
        }
    } catch (PDOException $e) { error_log($e->getMessage()); $error = true; }
}
if ($error) http_response_code(500);
elseif (!$scholarship) http_response_code(404);
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/nav.php';
?>
<main class="container py-5">
<p><a href="scholarships.php" class="btn btn-outline-secondary btn-sm">Back to scholarship search</a></p>
<?php if ($error): ?>
<div class="alert alert-danger">Unable to load scholarship details right now.</div>
<?php elseif (!$scholarship): ?>
<h1>Scholarship not found</h1><p>This scholarship does not exist or is not publicly available.</p>
<?php else: ?>
<?php
require_once __DIR__.'/includes/auth.php';$detailUser=auth_user();$detailProfiles=[];
if($detailUser && in_array(strtolower($detailUser['role_name']),['student','parent'],true)){
 require_once __DIR__.'/includes/family.php';$detailProfiles=family_profiles($pdo,(int)$detailUser['user_id']);
}
?>
<?php if($detailProfiles):?><div class="card p-3 mb-3"><label class="form-label">Save for student profile<select id="detail-profile" class="form-select" style="max-width:360px"><?php foreach($detailProfiles as $dp):?><option value="<?=$dp['profile_id']?>"><?=detail_h($dp['display_name']?:'Student #'.$dp['profile_id'])?></option><?php endforeach;?></select></label><button type="button" class="btn btn-primary family-save mt-2" data-scholarship="<?= (int)$scholarship['scholarship_id'] ?>" data-profile="<?= (int)$detailProfiles[0]['profile_id'] ?>">Save / Unsave</button></div><script>document.getElementById('detail-profile').addEventListener('change',e=>document.querySelector('.family-save').dataset.profile=e.target.value)</script><script src="js/family-save.js"></script><?php elseif($detailUser && in_array(strtolower($detailUser['role_name']),['student','parent'],true)):?><p><a href="student_profiles.php">Create a student profile</a> to save scholarships.</p><?php endif;?>
<h1 class="mb-3"><?= detail_h($scholarship['scholarship_name']) ?></h1>
<div class="card mb-4"><div class="card-body">
<dl class="row mb-0">
<dt class="col-sm-4">Provider</dt><dd class="col-sm-8"><?= detail_h($scholarship['provider_name'] ?: 'Not specified') ?></dd>
<dt class="col-sm-4">Award</dt><dd class="col-sm-8"><?php
$a=$scholarship['award_min']; $b=$scholarship['award_max'];
if ($a===null && $b===null) echo 'Not specified';
elseif ($a!==null && $b!==null && (float)$a !== (float)$b) echo '$'.number_format((float)$a).'–$'.number_format((float)$b);
else echo '$'.number_format((float)($b ?? $a));
?></dd>
<dt class="col-sm-4">Deadline</dt><dd class="col-sm-8"><?= $scholarship['rolling_deadline'] ? 'Rolling' : ($scholarship['application_deadline'] ? detail_h(date('M j, Y', strtotime($scholarship['application_deadline']))) : 'Not specified') ?></dd>
<dt class="col-sm-4">Scope</dt><dd class="col-sm-8"><?= detail_h($scholarship['scope'] ?: 'Not specified') ?></dd>
<dt class="col-sm-4">State</dt><dd class="col-sm-8"><?= detail_h($scholarship['state_name'] ?: 'Not specified') ?></dd>
<dt class="col-sm-4">Grade levels</dt><dd class="col-sm-8"><?= detail_h($grades ? implode(', ', $grades) : 'Not specified') ?></dd>
<dt class="col-sm-4">Fields of study</dt><dd class="col-sm-8"><?= detail_h($fields ? implode(', ', $fields) : 'Not specified') ?></dd>
<dt class="col-sm-4">Categories</dt><dd class="col-sm-8"><?= detail_h($categories ? implode(', ', $categories) : 'Not specified') ?></dd>
<dt class="col-sm-4">National theme</dt><dd class="col-sm-8"><?= detail_h($scholarship['theme_name'] ?: 'Not specified') ?></dd>
<dt class="col-sm-4">Minimum GPA</dt><dd class="col-sm-8"><?= detail_h($scholarship['minimum_gpa'] ?? 'Not specified') ?></dd>
<dt class="col-sm-4">Verification date</dt><dd class="col-sm-8"><?= $scholarship['verification_date'] ? detail_h(date('M j, Y', strtotime($scholarship['verification_date']))) : 'Not yet verified' ?></dd>
</dl></div></div>
<?php foreach (['description'=>'Description', 'eligibility_requirements'=>'Eligibility requirements', 'residency_requirement'=>'Residency requirements', 'application_method'=>'Application method'] as $key=>$label): ?>
<?php if (!empty($scholarship[$key])): ?><section class="mb-4"><h2 class="h4"><?= detail_h($label) ?></h2><p><?= nl2br(detail_h($scholarship[$key])) ?></p></section><?php endif; ?>
<?php endforeach; ?>
<?php
$url = $scholarship['official_url'] ?? '';
$parsed = parse_url($url);
$validUrl = is_array($parsed) && in_array(strtolower($parsed['scheme'] ?? ''), ['https', 'http'], true) && !empty($parsed['host']);
?>
<?php if ($validUrl): ?><p><a class="btn btn-primary" href="<?= detail_h($url) ?>" target="_blank" rel="noopener noreferrer">Visit Official Scholarship Website</a></p><?php else: ?><p>Official application URL not available.</p><?php endif; ?>
<?php if ($scholarship['discovery_source'] === 'Sample Data'): ?><p class="text-muted">Sample data — not a real scholarship.</p><?php endif; ?>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
