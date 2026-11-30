<?php
declare(strict_types=1);
require __DIR__.'/../includes/db.php';
require __DIR__.'/../includes/auth.php';
require_role(['Administrator','Super-admin']);
require __DIR__.'/../includes/dashboard_data.php';
$dashboard=scholarship_dashboard_data($pdo);
$adminDashboard=true;
require __DIR__.'/../includes/admin_usage.php';
$usage = admin_usage_data($pdo);
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/nav.php';
?>
<header class="container pt-5"><span class="text-uppercase fw-semibold text-primary">Administration</span><h1 class="display-5 fw-bold mt-2">Scholarship Dashboard</h1><p class="lead text-secondary">Live scholarship counts, data quality indicators, and coverage trends.</p></header>
<section class="container py-4" aria-label="Administration shortcuts">
 <h2 class="h4 fw-bold mb-3">Quick access</h2>
 <div class="row g-3">
 <?php foreach ($nsAdminLinks as $url=>$label): ?>
  <div class="col-sm-6 col-lg-4"><a class="card h-100 shadow-sm text-decoration-none border-0" href="<?= $nsBaseUrl ?>/admin/<?= h($url) ?>"><span class="card-body d-flex justify-content-between align-items-center"><span class="fw-semibold text-dark"><?= h($label) ?></span><span class="text-primary" aria-hidden="true">→</span></span></a></div>
 <?php endforeach; ?>
 </div>
</section>
<?php require __DIR__.'/../includes/dashboard_view.php'; require __DIR__.'/../includes/admin_usage_view.php'; require __DIR__.'/../includes/footer.php'; ?>
