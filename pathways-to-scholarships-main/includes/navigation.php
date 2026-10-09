<?php
?>
<nav class="navbar navbar-expand-lg bg-light border-top border-bottom" aria-label="Main navigation">
    <div class="container">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavigation">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="<?= h(app_url()) ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= h(app_url('search.php')) ?>">Find Scholarships</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= h(app_url('about.php')) ?>">About</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= h(app_url('contact.php')) ?>">Contact</a></li>
            </ul>
            <a class="btn btn-outline-primary btn-sm" href="<?= h(app_url('login.php')) ?>">Log in</a>
        </div>
    </div>
</nav>
