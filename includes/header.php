<?php
require_once __DIR__.'/auth.php';
auth_session();
// Resolve assets from the actual installed project URL, including renamed folders.
$nsScriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/pathways-to-scholarships/index.php'));
if (basename($nsScriptDir) === 'admin') {
    $nsScriptDir = dirname($nsScriptDir);
}
$nsBaseUrl = rtrim($nsScriptDir, '/');
if ($nsBaseUrl === '.' || $nsBaseUrl === '/') $nsBaseUrl = '';
$nsBaseUrl = htmlspecialchars($nsBaseUrl, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= function_exists('csrf_token') ? h(csrf_token()) : '' ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pathways to Scholarships | Find Scholarships. Build Your Future.</title>
    <meta name="theme-color" content="#102d50">
    <link rel="icon" type="image/svg+xml" href="<?= $nsBaseUrl ?>/images/pathways-logo.svg">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?= $nsBaseUrl ?>/css/style.css?v=20261111-admin">
</head>
<body>

