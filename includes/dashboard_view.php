<?php
/** $dashboard, $adminDashboard and $nsBaseUrl are set by the calling page. */
$stats=$dashboard['stats'];
$cards = $adminDashboard ? [
  ['All records','total'],['Active scholarships','active_count'],['Archived records','archived_count'],['Expired active records','expired_count'],['Stale or unverified','stale_count'],['National scholarships','national_count']
] : [['Available scholarships','active_count'],['National opportunities','national_count'],['State/local opportunities','local_count']];
?>
<section class="container py-5" aria-label="Scholarship statistics">
 <div class="row g-3 mb-4">
 <?php foreach($cards as [$label,$key]): ?>
 <div class="col-sm-6 col-lg-<?= $adminDashboard?'4':'4' ?>"><div class="card border-0 shadow-sm h-100"><div class="card-body p-4"><p class="text-secondary mb-2"><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></p><div class="display-6 fw-bold" style="color:#102d50"><?= number_format((int)($stats[$key]??0)) ?></div></div></div></div>
 <?php endforeach; ?>
 </div>
 <div class="row g-4">
 <?php foreach(['states'=>'Scholarships by state','themes'=>'Scholarships by national theme','deadlines'=>'Upcoming deadline months'] as $key=>$heading): ?>
 <div class="col-lg-<?= $key==='deadlines'?'12':'6' ?>"><div class="card border-0 shadow-sm h-100"><div class="card-body p-4"><h2 class="h5 mb-3"><?= htmlspecialchars($heading,ENT_QUOTES,'UTF-8') ?></h2>
 <?php if(!$dashboard[$key]): ?><p class="text-secondary">No matching records have been loaded yet.</p><?php else: ?><div style="position:relative;height:<?= $key==='deadlines'?'270':'350' ?>px"><canvas id="chart-<?= $key ?>" role="img" aria-label="<?= htmlspecialchars($heading,ENT_QUOTES,'UTF-8') ?>"></canvas></div><?php endif; ?>
 </div></div></div>
 <?php endforeach; ?>
 </div>
 <?php if($adminDashboard): ?><div class="d-flex flex-wrap gap-2 mt-4"><a class="btn btn-primary" href="<?= $nsBaseUrl ?>/admin/data_quality.php">Review data quality</a><a class="btn btn-outline-primary" href="<?= $nsBaseUrl ?>/admin/coverage_report.php">Coverage report</a><a class="btn btn-outline-primary" href="<?= $nsBaseUrl ?>/admin/export_scholarships.php">Export CSV</a><a class="btn btn-outline-primary" href="<?= $nsBaseUrl ?>/admin/import_history.php">Import history</a></div><?php endif; ?>
 <p class="text-secondary small mt-4">Figures are calculated from the current scholarship database. State and theme charts show the ten most represented categories; unassigned records are not included in those breakdowns.</p>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
 const datasets = <?= json_encode(['states'=>$dashboard['states'],'themes'=>$dashboard['themes'],'deadlines'=>$dashboard['deadlines']],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?>;
 if(typeof Chart === 'undefined') return;
 for(const [key,rows] of Object.entries(datasets)) {
   const canvas=document.getElementById('chart-'+key); if(!canvas || !rows.length) continue;
   new Chart(canvas,{type:'bar',data:{labels:rows.map(r=>r.label),datasets:[{label:'Scholarships',data:rows.map(r=>Number(r.value)),backgroundColor:key==='deadlines'?'#18a6a0':'#2863a4',borderRadius:5}]},options:{responsive:true,maintainAspectRatio:false,indexAxis:key==='deadlines'?'x':'y',plugins:{legend:{display:false}},scales:{x:{beginAtZero:key!=='deadlines',ticks:{precision:0}},y:{beginAtZero:key==='deadlines',ticks:{precision:key==='deadlines'?0:undefined}}}}});
 }
})();
</script>
