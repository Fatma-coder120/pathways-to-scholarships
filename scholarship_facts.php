<?php
declare(strict_types=1);
require __DIR__.'/includes/db.php';
function facts_rows(PDO $pdo, string $sql): array {
    $stmt=$pdo->prepare($sql); $stmt->execute(); return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$stats=facts_rows($pdo,"SELECT COUNT(*) total, SUM(COALESCE(award_max,award_min)) awards, COUNT(CASE WHEN COALESCE(award_max,award_min) IS NOT NULL THEN 1 END) known_awards, COUNT(DISTINCT CASE WHEN scope='state/local' AND st.abbreviation REGEXP '^[A-Z]{2}$' AND st.abbreviation NOT IN ('DC','PR','GU','VI','AS','MP') THEN s.state_id END) states, SUM(CASE WHEN EXISTS (SELECT 1 FROM scholarship_grades sg JOIN grade_levels g ON g.grade_id=sg.grade_id WHERE sg.scholarship_id=s.scholarship_id AND g.grade_number BETWEEN 6 AND 8) THEN 1 ELSE 0 END) middle FROM scholarships s LEFT JOIN states st ON st.state_id=s.state_id WHERE s.status='active'")[0];
$charts=[
 'states'=>['Scholarships by state',facts_rows($pdo,"SELECT CASE WHEN s.scope='national' THEN 'National' ELSE COALESCE(st.name,'Unassigned') END label, COUNT(*) value FROM scholarships s LEFT JOIN states st ON st.state_id=s.state_id WHERE s.status='active' GROUP BY label ORDER BY value DESC,label"),'horizontal'],
 'awards'=>['Award amount distribution',facts_rows($pdo,"SELECT CASE WHEN amount IS NULL THEN 'Unknown' WHEN amount<1000 THEN 'Under $1,000' WHEN amount<5000 THEN '$1,000–4,999' WHEN amount<10000 THEN '$5,000–9,999' ELSE '$10,000+' END label,COUNT(*) value FROM (SELECT COALESCE(award_max,award_min) amount FROM scholarships WHERE status='active') a GROUP BY label ORDER BY MIN(COALESCE(amount,999999999999))"),'bar'],
 'deadlines'=>['Application deadlines by month',facts_rows($pdo,"SELECT MONTH(application_deadline) month_num, MONTHNAME(application_deadline) label,COUNT(*) value FROM scholarships WHERE status='active' AND application_deadline IS NOT NULL GROUP BY month_num,label ORDER BY month_num"),'bar'],
 'categories'=>['Scholarships by category',facts_rows($pdo,"SELECT c.category_name label,COUNT(DISTINCT s.scholarship_id) value FROM categories c JOIN scholarship_categories sc ON sc.category_id=c.category_id JOIN scholarships s ON s.scholarship_id=sc.scholarship_id WHERE s.status='active' GROUP BY c.category_id,c.category_name ORDER BY value DESC,label"),'horizontal'],
 'fields'=>['Scholarships by field of study',facts_rows($pdo,"SELECT f.field_name label,COUNT(DISTINCT s.scholarship_id) value FROM fields_of_study f JOIN scholarship_fields sf ON sf.field_id=f.field_id JOIN scholarships s ON s.scholarship_id=sf.scholarship_id WHERE s.status='active' GROUP BY f.field_id,f.field_name ORDER BY value DESC,label"),'horizontal'],
 'levels'=>['Scholarships by school level',facts_rows($pdo,"SELECT CASE WHEN COALESCE(g.middle,0)=1 AND COALESCE(g.high,0)=1 THEN 'Both' WHEN g.middle=1 THEN 'Middle school only' WHEN g.high=1 THEN 'High school only' ELSE 'Unknown' END label,COUNT(*) value FROM scholarships s LEFT JOIN (SELECT sg.scholarship_id,MAX(gl.grade_number BETWEEN 6 AND 8) middle,MAX(gl.grade_number BETWEEN 9 AND 12) high FROM scholarship_grades sg JOIN grade_levels gl ON gl.grade_id=sg.grade_id GROUP BY sg.scholarship_id) g ON g.scholarship_id=s.scholarship_id WHERE s.status='active' GROUP BY label ORDER BY label"),'doughnut'],
 'themes'=>['Scholarships by national theme',facts_rows($pdo,"SELECT COALESCE(nt.theme_name,'Unassigned') label,COUNT(*) value FROM scholarships s LEFT JOIN national_themes nt ON nt.national_theme_id=s.national_theme_id WHERE s.status='active' AND s.scope='national' GROUP BY label ORDER BY value DESC,label"),'horizontal']
];
$months=[]; for($i=1;$i<=12;$i++) $months[$i]=['label'=>date('F',mktime(0,0,0,$i,1,2026)),'value'=>0];
foreach($charts['deadlines'][1] as $r) $months[(int)$r['month_num']]['value']=(int)$r['value'];
 $charts['deadlines'][1]=array_values($months);
// Omit empty groups from all charts and their accessible data tables.
foreach ($charts as $key => $chart) {
    $charts[$key][1] = array_values(array_filter($chart[1], static function (array $row): bool {
        return (int)$row['value'] > 0;
    }));
}
$cards=[['Total scholarships',number_format((int)$stats['total'])],['Total award dollars (estimated)',$stats['awards']===null?'Unknown':'$'.number_format((float)$stats['awards'],2)],['States covered',number_format((int)$stats['states'])],['Middle school scholarships',number_format((int)$stats['middle'])]];
require __DIR__.'/includes/header.php'; require __DIR__.'/includes/nav.php';
?>
<header class="container pt-3"><span class="text-uppercase fw-semibold text-primary">Next Scholar insights</span><h1 class="h2 fw-bold mt-1">Scholarship Facts</h1><p class="text-secondary mb-0">Explore scholarship opportunities and see how coverage varies across states and academic interests.</p></header>
<main class="container py-3" aria-label="Scholarship statistics">
<div class="row g-2 mb-3">
<?php foreach($cards as [$label,$value]): ?>
<div class="col-sm-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body p-3"><p class="text-secondary mb-2"><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></p><div class="fs-3 fw-bold text-break" style="color:#102d50"><?= htmlspecialchars($value,ENT_QUOTES,'UTF-8') ?></div></div></div></div>
<?php endforeach; ?></div>
<p class="text-secondary small">Figures include active records, including past deadlines. Estimated award dollars sum one listed maximum (or minimum if maximum is missing) per scholarship; this is not total funding available. <?= (int)$stats['known_awards'] ?> records have known amounts. State coverage counts state/local records, not national eligibility.</p>
<div class="row g-3">
<?php foreach($charts as $key=>[$heading,$rows,$type]): ?>
<div class="col-12 col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-body p-3"><h2 class="h6 mb-2"><?= htmlspecialchars($heading,ENT_QUOTES,'UTF-8') ?></h2>
<?php if(!$rows): ?><p>No matching records.</p><?php else: ?>
<div style="height:240px;overflow-y:auto" tabindex="0" aria-label="Scrollable chart"><div style="position:relative;height:<?= $type==='horizontal'?max(240,count($rows)*26+45):240 ?>px"><canvas id="chart-<?= $key ?>" role="img" aria-label="<?= htmlspecialchars($heading,ENT_QUOTES,'UTF-8') ?>"></canvas></div></div>
<details class="mt-2 small"><summary>View chart data</summary><div class="table-responsive"><table class="table table-sm"><thead><tr><th scope="col">Group</th><th scope="col">Scholarships</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= htmlspecialchars((string)$r['label'],ENT_QUOTES,'UTF-8') ?></td><td><?= (int)$r['value'] ?></td></tr><?php endforeach; ?></tbody></table></div></details>
<?php endif; ?></div></div></div>
<?php endforeach; ?></div>
<p class="text-secondary small mt-3">Deadlines are grouped by calendar month across years; missing dates are excluded. Scholarships may belong to multiple categories or fields. School levels are based on grades 6–8 and 9–12.</p>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
 const charts=<?= json_encode($charts,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR) ?>;
 if(typeof Chart==='undefined') return;
 for(const [key,[heading,rows,type]] of Object.entries(charts)) {
 const canvas=document.getElementById('chart-'+key); if(!canvas || !rows.length) continue;
 const pie=type==='doughnut', horizontal=type==='horizontal';
 new Chart(canvas,{type:pie?'doughnut':'bar',data:{labels:rows.map(r=>r.label),datasets:[{label:'Scholarships',data:rows.map(r=>Number(r.value)),backgroundColor:pie?['#2863a4','#18a6a0','#d69b36','#8493a6']:'#2863a4',borderRadius:pie?0:4}]},options:{responsive:true,maintainAspectRatio:false,indexAxis:horizontal?'y':'x',plugins:{legend:{display:pie}},...(pie?{}:{scales:{[horizontal?'x':'y']:{beginAtZero:true,ticks:{precision:0}}}})}});
 }
})();
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
