<?php
declare(strict_types=1);
require __DIR__.'/includes/db.php';
require __DIR__.'/includes/dashboard_data.php';
$dashboard=scholarship_dashboard_data($pdo);
$adminDashboard=false;
require __DIR__.'/includes/header.php';
require __DIR__.'/includes/nav.php';
?>
<header class="container pt-5"><span class="text-uppercase fw-semibold text-primary">Pathways to Scholarships insights</span><h1 class="display-5 fw-bold mt-2">Scholarship Facts</h1><p class="lead text-secondary">Explore scholarship opportunities and see how coverage varies across states and academic interests.</p></header>
<?php require __DIR__.'/includes/dashboard_view.php'; require __DIR__.'/includes/footer.php'; ?>
