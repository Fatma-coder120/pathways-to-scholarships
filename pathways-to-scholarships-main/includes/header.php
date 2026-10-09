<?php
$title = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'Pathways to Scholarships';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= h(app_url('css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<header class="container py-3">
    <a class="navbar-brand fw-bold text-decoration-none" href="<?= h(app_url()) ?>">Pathways to Scholarships</a>
</header>
