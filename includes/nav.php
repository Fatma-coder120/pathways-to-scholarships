<?php
require_once __DIR__.'/auth.php';
$nsUser = auth_user();
$nsRole = strtolower(trim((string)($nsUser['role_name'] ?? '')));
$nsIsAdmin = in_array($nsRole, ['administrator','super-admin'], true);
$nsIsSuper = $nsRole === 'super-admin';
$nsAdminLinks = [
 'dashboard.php'=>'Dashboard', 'scholarships.php'=>'Manage Scholarships',
 'providers.php'=>'Providers', 'import.php'=>'Upload Scholarships',
 'import_history.php'=>'Import History', 'data_quality.php'=>'Data Quality',
 'coverage_report.php'=>'Coverage Report', 'export_scholarships.php'=>'Export Scholarships'
];
if ($nsIsSuper) $nsAdminLinks += [
 'users.php'=>'User Management', 'reference_data.php'=>'Reference Data',
 'audit_logs.php'=>'Audit Logs'
];
?>
<nav class="navbar navbar-expand-lg navbar-dark nextscholar-navbar shadow-sm">
 <div class="container">
  <a class="navbar-brand" href="<?= $nsBaseUrl ?>/index.php"><img src="<?= $nsBaseUrl ?>/images/pathways-logo.svg" width="42" height="42" alt="Pathways to Scholarships logo" class="me-2"><span>Pathways <span class="brand-accent">to Scholarships</span></span></a>
  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="mainNavigation">
   <div class="navbar-nav ms-lg-auto align-items-lg-center gap-lg-1">
    <a class="nav-link" href="<?= $nsBaseUrl ?>/index.php">Home</a>
    <a class="nav-link" href="<?= $nsBaseUrl ?>/scholarships.php">Scholarships</a>
    <a class="nav-link" href="<?= $nsBaseUrl ?>/scholarship_facts.php">Scholarship Facts</a>
    <a class="nav-link" href="<?= $nsBaseUrl ?>/about.php">About</a>
    <a class="nav-link" href="<?= $nsBaseUrl ?>/faq.php">FAQ</a>
    <a class="nav-link" href="<?= $nsBaseUrl ?>/contact.php">Contact</a>
    <?php if (in_array($nsRole,['student','parent'],true)): ?>
    <div class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">My Scholarships</a><ul class="dropdown-menu"><li><a class="dropdown-item" href="<?= $nsBaseUrl ?>/my_matches.php">My Matches</a></li><li><a class="dropdown-item" href="<?= $nsBaseUrl ?>/saved_scholarships.php">Saved Scholarships</a></li><li><a class="dropdown-item" href="<?= $nsBaseUrl ?>/upcoming_deadlines.php">Upcoming Deadlines</a></li><?php if($nsRole==='parent'):?><li><a class="dropdown-item" href="<?= $nsBaseUrl ?>/parent_dashboard.php">Parent Dashboard</a></li><?php endif;?></ul></div>
    <?php endif; ?>
    <?php if ($nsIsAdmin): ?>
    <div class="nav-item dropdown">
     <a class="nav-link dropdown-toggle" href="#" id="adminMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">Admin</a>
     <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminMenu">
      <?php foreach ($nsAdminLinks as $url=>$label): ?>
      <?php if ($nsIsSuper && $url==='users.php'): ?><li><hr class="dropdown-divider"></li><?php endif; ?>
      <li><a class="dropdown-item" href="<?= $nsBaseUrl ?>/admin/<?= h($url) ?>"><?= h($label) ?></a></li>
      <?php endforeach; ?>
     </ul>
    </div>
    <?php endif; ?>
    <?php if ($nsUser): ?>
     <div class="nav-item dropdown">
      <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">My Account</a>
      <ul class="dropdown-menu dropdown-menu-end">
       <li><span class="dropdown-item-text small text-muted"><?= h($nsUser['email']) ?></span></li>
       <li><a class="dropdown-item" href="<?= $nsBaseUrl ?>/profile.php">My Profile</a></li>
       <li><hr class="dropdown-divider"></li>
       <li><form method="post" action="<?= $nsBaseUrl ?>/logout.php" class="px-3 py-1"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm w-100" type="submit">Log out</button></form></li>
      </ul>
     </div>
    <?php else: ?>
     <a class="nav-link" href="<?= $nsBaseUrl ?>/login.php">Log in</a>
     <a class="btn btn-outline-light btn-sm" href="<?= $nsBaseUrl ?>/register.php">Register</a>
    <?php endif; ?>
   </div>
  </div>
 </div>
</nav>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
