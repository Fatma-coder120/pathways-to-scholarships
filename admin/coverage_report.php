<?php
declare(strict_types=1);
require __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require __DIR__ . '/../includes/auth.php';
require_role(['Administrator', 'Super-admin']);
$stateRows = $pdo->query("SELECT st.name, COUNT(s.scholarship_id) AS total FROM states st LEFT JOIN scholarships s ON s.state_id=st.state_id AND s.status='active' GROUP BY st.state_id, st.name ORDER BY total ASC, st.name ASC")->fetchAll(PDO::FETCH_ASSOC);
$themeRows = $pdo->query("SELECT nt.theme_name AS name, COUNT(s.scholarship_id) AS total FROM national_themes nt LEFT JOIN scholarships s ON s.national_theme_id=nt.national_theme_id AND s.status='active' GROUP BY nt.national_theme_id, nt.theme_name ORDER BY total ASC, nt.theme_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$total = (int)$pdo->query("SELECT COUNT(*) FROM scholarships WHERE status='active'")->fetchColumn();
$stateGaps=count(array_filter($stateRows,static fn($r)=>(int)$r['total']===0));
$themeGaps=count(array_filter($themeRows,static fn($r)=>(int)$r['total']===0));
function coverageTable(array $rows): void { ?>
<table class="table table-striped table-sm"><thead><tr><th>Name</th><th>Scholarships</th><th>Coverage</th></tr></thead><tbody>
<?php foreach ($rows as $r): $n=(int)$r['total']; ?><tr><td><?= h($r['name']) ?></td><td><?= $n ?></td><td><?php if ($n===0): ?><span class="badge bg-danger">No coverage</span><?php elseif ($n<5): ?><span class="badge bg-warning text-dark">Low coverage</span><?php else: ?><span class="badge bg-success">Covered</span><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table><?php }
?>
<?php require __DIR__ . '/../includes/header.php'; require __DIR__ . '/../includes/nav.php'; ?>


<main class="container py-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><h1>Scholarship Coverage Report</h1><a href="scholarships.php" class="btn btn-outline-primary">Manage scholarships</a></div>
<p class="text-muted">Counts include active scholarships only. Zero-count entries are shown. Low coverage means 1–4 scholarships; this is a display threshold, not a required target.</p>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="card card-body"><strong>Active scholarships</strong><span class="fs-2"><?= $total ?></span></div></div><div class="col-md-4"><div class="card card-body"><strong>States/regions with no coverage</strong><span class="fs-2"><?= $stateGaps ?></span></div></div><div class="col-md-4"><div class="card card-body"><strong>Themes with no coverage</strong><span class="fs-2"><?= $themeGaps ?></span></div></div></div>
<div class="row g-4"><section class="col-lg-6"><h2 class="h4">By state / region</h2><?php coverageTable($stateRows); ?></section><section class="col-lg-6"><h2 class="h4">By national theme</h2><?php coverageTable($themeRows); ?></section></div>
<p class="text-muted small">National scholarships without an assigned state are counted in the overall total, but not in state-specific rows. Scholarships without a national theme are not included in theme-specific rows.</p>
<a class="btn btn-primary" href="export_scholarships.php">Export full CSV</a>
</main><?php require __DIR__ . '/../includes/footer.php'; ?>
